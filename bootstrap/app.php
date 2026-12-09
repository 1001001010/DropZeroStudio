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



                $errorDetails = $exception::class . "\n" . mb_substr(
                        $exception->getMessage(),
                        0,
                        1200
                    );

                $telegramMessage = implode("\n", [
                    '<b>🚨 DROPZEROSTUDIO</b>',
                    '<code>APPLICATION ERROR</code>',
                    '',
                    '━━━━━━━━━━━━━━━━━━',
                    '',
                    '<b>Окружение</b> · <code>' . e($environment) . '</code>',
                    '<b>Тип</b> · <code>' . e(class_basename($exception)) . '</code>',
                    '',
                    '<b>Текст исключения</b>',
                    '<pre>' . e($errorDetails) . '</pre>',
                    '',
                    '━━━━━━━━━━━━━━━━━━',
                    '',
                    '<b>Запрос</b> · <code>' . e($requestInfo) . '</code>',
                    '<b>Файл</b> · <code>' . e(basename($exception->getFile())) . '</code>',
                    '<b>Строка</b> · <code>' . $exception->getLine() . '</code>',
                    '',
                    '<b>Время</b> · <code>' . now()->format('d.m.Y H:i:s') . '</code>',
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
