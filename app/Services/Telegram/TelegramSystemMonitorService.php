<?php

namespace App\Services\Telegram;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class TelegramSystemMonitorService
{
    public function getStatus(): string
    {
        $database = $this->checkDatabase();
        $redis = $this->checkRedis();
        $queue = $this->checkQueue();
        $disk = $this->getDiskStatus();

        $status = [
            $database['ok'],
            $redis['ok'],
            $queue['ok'],
            $disk['ok'],
        ];

        $allHealthy = !in_array(false, $status, true);


        $lines = [
            "🖤 <b>DROPZERO STUDIO</b>",
            "<b>МОНИТОРИНГ СИСТЕМЫ</b>",
            "",
            "━━━━━━━━━━━━━━━━━━",
            $allHealthy
            ? "🟢 <b>Все системы работают штатно</b>"
            : "🔴 <b>Обнаружены проблемы</b>",
            "━━━━━━━━━━━━━━━━━━",
            "",
            "🖥 <b>ПРИЛОЖЕНИЕ</b>",
            "🟢 Laravel работает",
            "🌐 Окружение: <code>" . app()->environment() . "</code>",
            "🐘 PHP: <code>" . PHP_VERSION . "</code>",
            "",
            "🗄 <b>БАЗА ДАННЫХ MYSQL</b>",
            $this->formatStatus($database),
            "",
            "⚡ <b>REDIS</b>",
            $this->formatStatus($redis),
            "",
            "📨 <b>ОЧЕРЕДИ</b>",
            $this->formatStatus($queue),
            "",
            "💽 <b>ДИСК</b>",
            $this->formatStatus($disk),
            "",
            "━━━━━━━━━━━━━━━━━━",
            "🕒 <b>Проверено:</b> " . now()->format('d.m.Y H:i:s'),
        ];


        return implode("\n", $lines);
    }

    private function checkDatabase(): array
    {
        try {
            DB::select('SELECT 1');

            return [
                'ok' => true,
                'details' => 'Подключение установлено',
            ];
        } catch (Throwable $exception) {
            $this->logFailure('MySQL', $exception);

            return [
                'ok' => false,
                'details' => 'Нет подключения',
            ];
        }
    }

    private function checkRedis(): array
    {
        try {
            app('redis')->connection()->ping();

            return [
                'ok' => true,
                'details' => 'Подключение установлено',
            ];
        } catch (Throwable $exception) {
            $this->logFailure('Redis', $exception);

            return [
                'ok' => false,
                'details' => 'Нет подключения',
            ];
        }
    }

    private function checkQueue(): array
    {
        try {
            $connection = config('queue.default');
            $driver = config("queue.connections.{$connection}.driver");

            if ($driver !== 'database') {
                return [
                    'ok' => true,
                    'details' => "Драйвер: {$driver}. Подсчёт задач не поддерживается этим монитором",
                ];
            }

            if (!Schema::hasTable('jobs')) {
                return [
                    'ok' => false,
                    'details' => 'Таблица jobs не найдена',
                ];
            }

            $pending = DB::table('jobs')->count();

            $failed = Schema::hasTable('failed_jobs')
                ? DB::table('failed_jobs')->count()
                : 0;

            return [
                'ok' => true,
                'details' => "Ожидают выполнения: {$pending}\nОшибочных задач: {$failed}",
            ];
        } catch (Throwable $exception) {
            $this->logFailure('Queue', $exception);

            return [
                'ok' => false,
                'details' => 'Не удалось проверить очередь',
            ];
        }
    }

    private function getDiskStatus(): array
    {
        try {
            $path = storage_path();
            $total = disk_total_space($path);
            $free = disk_free_space($path);

            if (
                $total === false
                || $free === false
                || $total <= 0
            ) {
                throw new \RuntimeException('Disk information is unavailable.');
            }

            $used = $total - $free;
            $usedPercent = round(($used / $total) * 100, 1);

            return [
                'ok' => true,
                'details' => implode("\n", [
                    'Занято: ' . $this->formatBytes($used) . " ({$usedPercent}%)",
                    'Свободно: ' . $this->formatBytes($free),
                    'Всего: ' . $this->formatBytes($total),
                ]),
            ];
        } catch (Throwable $exception) {
            $this->logFailure('Disk', $exception);

            return [
                'ok' => false,
                'details' => 'Не удалось получить информацию о диске',
            ];
        }
    }

    private function formatStatus(array $result): string
    {
        $icon = $result['ok'] ? '🟢' : '🔴';

        return $icon . ' ' . $result['details'];
    }

    private function formatBytes(int|float $bytes): string
    {
        $units = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];
        $size = (float) $bytes;
        $unit = 0;

        while ($size >= 1024 && $unit < count($units) - 1) {
            $size /= 1024;
            $unit++;
        }

        return round($size, 2) . ' ' . $units[$unit];
    }

    private function logFailure(
        string $component,
        Throwable $exception
    ): void {
        Log::warning("System monitor: {$component} check failed.", [
            'exception' => $exception->getMessage(),
        ]);
    }
}