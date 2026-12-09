<?php

namespace App\Services\Telegram;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramUpdateHandler
{
    public function __construct(
        private readonly TelegramApiService $telegram,
        private readonly TelegramAccessService $access,
        private readonly TelegramSystemMonitorService $monitor,
    ) {
    }

    public function handle(array $update): void
    {
        $message = $update['message'] ?? null;

        if (is_array($message)) {
            $this->handleMessage($message);

            return;
        }

        $callback = $update['callback_query'] ?? null;

        if (is_array($callback)) {
            $this->handleCallbackQuery($callback);
        }
    }

    private function handleMessage(array $message): void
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
            "🖤 <b>DROPZERO STUDIO</b>\n\nГлавное меню. Выберите раздел:",
            $this->mainMenuKeyboard(),
            $chatId
        );
    }

    private function handleCallbackQuery(array $callback): void
    {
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

            return;
        }

        $this->answerCallbackSafely($callbackId);

        $this->handleMenuCallback(
            $data,
            $chatId,
            (int) $messageId
        );
    }

    private function handleMenuCallback(
        string $data,
        int|string $chatId,
        int $messageId
    ): void {
        $backKeyboard = [
            [
                [
                    'text' => '⬅️ Главное меню',
                    'callback_data' => 'menu:main',
                ],
            ],
        ];

        $backupKeyboard = [
            [
                [
                    'text' => '📦 Создать и отправить бэкап',
                    'callback_data' => 'backup:create',
                ],
            ],
            $backKeyboard[0],
        ];

        $sections = [
            'menu:main' => [
                'text' => "🖤 <b>DROPZERO STUDIO</b>\n\nГлавное меню. Выберите раздел:",
                'keyboard' => $this->mainMenuKeyboard(),
            ],
            'menu:backups' => [
                'text' => implode("\n", [
                    "💾 <b>РЕЗЕРВНЫЕ КОПИИ</b>",
                    "",
                    "Создание зашифрованной резервной копии базы данных.",
                    "",
                    "📤 Архив будет отправлен в эту группу.",
                    "🧹 После успешной отправки локальная копия удаляется.",
                ]),
                'keyboard' => $backupKeyboard,
            ],
        ];

        if ($data === 'menu:status') {
            try {
                $text = $this->monitor->getStatus();
            } catch (Throwable $exception) {
                Log::error('Telegram system monitor failed.', [
                    'exception' => $exception->getMessage(),
                ]);

                $text = "📊 <b>МОНИТОРИНГ DROPZEROSTUDIO</b>\n\n🔴 Не удалось выполнить проверку системы.";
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
                    $backKeyboard[0],
                ]
            );

            return;
        }

        if ($data === 'backup:create') {
            $this->runBackup($chatId, $messageId, $backupKeyboard);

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

    private function runBackup(
        int|string $chatId,
        int $messageId,
        array $backupKeyboard
    ): void {
        $this->telegram->editMessage(
            $chatId,
            $messageId,
            implode("\n", [
                "🖤 <b>DROPZERO STUDIO</b>",
                "",
                "⏳ <b>Создание резервной копии</b>",
                "",
                "Подготавливаем базу данных и отправляем архив в Telegram.",
                "",
                "Пожалуйста, подождите...",
            ]),
            []
        );

        try {
            $exitCode = Artisan::call('backup:telegram');

            if ($exitCode !== Command::SUCCESS) {
                Log::error('Telegram backup command failed.', [
                    'output' => Artisan::output(),
                ]);

                $this->telegram->editMessage(
                    $chatId,
                    $messageId,
                    implode("\n", [
                        "🖤 <b>DROPZERO STUDIO</b>",
                        "",
                        "🔴 <b>Не удалось создать или отправить резервную копию.</b>",
                        "",
                        "Проверьте журнал приложения.",
                        "Если отправка не состоялась, локальный архив должен сохраниться.",
                    ]),
                    $backupKeyboard
                );

                return;
            }

            $this->telegram->editMessage(
                $chatId,
                $messageId,
                implode("\n", [
                    "🖤 <b>DROPZERO STUDIO</b>",
                    "",
                    "🟢 <b>РЕЗЕРВНАЯ КОПИЯ ОТПРАВЛЕНА</b>",
                    "",
                    "📦 Архив базы данных доставлен в Telegram.",
                    "🧹 Временная локальная копия удалена.",
                    "",
                    "Операция завершена успешно.",
                ]),
                $backupKeyboard
            );
        } catch (Throwable $exception) {
            Log::error('Telegram backup execution failed.', [
                'exception' => $exception->getMessage(),
            ]);

            $this->telegram->editMessage(
                $chatId,
                $messageId,
                implode("\n", [
                    "🖤 <b>DROPZERO STUDIO</b>",
                    "",
                    "🔴 <b>Ошибка резервного копирования</b>",
                    "",
                    "Не удалось завершить операцию.",
                    "Подробности находятся в журнале приложения.",
                ]),
                $backupKeyboard
            );
        }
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
