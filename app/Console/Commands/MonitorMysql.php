<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class MonitorMysql extends Command
{
    protected $signature = 'app:monitor-mysql';

    protected $description = 'Мониторинг доступности подключения MySQL';

    public function handle(TelegramNotificationService $telegram): int
    {
        $statePath = storage_path('app/mysql-monitor.json');

        $state = [];

        if (is_file($statePath)) {
            $decoded = json_decode(
                file_get_contents($statePath),
                true
            );

            $state = is_array($decoded) ? $decoded : [];
        }

        $previousStatus = $state['status'] ?? null;

        $databaseError = null;

        try {
            DB::connection('mysql')->select('SELECT 1');
        } catch (Throwable $exception) {
            $databaseError = $exception;
        }

        // MySQL недоступен.
        if ($databaseError !== null) {
            if ($previousStatus !== 'down') {
                $state = [
                    'status' => 'down',
                    'since' => now()->toIso8601String(),
                    'pending' => 'alert',
                ];
            }

            // Повторяем отправку, если Telegram ранее был недоступен.
            if (($state['pending'] ?? null) === 'alert') {
                $message = implode("\n", [
                    '<b>🔴 DROPZEROSTUDIO</b>',
                    '<code>DATABASE CONNECTION LOST</code>',
                    '',
                    '━━━━━━━━━━━━━━━━━━',
                    '',
                    '<b>Компонент</b> · <code>MySQL</code>',
                    '<b>Окружение</b> · <code>' . e(app()->environment()) . '</code>',
                    '<b>Статус</b> · <code>UNAVAILABLE</code>',
                    '',
                    '<b>Ошибка подключения</b>',
                    '<pre>' . e(mb_substr($databaseError->getMessage(), 0, 1000)) . '</pre>',
                    '',
                    '<b>Время</b> · <code>' . now()->format('d.m.Y H:i:s') . '</code>',
                ]);

                if ($telegram->send($message)) {
                    $state['pending'] = null;
                }
            }

            $this->saveState($statePath, $state);

            $this->error('MySQL недоступен.');

            return self::FAILURE;
        }

        // MySQL восстановился.
        if ($previousStatus === 'down') {
            $since = $state['since'] ?? now()->toIso8601String();

            $duration = now()->diffForHumans(
                \Illuminate\Support\Carbon::parse($since),
                true
            );

            $message = implode("\n", [
                '<b>🟢 DROPZEROSTUDIO</b>',
                '<code>DATABASE CONNECTION RESTORED</code>',
                '',
                '━━━━━━━━━━━━━━━━━━',
                '',
                '<b>Компонент</b> · <code>MySQL</code>',
                '<b>Окружение</b> · <code>' . e(app()->environment()) . '</code>',
                '<b>Статус</b> · <code>AVAILABLE</code>',
                '',
                '<b>Продолжительность сбоя</b> · <code>' . e($duration) . '</code>',
                '<b>Восстановлено</b> · <code>' . now()->format('d.m.Y H:i:s') . '</code>',
                '',
                '━━━━━━━━━━━━━━━━━━',
                '',
                'Соединение с базой данных восстановлено.',
            ]);

            if (!$telegram->send($message)) {
                $state['pending'] = 'recovery';

                $this->saveState($statePath, $state);

                return self::FAILURE;
            }
        }

        // Сохраняем текущее состояние.
        $this->saveState($statePath, [
            'status' => 'healthy',
            'since' => null,
            'pending' => null,
        ]);

        $this->info('MySQL доступен.');

        return self::SUCCESS;
    }

    private function saveState(string $path, array $state): void
    {
        file_put_contents(
            $path,
            json_encode(
                $state,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ),
            LOCK_EX
        );
    }
}
