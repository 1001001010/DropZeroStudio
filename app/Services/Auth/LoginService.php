<?php

namespace App\Services\Auth;

use App\Mail\ToyVerificationCode;
use App\Models\{Toy, User, UserConsent};
use Illuminate\Support\Facades\{Auth, DB, Hash, Mail, Redis};
use Illuminate\Validation\ValidationException;

class LoginService
{
    private const OTP_TTL = 300;
    private const MAX_OTP_ATTEMPTS = 5;

    /**
     * Получение игрушки по её коду.
     */
    private function findToy(string $code): ?Toy
    {
        return Toy::where('code', $code)->first();
    }

    /**
     * Проверка кода игрушки и определение режима авторизации.
     */
    public function checkToyCode(string $toyCode): array
    {
        $toy = $this->findToy($toyCode);

        if (!$toy) {
            return $this->error(
                'Фигурка с таким кодом не найдена.',
                404
            );
        }

        if ($toy->user_id !== null) {
            $this->sendLoginCode($toy);

            return $this->success(
                'Код для входа отправлен на email.',
                ['mode' => 'login']
            );
        }

        return $this->success(
            'Фигурка доступна для активации.',
            ['mode' => 'registration']
        );
    }

    /**
     * Проверка секретного ключа игрушки и отправка кода подтверждения.
     */
    public function verify(
        string $toyCode,
        string $email,
        string $secretKey
    ): array {
        $toy = $this->findToy($toyCode);

        if (!$toy) {
            return $this->error(
                'Фигурка с таким кодом не найдена.',
                404
            );
        }

        if ($toy->user_id !== null) {
            return $this->error(
                'Эта фигурка уже активирована.',
                409
            );
        }

        if (!Hash::check($secretKey, $toy->secret_hash)) {
            return $this->error(
                'Неверный секретный ключ.',
                422
            );
        }

        $this->saveActivationData($email, $toyCode);

        $code = $this->generateCode();

        $this->saveActivationCode($email, $code);

        $this->sendEmailCode($email, $code);

        return $this->success(
            'Код подтверждения отправлен на email.'
        );
    }

    /**
     * Подтверждение email-кода и активация игрушки.
     */
    public function confirm(
        string $email,
        string $code,
        bool $personalDataConsent,
        bool $termsAccepted,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $codeKey = $this->activationCodeKey($email);
        $attemptsKey = $this->activationAttemptsKey($email);

        $savedCode = $this->getRedisCode($codeKey);

        if (!$savedCode) {
            return $this->error(
                'Код истёк или не был отправлен.',
                422
            );
        }

        if (!hash_equals($savedCode, $code)) {
            $locked = $this->registerFailedAttempt(
                $codeKey,
                $attemptsKey
            );

            if ($locked) {
                return $this->error(
                    'Превышено количество попыток. Запросите новый код.',
                    429
                );
            }

            return $this->error(
                'Неверный код подтверждения.',
                422
            );
        }

        if (!$personalDataConsent || !$termsAccepted) {
            return $this->error(
                'Для регистрации необходимо принять обязательные документы.',
                422
            );
        }

        $verification = $this->getActivationData($email);

        if (!$verification) {
            return $this->error(
                'Данные активации истекли. Начните регистрацию заново.',
                422
            );
        }

        $toyCode = $verification['toy_code'] ?? null;

        if (!$toyCode) {
            return $this->error(
                'Не удалось определить игрушку.',
                422
            );
        }

        try {
            $result = DB::transaction(function () use ($email, $toyCode, $ipAddress, $userAgent) {
                // Блокируем фигурку, чтобы исключить одновременную активацию.
                $toy = Toy::where('code', $toyCode)
                    ->lockForUpdate()
                    ->first();

                if (!$toy) {
                    throw ValidationException::withMessages([
                        'toy_code' => 'Игрушка с таким кодом не найдена.',
                    ]);
                }

                if ($toy->user_id !== null) {
                    throw ValidationException::withMessages([
                        'toy_code' => 'Эта игрушка уже привязана к пользователю.',
                    ]);
                }

                // Получаем опубликованные текущие редакции документов.
                $documentVersions = DB::table('legal_documents as documents')
                    ->join(
                        'legal_document_versions as versions',
                        'versions.id',
                        '=',
                        'documents.current_version_id'
                    )
                    ->whereIn('documents.slug', [
                        'personal-data-consent',
                        'terms',
                    ])
                    ->where('documents.is_active', true)
                    ->where('versions.status', 'published')
                    ->whereNotNull('versions.published_at')
                    ->select([
                        'documents.slug',
                        'versions.id',
                    ])
                    ->get()
                    ->keyBy('slug');

                $personalDataVersion = $documentVersions->get(
                    'personal-data-consent'
                );

                $termsVersion = $documentVersions->get('terms');

                if (!$personalDataVersion || !$termsVersion) {
                    throw ValidationException::withMessages([
                        'documents' => 'Не удалось найти опубликованные редакции обязательных документов.',
                    ]);
                }

                // Создаём пользователя.
                $user = $this->getOrCreateUser($email);

                // Привязываем фигурку.
                $this->attachToyToUser($toy, $user);

                // Сохраняем согласие на обработку персональных данных.
                UserConsent::create([
                    'user_id' => $user->id,
                    'document_version_id' => $personalDataVersion->id,
                    'source' => 'registration',
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'accepted_at' => now(),
                ]);

                // Сохраняем принятие пользовательского соглашения.
                UserConsent::create([
                    'user_id' => $user->id,
                    'document_version_id' => $termsVersion->id,
                    'source' => 'registration',
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                    'accepted_at' => now(),
                ]);

                return [
                    'user' => $user,
                    'toy' => [
                        'code' => $toy->code,
                        'number' => $toy->number,
                    ],
                ];
            });

            // Авторизуем только после успешного завершения транзакции.
            Auth::login($result['user']);

            // Удаляем временные данные регистрации.
            $this->forgetActivationData($email);

            return $this->success(
                'Email успешно подтверждён. Игрушка привязана к вашему аккаунту.',
                [
                    'toy' => $result['toy'],
                ]
            );
        } catch (ValidationException $exception) {
            return $this->error(
                collect($exception->errors())->flatten()->first()
                ?? 'Не удалось завершить регистрацию.',
                422
            );
        }
    }

