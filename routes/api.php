<?php

use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\Webhooks\CdekWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Webhooks CDEK
|--------------------------------------------------------------------------
*/

// Принимает уведомления о событиях, связанных с доставкой.
Route::post('/webhooks/cdek', CdekWebhookController::class)
    ->name('webhooks.cdek');

/*
|--------------------------------------------------------------------------
| Telegram Webhook
|--------------------------------------------------------------------------
*/

// Принимает обновления Telegram Bot API.
Route::post('/webhooks/telegram', [TelegramWebhookController::class, 'handle'])
    ->name('webhooks.telegram');