<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Veb-sayt statistikalarının hər gün sonunda və saatbaşı avtomatik ERP bazasında saxlanması
\Illuminate\Support\Facades\Schedule::command('traffic:sync-ga4')
    ->dailyAt('23:55')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/ga4-sync.log'));

\Illuminate\Support\Facades\Schedule::command('traffic:sync-ga4')
    ->dailyAt('00:05')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/ga4-sync.log'));

\Illuminate\Support\Facades\Schedule::command('traffic:sync-ga4')
    ->hourly()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/ga4-sync.log'));

// Avtomatik çıxış deaktiv edilib — işçilər özləri çıxış etmədən sistem çıxış yazmır.

// 6 aydan köhnə QR davamiyyət loglarını və köhnə tabel qeydlərini hər gecə avtomatik təmizləyir
\Illuminate\Support\Facades\Schedule::command('attendance:prune --months=6')
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/attendance-prune.log'));