    /**
     * Отправка кода для входа по активированной игрушке.
     */
    public function sendToyLoginCode(string $toyCode): array
    {
        $toy = $this->findToy($toyCode);

        if (!$toy) {
            return $this->error(
                'Фигурка с таким кодом не найдена.',
                404
            );
        }

        if ($toy->user_id === null) {
            return $this->error(
                'Эта фигурка ещё не активирована.',
                409
            );
        }

        $this->sendLoginCode($toy);

        return $this->success(
            'Код для входа отправлен на email.'
        );
    }

    /**
     * Подтверждение кода входа по игрушке.
     */
    public function confirmToyLogin(
        string $toyCode,
        string $code
    ): array {
        $toy = $this->findToy($toyCode);

        if (!$toy) {
            return $this->error(
                'Фигурка с таким кодом не найдена.',
                404
            );
        }

        if ($toy->user_id === null) {
            return $this->error(
                'Эта фигурка ещё не активирована.',
                409
            );
        }

        $codeKey = $this->loginCodeKey($toy->id);
        $attemptsKey = $this->loginAttemptsKey($toy->id);

        $savedCode = $this->getRedisCode($codeKey);

        if (!$savedCode) {
            return $this->error(
                'Код истёк или не был отправлен.',
                422
            );
        }

        if (!hash_equals($savedCode, $code)) {
            $locked = $this->registerFailedAttempt(
                $codeKey,
                $attemptsKey
            );

            if ($locked) {
                return $this->error(
                    'Превышено количество попыток. Запросите новый код.',
                    429
                );
            }

            return $this->error(
                'Неверный код подтверждения.',
                422
            );
        }

        $user = User::find($toy->user_id);

        if (!$user) {
            return $this->error(
                'Пользователь фигурки не найден.',
                404
            );
        }

        Auth::login($user);

        $this->forgetOtp($codeKey, $attemptsKey);

        return $this->success(
            'Вход выполнен успешно.',
            [
                'toy' => [
                    'code' => $toy->code,
                    'number' => $toy->number,
                ],
            ]
        );
    }

