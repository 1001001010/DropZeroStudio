<?php

declare(strict_types=1);

use Monolog\Handler\NullHandler;

return [

    /*
    |--------------------------------------------------------------------------
    | Канал логирования по умолчанию
    |--------------------------------------------------------------------------
    |
    | stack объединяет каналы, указанные в LOG_STACK.
    |
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    /*
    |--------------------------------------------------------------------------
    | Логирование устаревших функций
    |--------------------------------------------------------------------------
    |
    | Предупреждения о deprecated-функциях не записываются в основной лог.
    | При необходимости канал можно изменить через .env.
    |
    */

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Каналы логирования
    |--------------------------------------------------------------------------
    |
    */

    'channels' => [

        /*
         * Основной канал приложения.
         */
        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', env('LOG_STACK', 'daily')),
            'ignore_exceptions' => false,
        ],

        /*
         * Ежедневные файлы с автоматической ротацией.
         */
        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],

        /*
         * Единый файл логирования без ротации.
         * Можно использовать при необходимости через LOG_STACK.
         */
        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        /*
         * Канал, который полностью игнорирует сообщения.
         */
        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        /*
         * Резервный канал на случай ошибки основного логирования.
         */
        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];