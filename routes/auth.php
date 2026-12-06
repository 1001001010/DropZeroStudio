<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Авторизация и регистрация
|--------------------------------------------------------------------------
|
| Маршруты для входа, выхода, регистрации фигурок
| и подтверждения электронной почты.
|
*/

Route::controller(AuthenticatedSessionController::class)->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Общие маршруты авторизации
    |--------------------------------------------------------------------------
    */

    // Отображение страницы входа.
    Route::get('/login', 'login')->name('login');

    // Завершение пользовательской сессии.
    Route::post('/logout', 'destroy')->middleware('auth')->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Регистрация и вход для гостей
    |--------------------------------------------------------------------------
    |
    | Доступны только пользователям, которые ещё не авторизованы.
    |
    */

    Route::middleware('guest')->group(function () {

        // Проверка кода фигурки перед регистрацией или входом.
        Route::post('/login', 'code')->name('login.store');

        /*
         * Регистрация новой фигурки.
         */
        Route::prefix('auth/registration')->name('auth.registration.')->group(function () {

            // Проверка Secret Key и отправка кода подтверждения.
            Route::post('/verify', 'verify')->name('verify');

            // Подтверждение электронной почты и завершение регистрации.
            Route::post('/confirm', 'confirm')->name('confirm');
        });

        /*
         * Вход владельца ранее зарегистрированной фигурки.
         */
        Route::prefix('auth/login')->name('auth.login.')->group(function () {

            // Отправка кода подтверждения на почту владельца.
            Route::post('/', 'toyLoginCode')->name('send-code');

            // Проверка кода и авторизация владельца.
            Route::post('/confirm', 'confirmToyLogin')->name('confirm');
        });
    });
});