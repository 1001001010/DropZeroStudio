<?php

declare(strict_types=1);

use App\Http\Middleware\{
    AdminMiddleware,
    HandleInertiaRequests,
};
use App\Services\Telegram\TelegramApiService;
use Illuminate\Foundation\{
    Application,
    Configuration\Exceptions,
    Configuration\Middleware,
};
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))

    /*
    |--------------------------------------------------------------------------
    | Регистрация маршрутов
    |--------------------------------------------------------------------------
    */

    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )

    /*
    |--------------------------------------------------------------------------
    | Регистрация middleware
    |--------------------------------------------------------------------------
    */

    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin' => AdminMiddleware::class,
        ]);
    })

    /*
    |--------------------------------------------------------------------------
    | Обработка исключений
    |--------------------------------------------------------------------------
    */

    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->report(function (Throwable $exception): void {

            // Не отправляем уведомления во время автоматических тестов.
            if (app()->runningUnitTests()) {
                return;
            }

            try {
                $request = request();

                $environment = app()->environment();

                $message = mb_substr(
                    $exception->getMessage(),
                    0,
                    1000
                );

                $requestInfo = app()->runningInConsole()
                    ? 'CLI'
                    : $request->method() . ' ' . $request->path();

                $telegramMessage = implode("\n", [
                    '<b>🚨 Ошибка Laravel</b>',
                    '',
                    '<b>Окружение:</b> ' . e($environment),
                    '<b>Тип:</b> ' . e($exception::class),
                    '<b>Сообщение:</b>',
                    e($message),
                    '',
                    '<b>Запрос:</b> ' . e($requestInfo),
                    '<b>Файл:</b> ' . e(basename($exception->getFile())),
                    '<b>Строка:</b> ' . $exception->getLine(),
                    '<b>Время:</b> ' . now()->format('d.m.Y H:i:s'),
                ]);

                app(TelegramApiService::class)->sendMessage(
                    $telegramMessage
                );

            } catch (Throwable $telegramException) {
                // Ошибка Telegram не должна ломать обработку исходного исключения.
                logger()->warning(
                    'Не удалось отправить уведомление об ошибке в Telegram.',
                    [
                        'exception' => $telegramException::class,
                    ]
                );
            }
        });
    })

    ->create();