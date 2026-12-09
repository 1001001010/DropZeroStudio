<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Telegram\TelegramNotificationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Регистрирует сервисы приложения.
     */
    public function register(): void
    {
        //
    }

    /**
     * Настраивает сервисы приложения.
     */
    public function boot(): void
    {
        // Отправка OTP: ограничения по IP, фигурке и email.
        RateLimiter::for('otp-send', function (Request $request) {
            $ip = $request->ip();

            $toyCode = strtoupper(trim(
                (string) $request->input('toy_code', '')
            ));

            $toyHash = hash('sha256', $toyCode);

            $limits = [
                Limit::perMinute(10)
                    ->by("otp-send-ip-minute:{$ip}"),

                Limit::perHour(30)
                    ->by("otp-send-ip-hour:{$ip}"),

                Limit::perMinute(1)
                    ->by("otp-send-toy-minute:{$toyHash}"),

                Limit::perHour(5)
                    ->by("otp-send-toy-hour:{$toyHash}"),
            ];

            $email = strtolower(trim(
                (string) $request->input('email', '')
            ));

            if ($email !== '') {
                $emailHash = hash('sha256', $email);

                $limits[] = Limit::perMinute(1)
                    ->by("otp-send-email-minute:{$emailHash}");

                $limits[] = Limit::perHour(5)
                    ->by("otp-send-email-hour:{$emailHash}");
            }

            return $limits;
        });

        // Проверка OTP: ограничения по IP и идентификатору операции.
        RateLimiter::for('otp-verify', function (Request $request) {
            $ip = $request->ip();

            $limits = [
                Limit::perMinute(10)
                    ->by("otp-verify-ip:{$ip}"),
            ];

            $identifier = strtolower(trim(
                (string) (
                $request->input('email')
                    ?: $request->input('toy_code', '')
                )
            ));

            if ($identifier !== '') {
                $identifierHash = hash('sha256', $identifier);

                $limits[] = Limit::perMinute(10)
                    ->by("otp-verify-subject:{$identifierHash}");
            }

            return $limits;
        });

        RateLimiter::for('toy-lookup', function (Request $request) {
            return [
                Limit::perMinute(30)
                    ->by('toy-lookup-minute:' . $request->ip()),

                Limit::perHour(300)
                    ->by('toy-lookup-hour:' . $request->ip()),
            ];
        });

        // Уведомление о задачах, окончательно завершившихся ошибкой.
        Queue::failing(function (JobFailed $event): void {
            $jobName = $event->job->resolveName();

            $message = implode("\n", [
                '🔴 <b>Ошибка фоновой задачи DropZeroStudio</b>',
                '',
                '<b>Задача:</b> ' . e($jobName),
                '<b>Подключение:</b> ' . e($event->connectionName),
                '<b>Очередь:</b> ' . e($event->job->getQueue()),
                '<b>Ошибка:</b> ' . e($event->exception::class),
                '<b>Время:</b> ' . now()->format('d.m.Y H:i:s'),
                '',
                'Подробности доступны в журнале Laravel.',
            ]);

            app(TelegramNotificationService::class)->send($message);
        });
    }
}
