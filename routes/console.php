<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Вывод случайной вдохновляющей цитаты.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Вывод вдохновляющей цитаты');

// Синхронизация отправлений СДЭК каждые 15 минут.
Schedule::command('cdek:sync-shipments')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Ежедневная резервная копия базы данных в 00:00 по Иркутску.
Schedule::command('backup:telegram')
    ->dailyAt('00:00')
    ->timezone('Asia/Irkutsk')
    ->withoutOverlapping();

// Мониторинг доступности MySQL каждую минуту.
Schedule::command('app:monitor-mysql')
    ->everyMinute()
    ->withoutOverlapping();

// Мониторинг доступности Redis каждую минуту.
Schedule::command('app:monitor-redis')
    ->everyMinute()
    ->withoutOverlapping();
