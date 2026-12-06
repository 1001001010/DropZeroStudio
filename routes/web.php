<?php

declare(strict_types=1);

use App\Http\Controllers\Account\ToyProfileController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\Cdek\{
    CdekCalculatorController,
    CdekLocationController,
    CdekOfficeImageController,
    CdekShipmentController,
};
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\Catalog\{
    DropController,
    SkinController,
    ToyController,
};
use App\Http\Controllers\Admin\Orders\{
    OrderController,
    OrderPaymentController,
};
use App\Http\Controllers\{
    LegalController,
};
use App\Http\Controllers\Frontend\PublicCollectionController;
use App\Http\Controllers\Frontend\SeoController;
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| Публичные маршруты
|--------------------------------------------------------------------------
|
| Маршруты, доступные без авторизации.
|
*/
// Главная страница.
Route::get('/', HomeController::class)->name('home');

// Публичные юридические документы.
Route::controller(LegalController::class)->prefix('legal')->name('legal.')->group(function (): void {
    Route::get('/privacy', 'privacy')->name('privacy');
    Route::get('/personal-data-consent', 'personalDataConsent')->name('personal-data-consent');
    Route::get('/terms', 'terms')->name('terms');
    Route::get('/offer', 'offer')->name('offer');
});
// Публичная коллекция персонажей.
Route::get('/collection', [PublicCollectionController::class, 'index'])->name('collection.index');
// Отдельная страница персонажа.
Route::get('/characters/{skin:slug}', [PublicCollectionController::class, 'show'])->name('characters.show');
// Профиль владельца фигурки.
Route::get('/toy/{code}', [ToyProfileController::class, 'profile'])->middleware('auth')->name('toy.profile');
// SEO: файл robots.txt.
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
// SEO: карта сайта.
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
// Изображения пунктов выдачи CDEK.
Route::get('/cdek/office-images/{uuid}', [CdekOfficeImageController::class, 'show'])->whereUuid('uuid')->name('cdek.office-image');

/*
|--------------------------------------------------------------------------
| Маршруты административной панели
|--------------------------------------------------------------------------
|
| Все маршруты доступны только авторизованным администраторам.
|
*/

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    // Главная административной панели.
    Route::get('/', [AdminController::class, 'index'])->name('index');

    /*
    |--------------------------------------------------------------------------
    | Управление отправлениями CDEK
    |--------------------------------------------------------------------------
    */
    Route::controller(CdekShipmentController::class)->prefix('cdek/shipments')->name('cdek.shipments.')->group(function (): void {
        Route::post('/{order}', 'store')->name('store');
        Route::post('/{order}/sync', 'sync')->name('sync');
        Route::delete('/{order}', 'destroy')->name('destroy');
    });

    // Синхронизация отправления CDEK из раздела заказов.
    Route::post('/orders/{order}/cdek/sync', [CdekShipmentController::class, 'sync'])->name('orders.cdek.sync');

    /*
    |--------------------------------------------------------------------------
    | Управление заказами
    |--------------------------------------------------------------------------
    */
    Route::controller(OrderController::class)->prefix('orders')->name('orders.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{order}', 'show')->name('show');

        // Скачивание чека об оплате заказа.
        Route::get('/{order}/payment/receipt', 'downloadPaymentReceipt')->name('payments.receipt');
    });

    /*
    |--------------------------------------------------------------------------
    | Управление оплатой заказов
    |--------------------------------------------------------------------------
    */
    Route::controller(OrderPaymentController::class)->prefix('orders/{order}/payment')->name('payments.')->group(function (): void {
        Route::post('/', 'storePayment')->name('store');
        Route::put('/', 'updatePayment')->name('update');
    });

    /*
    |--------------------------------------------------------------------------
    | Управление юридическими документами
    |--------------------------------------------------------------------------
    */
    Route::controller(LegalController::class)->prefix('legal')->name('legal.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        // Создание новой версии документа.
        Route::post('/{document}/versions', 'storeVersion')->name('versions.store');
        // Редактирование версии документа.
        Route::put('/{document}/versions/{version}', 'updateVersion')->name('versions.update');
        // Публикация версии документа.
        Route::post('/{document}/versions/{version}/publish', 'publishVersion')->name('versions.publish');
    });

    /*
    |--------------------------------------------------------------------------
    | Справочники CDEK
    |--------------------------------------------------------------------------
    */
    Route::controller(CdekLocationController::class)->prefix('cdek')->name('cdek.')->group(function (): void {
        Route::get('/cities', 'cities')->name('cities');
        Route::get('/pickup-points', 'pickupPoints')->name('pickup-points');
    });

    /*
    |--------------------------------------------------------------------------
    | Управление скинами
    |--------------------------------------------------------------------------
    */
    Route::controller(SkinController::class)->prefix('skins')->name('skins.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{skin}', 'update')->name('update');
        Route::delete('/{skin}', 'destroy')->name('destroy');
        // Восстановление ранее удалённого скина.
        Route::post('/{skin}/restore', 'restore')->withTrashed()->name('restore');
    });

    /*
    |--------------------------------------------------------------------------
    | Управление дропами
    |--------------------------------------------------------------------------
    */
    Route::controller(DropController::class)->prefix('drops')->name('drops.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{drop}', 'update')->name('update');
        Route::delete('/{drop}', 'destroy')->name('destroy');
    });
    // Расчёт стоимости доставки CDEK.
    Route::post('/cdek/calculate', [CdekCalculatorController::class, 'calculate'])
        ->name('cdek.calculate');

    /*
    |--------------------------------------------------------------------------
    | Управление фигурками
    |--------------------------------------------------------------------------
    */

    Route::controller(ToyController::class)->prefix('toys')->name('toys.')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::delete('/{toy}', 'destroy')->name('destroy');
        // Восстановление ранее удалённой фигурки.
        Route::post('/{toy}/restore', 'restore')->withTrashed()->name('restore');
    });
});

/*
|--------------------------------------------------------------------------
| Подключение дополнительных маршрутов
|--------------------------------------------------------------------------
|
| Авторизация и регистрация подключаются из отдельного файла.
|
*/

// Маршруты авторизации и регистрации.
require __DIR__ . '/auth.php';
