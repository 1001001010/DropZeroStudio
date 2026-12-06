<?php

declare(strict_types=1);

namespace App\Services\Cdek;

use Illuminate\Http\Client\{ConnectionException, Response};
use Illuminate\Support\Facades\{Cache, Http};
use InvalidArgumentException;
use RuntimeException;

class CdekClient
{
    private string $baseUrl;

    private string $fileBaseUrl;

    private string $clientId;

    private string $clientSecret;

    public function __construct()
    {
        $this->baseUrl = rtrim(
            (string) config('services.cdek.api_url'),
            '/',
        );

        $this->fileBaseUrl = rtrim(
            (string) config('services.cdek.file_url'),
            '/',
        );

        $this->clientId = (string) config('services.cdek.client_id');
        $this->clientSecret = (string) config('services.cdek.client_secret');

        if (
            $this->baseUrl === ''
            || $this->clientId === ''
            || $this->clientSecret === ''
        ) {
            throw new RuntimeException(
                'CDEK API credentials are not configured.',
            );
        }
    }

    /**
     * Получает OAuth-токен или возвращает ранее сохранённый.
     *
     * Токен хранится в Laravel Cache немного меньше срока его действия.
     *
     * @throws ConnectionException
     * @throws RuntimeException
     */
    public function getAccessToken(): string
    {
        $cacheKey = $this->getTokenCacheKey();

        $cachedToken = Cache::get($cacheKey);

        if (is_string($cachedToken) && $cachedToken !== '') {
            return $cachedToken;
        }

        $response = Http::asForm()
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(15)
            ->post("{$this->baseUrl}/oauth/token", [
                'grant_type' => 'client_credentials',
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'CDEK authorization failed: '
                . $this->getErrorMessage($response),
            );
        }

        $token = $response->json('access_token');
        $expiresIn = $response->json('expires_in', 3600);

        if (!is_string($token) || $token === '') {
            throw new RuntimeException(
                'CDEK authorization response does not contain an access token.',
            );
        }

        if (!is_numeric($expiresIn) || (int) $expiresIn < 1) {
            throw new RuntimeException(
                'CDEK authorization response contains an invalid token lifetime.',
            );
        }

        Cache::put(
            $cacheKey,
            $token,
            now()->addSeconds(max(1, (int) $expiresIn - 60)),
        );

        return $token;
    }

    /**
     * Выполняет GET-запрос к API СДЭК.
     *
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws RuntimeException
     */
    public function get(string $endpoint, array $query = []): array
    {
        return $this->request('GET', $endpoint, $query);
    }

    /**
     * Выполняет POST-запрос к API СДЭК.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws RuntimeException
     */
    public function post(string $endpoint, array $payload = []): array
    {
        return $this->request('POST', $endpoint, $payload);
    }

    /**
     * Выполняет DELETE-запрос к API СДЭК.
     *
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws RuntimeException
     */
    public function delete(string $endpoint): array
    {
        return $this->request('DELETE', $endpoint);
    }

    /**
     * Отправляет HTTP-запрос с OAuth-авторизацией.
     *
     * При истёкшем токене повторяет GET и DELETE один раз
     * с новым токеном. POST автоматически не повторяется,
     * чтобы избежать непреднамеренного дублирования операций.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws RuntimeException
     */
    private function request(
        string $method,
        string $endpoint,
        array $data = [],
    ): array {
        $method = strtoupper($method);

        $url = "{$this->baseUrl}/" . ltrim($endpoint, '/');

        $response = $this->sendRequest(
            $method,
            $url,
            $data,
            $this->getAccessToken(),
        );

        if ($response->status() === 401) {
            Cache::forget($this->getTokenCacheKey());

            if (in_array($method, ['GET', 'DELETE'], true)) {
                $response = $this->sendRequest(
                    $method,
                    $url,
                    $data,
                    $this->getAccessToken(),
                );
            }
        }

        if ($response->failed()) {
            throw new RuntimeException(
                "CDEK API error ({$response->status()}): "
                . $this->getErrorMessage($response),
            );
        }

        if ($response->noContent() || $response->body() === '') {
            return [];
        }

        $result = $response->json();

        if (!is_array($result)) {
            throw new RuntimeException(
                'CDEK API returned an invalid response.',
            );
        }

        return $result;
    }