    /**
     * Получение или создание пользователя по email.
     */
    private function getOrCreateUser(string $email): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['email_verified_at' => now()]
        );

        if (!$user->email_verified_at) {
            $user->update([
                'email_verified_at' => now(),
            ]);
        }

        return $user;
    }

    /**
     * Привязка игрушки к пользователю.
     */
    private function attachToyToUser(
        Toy $toy,
        User $user
    ): void {
        $toy->update([
            'user_id' => $user->id,
            'claimed_at' => now(),
            'status' => 'sold',
        ]);
    }

    /**
     * Отправка кода подтверждения на email.
     */
    private function sendEmailCode(
        string $email,
        string $code
    ): void {
        Mail::to($email)->send(
            new ToyVerificationCode($code)
        );
    }

    /**
     * Генерация и отправка кода для входа по игрушке.
     */
    private function sendLoginCode(Toy $toy): void
    {
        $code = $this->generateCode();

        $codeKey = $this->loginCodeKey($toy->id);
        $attemptsKey = $this->loginAttemptsKey($toy->id);

        Redis::setex(
            $codeKey,
            self::OTP_TTL,
            $code
        );

        // Новый код начинает новую серию попыток.
        Redis::del($attemptsKey);

        $this->sendEmailCode(
            $toy->user->email,
            $code
        );
    }

    /**
     * Генерация шестизначного кода.
     */
    private function generateCode(): string
    {
        return (string) random_int(100000, 999999);
    }

    /**
     * Получение Redis-ключа кода активации.
     */
    private function activationCodeKey(string $email): string
    {
        return "toy_verify:{$email}";
    }

    /**
     * Получение Redis-ключа счётчика попыток активации.
     */
    private function activationAttemptsKey(string $email): string
    {
        return "toy_verify_attempts:{$email}";
    }

    /**
     * Получение Redis-ключа данных активации.
     */
    private function activationDataKey(string $email): string
    {
        return "toy_verify_data:{$email}";
    }

    /**
     * Получение Redis-ключа кода авторизации игрушки.
     */
    private function loginCodeKey(int|string $toyId): string
    {
        return "toy_login:{$toyId}";
    }

    /**
     * Получение Redis-ключа счётчика попыток входа.
     */
    private function loginAttemptsKey(int|string $toyId): string
    {
        return "toy_login_attempts:{$toyId}";
    }

    /**
     * Сохранение кода активации в Redis.
     */
    private function saveActivationCode(
        string $email,
        string $code
    ): void {
        $codeKey = $this->activationCodeKey($email);
        $attemptsKey = $this->activationAttemptsKey($email);

        Redis::setex(
            $codeKey,
            self::OTP_TTL,
            $code
        );

        // Новый код начинает новую серию попыток.
        Redis::del($attemptsKey);
    }

    /**
     * Сохранение временных данных активации в Redis.
     */
    private function saveActivationData(
        string $email,
        string $toyCode
    ): void {
        Redis::setex(
            $this->activationDataKey($email),
            self::OTP_TTL,
            json_encode([
                'toy_code' => $toyCode,
            ])
        );
    }

    /**
     * Получение временных данных активации.
     */
    private function getActivationData(string $email): ?array
    {
        $data = Redis::get(
            $this->activationDataKey($email)
        );

        if (!$data) {
            return null;
        }

        return json_decode($data, true);
    }

    /**
     * Получение кода из Redis.
     */
    private function getRedisCode(string $key): ?string
    {
        $code = Redis::get($key);

        return $code !== null
            ? (string) $code
            : null;
    }

    /**
     * Увеличение счётчика неправильных попыток.
     *
     * Возвращает true, если достигнут лимит и код аннулирован.
     */
    private function registerFailedAttempt(
        string $codeKey,
        string $attemptsKey
    ): bool {
        $attempts = (int) Redis::incr($attemptsKey);

        // TTL счётчика устанавливается при первой попытке.
        if ($attempts === 1) {
            Redis::expire(
                $attemptsKey,
                self::OTP_TTL
            );
        }

        if ($attempts >= self::MAX_OTP_ATTEMPTS) {
            $this->forgetOtp($codeKey, $attemptsKey);

            return true;
        }

        return false;
    }

    /**
     * Удаление OTP и связанного счётчика попыток.
     */
    private function forgetOtp(
        string $codeKey,
        string $attemptsKey
    ): void {
        Redis::del($codeKey);
        Redis::del($attemptsKey);
    }

    /**
     * Удаление временных данных активации.
     */
    private function forgetActivationData(string $email): void
    {
        $this->forgetOtp(
            $this->activationCodeKey($email),
            $this->activationAttemptsKey($email)
        );

        Redis::del(
            $this->activationDataKey($email)
        );
    }

    /**
     * Формирование успешного результата операции.
     */
    private function success(
        string $message,
        array $data = []
    ): array {
        return [
            'success' => true,
            'message' => $message,
            ...$data,
        ];
    }

    /**
     * Формирование результата с ошибкой.
     */
    private function error(
        string $message,
        int $status
    ): array {
        return [
            'success' => false,
            'message' => $message,
            'status' => $status,
        ];
    }

    /**
     * Повторная отправка кода подтверждения.
     *
     * Работает как для регистрации, так и для входа владельца.
     */
    public function resendCode(array $data): array
    {
        $toy = $this->findToy($data['toy_code']);

        if (!$toy) {
            return $this->error(
                'Фигурка с таким кодом не найдена.',
                404
            );
        }

        // Сценарий входа владельца.
        if ($toy->user_id !== null) {
            $this->sendLoginCode($toy);

            return $this->success(
                'Новый код для входа отправлен на email.'
            );
        }

        // Сценарий регистрации.
        $email = $data['email'] ?? null;

        if (!$email) {
            return $this->error(
                'Не удалось определить email регистрации.',
                422
            );
        }

        $activationData = $this->getActivationData($email);

        if (
            !$activationData ||
            ($activationData['toy_code'] ?? null) !== $toy->code
        ) {
            return $this->error(
                'Данные регистрации истекли. Начните регистрацию заново.',
                422
            );
        }

        $code = $this->generateCode();

        // Новый код сбрасывает счётчик попыток.
        $this->saveActivationCode($email, $code);

        // Продлеваем срок действия данных регистрации.
        $this->saveActivationData($email, $toy->code);

        $this->sendEmailCode($email, $code);

        return $this->success(
            'Новый код подтверждения отправлен на email.'
        );
    }
}