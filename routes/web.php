<?php

use App\Http\Controllers\Admin\{
    AdminController,
    Cdek\CdekCalculatorController,
    Cdek\CdekLocationController,
    Cdek\CdekOfficeImageController,
    CdekShipmentController,
    OrderController,
    OrderPaymentController,
};
use App\Http\Controllers\{
    DropController,
    LegalController,
    SkinController,
    ToyController,
};
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/

// Главная страница.
Route::get('/', [ToyController::class, 'welcome'])->name('home');

// Юридические документы.
Route::controller(LegalController::class)
    ->prefix('legal')
    ->name('legal.')
    ->group(function (): void {
        Route::get('/privacy', 'privacy')->name('privacy');
        Route::get('/personal-data-consent', 'personalDataConsent')->name('personal-data-consent');
        Route::get('/terms', 'terms')->name('terms');
        Route::get('/offer', 'offer')->name('offer');
    });

// Профиль владельца фигурки.
Route::get('/toy/{code}', [ProfileController::class, 'profile'])
    ->middleware('auth')
    ->name('toy.profile');

// Изображения пунктов выдачи CDEK.
Route::get('/cdek/office-images/{uuid}', [CdekOfficeImageController::class, 'show'])
    ->whereUuid('uuid')
    ->name('cdek.office-image');

/*
|--------------------------------------------------------------------------
| Admin routes
|--------------------------------------------------------------------------
|
| Все маршруты доступны только авторизованным администраторам.
|
*/

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {

        // Главная административной панели.
        Route::get('/', [AdminController::class, 'index'])->name('index');

        // Управление отправлениями CDEK.
        Route::prefix('cdek/shipments')
            ->name('cdek.shipments.')
            ->controller(CdekShipmentController::class)
            ->group(function (): void {
            Route::post('/{order}', 'store')->name('store');
            Route::post('/{order}/sync', 'sync')->name('sync');
            Route::delete('/{order}', 'destroy')->name('destroy');
        });

        // Синхронизация отправления CDEK.
        Route::post('/orders/{order}/cdek/sync', [CdekShipmentController::class, 'sync'])
            ->name('orders.cdek.sync');

        // Управление заказами.
        Route::controller(OrderController::class)
            ->prefix('orders')
            ->name('orders.')
            ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/{order}', 'show')->name('show');
            Route::get('/{order}/payment/receipt', 'downloadPaymentReceipt')->name('payments.receipt');
        });

        // Управление оплатой заказов.
        Route::controller(OrderPaymentController::class)
            ->prefix('orders/{order}/payment')
            ->name('payments.')
            ->group(function (): void {
            Route::post('/', 'storePayment')->name('store');
            Route::put('/', 'updatePayment')->name('update');
        });

        // Управление юридическими документами.
        Route::controller(LegalController::class)
            ->prefix('legal')
            ->name('legal.')
            ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/{document}/versions', 'storeVersion')->name('versions.store');
            Route::put('/{document}/versions/{version}', 'updateVersion')->name('versions.update');
            Route::post('/{document}/versions/{version}/publish', 'publishVersion')->name('versions.publish');
        });

        // Справочники CDEK.
        Route::prefix('cdek')
            ->name('cdek.')
            ->controller(CdekLocationController::class)
            ->group(function (): void {
            Route::get('/cities', 'cities')->name('cities');
            Route::get('/pickup-points', 'pickupPoints')->name('pickup-points');
        });

        // Управление скинами.
        Route::controller(SkinController::class)
            ->prefix('skins')
            ->name('skins.')
            ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{skin}', 'update')->name('update');
            Route::delete('/{skin}', 'destroy')->name('destroy');
            Route::post('/{skin}/restore', 'restore')->withTrashed()->name('restore');
        });

        // Управление коллекциями.
        Route::controller(DropController::class)
            ->prefix('drops')
            ->name('drops.')
            ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/{drop}', 'update')->name('update');
            Route::delete('/{drop}', 'destroy')->name('destroy');
        });

        // Расчёт стоимости доставки CDEK.
        Route::post('/cdek/calculate', [CdekCalculatorController::class, 'calculate'])
            ->name('cdek.calculate');

        // Управление фигурками.
        Route::controller(ToyController::class)
            ->prefix('toys')
            ->name('toys.')
            ->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::delete('/{toy}', 'destroy')->name('destroy');
            Route::post('/{toy}/restore', 'restore')->withTrashed()->name('restore');
        });
    });

/*
|--------------------------------------------------------------------------
| Additional routes
|--------------------------------------------------------------------------
*/

// Настройки профиля и авторизация.
require __DIR__ . '/settings.php';
require __DIR__ . '/auth.php';
