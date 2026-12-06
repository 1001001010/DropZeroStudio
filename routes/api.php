<?php
use App\Http\Controllers\Webhooks\CdekWebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Вебхуки CDEK
|--------------------------------------------------------------------------
|
| Маршруты для приёма уведомлений от API СДЭК.
|
*/

// Принимает уведомления о событиях, связанных с доставкой.
Route::post('/webhooks/cdek', CdekWebhookController::class)->name('webhooks.cdek');