    /**
     * Отправляет HTTP-запрос с указанным токеном.
     *
     * @param array<string, mixed> $data
     *
     * @throws ConnectionException
     */
    private function sendRequest(
        string $method,
        string $url,
        array $data,
        string $token,
    ): Response {
        $request = Http::acceptJson()
            ->withToken($token)
            ->connectTimeout(10)
            ->timeout(30);

        if ($method === 'GET') {
            return $request->get($url, $data);
        }

        if ($method === 'DELETE') {
            return $request->delete($url);
        }

        return $request->send($method, $url, [
            'json' => $data,
        ]);
    }

    /**
     * Загружает фотографию офиса с файлового сервера СДЭК.
     *
     * Разрешены только файлы из каталога фотографий офисов.
     *
     * @throws ConnectionException
     * @throws RuntimeException
     */
    public function getFile(string $path): Response
    {
        if ($this->fileBaseUrl === '') {
            throw new RuntimeException(
                'CDEK file server URL is not configured.',
            );
        }

        $path = ltrim($path, '/');

        if (
            !preg_match(
                '#\Afile-storage/web/object/office-photo/'
                . '[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-'
                . '[a-f0-9]{4}-[a-f0-9]{12}\z#i',
                $path,
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid CDEK file path.',
            );
        }

        $url = "{$this->fileBaseUrl}/{$path}";

        $response = $this->sendFileRequest(
            $url,
            $this->getAccessToken(),
        );

        if ($response->status() === 401) {
            Cache::forget($this->getTokenCacheKey());

            $response = $this->sendFileRequest(
                $url,
                $this->getAccessToken(),
            );
        }

        if ($response->failed()) {
            throw new RuntimeException(
                "CDEK file server error ({$response->status()}): "
                . $this->getErrorMessage($response),
            );
        }

        $contentType = strtolower(
            trim(explode(';', $response->header('Content-Type') ?? '')[0]),
        );

        if (!str_starts_with($contentType, 'image/')) {
            throw new RuntimeException(
                'CDEK file server returned an invalid file type.',
            );
        }

        return $response;
    }

    /**
     * Отправляет запрос на файловый сервер СДЭК.
     *
     * @throws ConnectionException
     */
    private function sendFileRequest(
        string $url,
        string $token,
    ): Response {
        return Http::withToken($token)
            ->accept('image/*')
            ->connectTimeout(10)
            ->timeout(30)
            ->get($url);
    }

    /**
     * Формирует уникальный ключ кэша OAuth-токена.
     *
     * Учитывает адрес API, идентификатор клиента
     * и хеш секрета клиента.
     */
    private function getTokenCacheKey(): string
    {
        return 'cdek_access_token_' . hash(
            'sha256',
            $this->baseUrl
            . '|'
            . $this->clientId
            . '|'
            . hash('sha256', $this->clientSecret),
        );
    }

    /**
     * Извлекает сообщение об ошибке из ответа СДЭК.
     */
    private function getErrorMessage(Response $response): string
    {
        $message = $response->json('message');

        if (is_string($message) && $message !== '') {
            return $message;
        }

        return 'Unexpected response from CDEK API.';
    }

    /**
     * Регистрирует подписку на уведомления СДЭК.
     *
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function registerWebhook(string $url): array
    {
        if (
            !filter_var($url, FILTER_VALIDATE_URL)
            || parse_url($url, PHP_URL_SCHEME) !== 'https'
        ) {
            throw new InvalidArgumentException(
                'Необходимо указать корректный HTTPS URL вебхука.',
            );
        }

        return $this->post('webhooks', [
            'type' => 'ORDER_STATUS',
            'url' => $url,
        ]);
    }

    /**
     * Получает список зарегистрированных вебхуков.
     *
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws RuntimeException
     */
    public function getWebhooks(): array
    {
        return $this->get('webhooks');
    }

    /**
     * Удаляет подписку на вебхук.
     *
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function deleteWebhook(string $uuid): array
    {
        if (trim($uuid) === '') {
            throw new InvalidArgumentException(
                'Необходимо указать UUID вебхука.',
            );
        }

        return $this->delete(
            'webhooks/' . rawurlencode($uuid),
        );
    }
}
