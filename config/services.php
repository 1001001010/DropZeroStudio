<?php
declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Сторонние сервисы
    |--------------------------------------------------------------------------
    |
    | Здесь хранятся настройки и учётные данные внешних API.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | CDEK
    |--------------------------------------------------------------------------
    |
    | Интеграция с API СДЭК:
    | - расчёт стоимости доставки;
    | - получение пунктов выдачи;
    | - создание отправлений;
    | - работа с документами;
    | - обработка вебхуков.
    |
    */

    'cdek' => [

        'test_mode' => (bool) env('CDEK_TEST_MODE', true),

        'client_id' => env('CDEK_CLIENT_ID'),

        'client_secret' => env('CDEK_CLIENT_SECRET'),

        'api_url' => env(
            'CDEK_API_URL',
            'https://api.edu.cdek.ru/v2'
        ),

        'file_url' => env(
            'CDEK_FILE_URL',
            'https://gateway.edu.cdek.ru'
        ),

        'webhook_secret' => env('CDEK_WEBHOOK_SECRET'),
    ],

    'telegram' => [
        'token' => env('TELEGRAM_BOT_TOKEN'),
        'username' => env('TELEGRAM_BOT_USERNAME'),
        'admin_ids' => array_filter(
            array_map(
                'trim',
                explode(',', env('TELEGRAM_ADMIN_IDS', ''))
            )
        ),
        'admin_group_id' => env('TELEGRAM_ADMIN_GROUP_ID'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],
];