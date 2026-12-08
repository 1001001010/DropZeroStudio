<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::controller(AuthenticatedSessionController::class)->group(function () {
    Route::get('/login', 'login')->name('login');
    Route::post('/logout', 'destroy')->middleware('auth')->name('logout');

    Route::middleware('guest')->group(function () {
        Route::post('/login', 'code')->middleware('throttle:toy-lookup')->name('login.store');
        Route::post('/resend', 'resendCode')->middleware('throttle:otp-send')->name('resend');

        Route::prefix('auth/registration')->name('auth.registration.')->group(function () {
            Route::post('/verify', 'verify')->middleware('throttle:otp-send')->name('verify');
            Route::post('/confirm', 'confirm')->middleware('throttle:otp-verify')->name('confirm');
        });

        Route::prefix('auth/login')->name('auth.login.')->group(function () {
            Route::post('/', 'toyLoginCode')->middleware('throttle:otp-send')->name('send-code');
            Route::post('/confirm', 'confirmToyLogin')->middleware('throttle:otp-verify')->name('confirm');
        });
    });
});