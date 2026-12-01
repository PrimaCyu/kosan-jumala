<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal Otomatis Kedaluwarsa Booking:
// - 2 jam untuk booking yang belum melampirkan bukti pembayaran
// - 24 jam (1x24 jam SLA) untuk booking dengan bukti pembayaran / COD menunggu verifikasi admin
\Illuminate\Support\Facades\Schedule::command('kosan:expire-pending --hours=2 --paid-hours=24')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->runInBackground();

