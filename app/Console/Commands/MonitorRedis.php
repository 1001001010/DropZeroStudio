<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

class MonitorRedis extends Command
{
    protected $signature = 'app:monitor-redis';

    protected $description = 'Мониторинг доступности Redis';

    public function handle(TelegramNotificationService $telegram): int
    {
        $statePath = storage_path('app/redis-monitor.json');

        $state = [];

        if (is_file($statePath)) {
            $decoded = json_decode(
                file_get_contents($statePath),
                true
            );

            $state = is_array($decoded) ? $decoded : [];
        }

        $previousStatus = $state['status'] ?? null;

        $redisError = null;

        try {
            app('redis')->connection()->ping();
        } catch (Throwable $exception) {
            $redisError = $exception;
        }

        if ($redisError !== null) {
            if ($previousStatus !== 'down') {
                $state = [
                    'status' => 'down',
                    'since' => now()->toIso8601String(),
                    'pending' => 'alert',
                ];
            }

            if (($state['pending'] ?? null) === 'alert') {
                $message = implode("\n", [
                    '<b>🔴 DROPZEROSTUDIO</b>',
                    '<code>REDIS CONNECTION LOST</code>',
                    '',
                    '━━━━━━━━━━━━━━━━━━',
                    '',
                    '<b>Компонент</b> · <code>Redis</code>',
                    '<b>Окружение</b> · <code>' . e(app()->environment()) . '</code>',
                    '<b>Статус</b> · <code>UNAVAILABLE</code>',
                    '',
                    '<b>Ошибка подключения</b>',
                    '<pre>' . e(mb_substr($redisError->getMessage(), 0, 1000)) . '</pre>',
                    '',
                    '<b>Время</b> · <code>' . now()->format('d.m.Y H:i:s') . '</code>',
                ]);

                if ($telegram->send($message)) {
                    $state['pending'] = null;
                }
            }

            $this->saveState($statePath, $state);

            $this->error('Redis недоступен.');

            return self::FAILURE;
        }

        if ($previousStatus === 'down') {
            $since = $state['since'] ?? now()->toIso8601String();

            $duration = now()->diffForHumans(
                Carbon::parse($since),
                true
            );

            $message = implode("\n", [
                '<b>🟢 DROPZEROSTUDIO</b>',
                '<code>REDIS CONNECTION RESTORED</code>',
                '',
                '━━━━━━━━━━━━━━━━━━',
                '',
                '<b>Компонент</b> · <code>Redis</code>',
                '<b>Окружение</b> · <code>' . e(app()->environment()) . '</code>',
                '<b>Статус</b> · <code>AVAILABLE</code>',
                '',
                '<b>Продолжительность сбоя</b> · <code>' . e($duration) . '</code>',
                '<b>Восстановлено</b> · <code>' . now()->format('d.m.Y H:i:s') . '</code>',
                '',
                '━━━━━━━━━━━━━━━━━━',
                '',
                'Соединение с Redis восстановлено.',
            ]);

            if (!$telegram->send($message)) {
                $state['pending'] = 'recovery';

                $this->saveState($statePath, $state);

                return self::FAILURE;
            }
        }

        $this->saveState($statePath, [
            'status' => 'healthy',
            'since' => null,
            'pending' => null,
        ]);

        $this->info('Redis доступен.');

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
