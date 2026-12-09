<?php

namespace App\Http\Controllers;

use App\Services\Telegram\TelegramAccessService;
use App\Services\Telegram\TelegramApiService;
use App\Services\Telegram\TelegramSystemMonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __construct(
        private readonly TelegramApiService $telegram,
        private readonly TelegramAccessService $access,
        private readonly TelegramSystemMonitorService $monitor
    ) {
    }

    public function handle(Request $request): JsonResponse
    {
        if (
            !$this->access->isValidWebhookSecret(
                $request->header('X-Telegram-Bot-Api-Secret-Token')
            )
        ) {
            return response()->json(['ok' => false], 403);
        }

        $update = $request->all();

        $message = $update['message'] ?? null;

        if (is_array($message)) {
            $this->handleStart($message);

            return response()->json(['ok' => true]);
        }

        $callback = $update['callback_query'] ?? null;

        if (!is_array($callback)) {
            return response()->json(['ok' => true]);
        }

        $userId = $callback['from']['id'] ?? null;
        $chatId = $callback['message']['chat']['id'] ?? null;
        $messageId = $callback['message']['message_id'] ?? null;
        $callbackId = $callback['id'] ?? null;
        $data = $callback['data'] ?? null;

        if (
            !$this->access->isAdmin($userId)
            || !$this->access->isAdminGroup($chatId)
            || !is_numeric($messageId)
            || !is_string($callbackId)
            || !is_string($data)
        ) {
            if (is_string($callbackId)) {
                $this->answerCallbackSafely(
                    $callbackId,
                    'У вас нет доступа.',
                    true
                );
            }

            return response()->json(['ok' => true]);
        }

        $this->answerCallbackSafely($callbackId);

        $this->handleCallback(
            $data,
            $chatId,
            (int) $messageId
        );

        return response()->json(['ok' => true]);
    }

    private function handleStart(array $message): void
    {
        $userId = $message['from']['id'] ?? null;
        $chatId = $message['chat']['id'] ?? null;
        $text = $message['text'] ?? '';

        if (
            !$this->access->isAdmin($userId)
            || !$this->access->isAdminGroup($chatId)
            || !is_string($text)
        ) {
            return;
        }

        $command = strtolower(explode(' ', trim($text))[0]);

        $username = strtolower(
            ltrim((string) config('services.telegram.username'), '@')
        );

        if (
            $command !== '/start'
            && $command !== "/start@{$username}"
        ) {
            return;
        }

        $this->telegram->sendMessageWithKeyboard(
            "DropZeroStudio\n\nГлавное меню. Выберите раздел:",
            $this->mainMenuKeyboard(),
            $chatId
        );
    }

    private function mainMenuKeyboard(): array
    {
        return [
            [
                [
                    'text' => '📊 Состояние системы',
                    'callback_data' => 'menu:status',
                ],
            ],
            [
                [
                    'text' => '💾 Резервные копии',
                    'callback_data' => 'menu:backups',
                ],
            ],
        ];
    }

    private function handleCallback(
        string $data,
        int|string $chatId,
        int $messageId
    ): void {
        $keyboard = [
            [
                [
                    'text' => '⬅️ Главное меню',
                    'callback_data' => 'menu:main',
                ],
            ],
        ];

        $sections = [
            'menu:main' => [
                'text' => "DropZeroStudio\n\nГлавное меню. Выберите раздел:",
                'keyboard' => $this->mainMenuKeyboard(),
            ],
            'menu:backups' => [
                'text' => '💾 Резервные копии' . "\n\nРаздел готовится.",
                'keyboard' => $keyboard,
            ],
        ];

        if ($data === 'menu:status') {
            try {
                $text = $this->monitor->getStatus();
            } catch (Throwable $exception) {
                Log::error('Telegram system monitor failed.', [
                    'exception' => $exception->getMessage(),
                ]);

                $text = "📊 МОНИТОРИНГ DROPZEROSTUDIO\n\n🔴 Не удалось выполнить проверку системы.";
            }

            $this->telegram->editMessage(
                $chatId,
                $messageId,
                $text,
                [
                    [
                        [
                            'text' => '🔄 Обновить',
                            'callback_data' => 'menu:status',
                        ],
                    ],
                    $keyboard[0],
                ]
            );

            return;
        }

        $section = $sections[$data] ?? null;

        if ($section === null) {
            return;
        }

        $this->telegram->editMessage(
            $chatId,
            $messageId,
            $section['text'],
            $section['keyboard']
        );
    }

    private function answerCallbackSafely(
        string $callbackId,
        ?string $text = null,
        bool $showAlert = false
    ): void {
        try {
            $this->telegram->answerCallbackQuery(
                $callbackId,
                $text,
                $showAlert
            );
        } catch (Throwable $exception) {
            Log::warning('Telegram callback answer failed.', [
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
