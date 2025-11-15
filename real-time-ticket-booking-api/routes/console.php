<?php

use App\Jobs\CleanupExpiredReservations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Süresi dolmuş rezervasyonları temizleme - Her dakika çalışır
// Queue worker olmadan direkt command olarak çalışır (daha basit)
Schedule::command('reservations:cleanup-expired --limit=100')
    ->everyMinute()
    ->name('cleanup-expired-reservations')
    ->withoutOverlapping(); // Aynı anda birden fazla çalışmasını önler

// Alternatif: Queue ile çalıştırma (queue worker gerekir)
// Schedule::call(function () {
//     CleanupExpiredReservations::dispatch(100);
// })->everyMinute()->name('cleanup-expired-reservations-queue');
