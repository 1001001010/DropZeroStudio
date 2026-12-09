<?php

namespace App\Services\Telegram;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramApiService
{
    private readonly string $baseUrl;

    public function __construct()
    {
        $token = config('services.telegram.token');

        if (!is_string($token) || $token === '') {
            throw new RuntimeException('Telegram bot token is not configured.');
        }

        $this->baseUrl = "https://api.telegram.org/bot{$token}/";
    }

    private function client(int $timeout = 15): PendingRequest
    {
        return Http::acceptJson()
            ->asForm()
            ->timeout($timeout);
    }

    private function request(
        string $method,
        array $data = [],
        int $timeout = 15
    ): array {
        /** @var Response $response */
        $response = $this->client($timeout)->post(
            $this->baseUrl . $method,
            $data
        );

        $result = $response->json();

        if (
            !$response->successful()
            || !is_array($result)
            || !($result['ok'] ?? false)
        ) {
            $description = is_array($result)
                ? ($result['description'] ?? 'Unknown Telegram API error.')
                : 'Invalid Telegram API response.';

            throw new RuntimeException(
                "Telegram API request failed ({$method}): {$description}"
            );
        }

        return $result;
    }

    /**
     * Отправляет сообщение в указанный чат.
     * По умолчанию использует административную группу.
     */
    public function sendMessage(
        string $text,
        int|string|null $chatId = null,
        ?array $keyboard = null
    ): array {
        $chatId ??= config('services.telegram.admin_group_id');

        if (!is_numeric($chatId) || (int) $chatId === 0) {
            throw new RuntimeException('Telegram chat ID is not configured.');
        }

        $data = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];

        if ($keyboard !== null) {
            $data['reply_markup'] = json_encode(
                ['inline_keyboard' => $keyboard],
                JSON_THROW_ON_ERROR
            );
        }

        return $this->request('sendMessage', $data);
    }

    /**
     * Отправляет сообщение с Inline Keyboard.
     */
    public function sendMessageWithKeyboard(
        string $text,
        array $keyboard,
        int|string|null $chatId = null
    ): array {
        return $this->sendMessage($text, $chatId, $keyboard);
    }

    /**
     * Редактирует текст сообщения и его клавиатуру.
     */

    public function editMessage(
        int|string $chatId,
        int $messageId,
        string $text,
        ?array $keyboard = null
    ): array {
        $data = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];

        if ($keyboard !== null) {
            $data['reply_markup'] = json_encode(
                ['inline_keyboard' => $keyboard],
                JSON_THROW_ON_ERROR
            );
        }

        return $this->request('editMessageText', $data);
    }


    /**
     * Отвечает на нажатие Inline Keyboard.
     */
    public function answerCallbackQuery(
        string $callbackQueryId,
        ?string $text = null,
        bool $showAlert = false
    ): array {
        return $this->request('answerCallbackQuery', array_filter([
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
            'show_alert' => $showAlert,
        ], static fn($value) => $value !== null));
    }

    /**
     * Отправляет документ в указанный чат.
     * По умолчанию использует административную группу.
     */
    public function sendDocument(
        string $filePath,
        ?string $caption = null,
        int|string|null $chatId = null
    ): array {
        $chatId ??= config('services.telegram.admin_group_id');

        if (!is_numeric($chatId) || (int) $chatId === 0) {
            throw new RuntimeException('Telegram chat ID is not configured.');
        }

        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException(
                'Telegram document file does not exist or is not readable.'
            );
        }

        $stream = fopen($filePath, 'r');

        if ($stream === false) {
            throw new RuntimeException('Unable to open Telegram document.');
        }

        try {
            $response = Http::timeout(60)
                ->attach(
                    'document',
                    $stream,
                    basename($filePath)
                )
                ->post($this->baseUrl . 'sendDocument', array_filter([
                    'chat_id' => $chatId,
                    'caption' => $caption,
                    'parse_mode' => 'HTML',
                ], static fn($value) => $value !== null));
        } finally {
            fclose($stream);
        }

        $result = $response->json();

        if (
            !$response->successful()
            || !is_array($result)
            || !($result['ok'] ?? false)
        ) {
            $description = is_array($result)
                ? ($result['description'] ?? 'Unknown Telegram API error.')
                : 'Invalid Telegram API response.';

            throw new RuntimeException(
                "Telegram API request failed (sendDocument): {$description}"
            );
        }

        return $result;
    }

    /**
     * Получает обновления от Telegram через Long Polling.
     */
    public function getUpdates(
        int $offset = 0,
        int $timeout = 30
    ): array {
        if ($timeout < 0 || $timeout > 50) {
            throw new RuntimeException(
                'Telegram polling timeout must be between 0 and 50 seconds.'
            );
        }

        $result = $this->request('getUpdates', [
            'offset' => $offset,
            'timeout' => $timeout,
            'allowed_updates' => json_encode(
                ['message', 'callback_query'],
                JSON_THROW_ON_ERROR
            ),
        ], $timeout + 10);

        return $result['result'] ?? [];
    }
}