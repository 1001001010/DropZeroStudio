<?php

declare(strict_types=1);

use App\Http\Middleware\{
    AdminMiddleware,
    HandleInertiaRequests,
};
use Illuminate\Foundation\{
    Application,
    Configuration\Exceptions,
    Configuration\Middleware,
};
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

/*
|--------------------------------------------------------------------------
| Конфигурация приложения
|--------------------------------------------------------------------------
|
| Определяет базовый путь приложения, подключение маршрутов,
| глобальные middleware и обработку исключений.
|
*/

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

        // Middleware, которые добавляются ко всем web-маршрутам.
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Псевдонимы middleware для использования в маршрутах.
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
        // Дополнительная настройка обработки исключений.
    })

    ->create();