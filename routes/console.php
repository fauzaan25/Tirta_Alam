<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Batalkan booking menunggu yang belum dibayar setelah 24 jam (dijalankan tiap jam).
Schedule::command('booking:kedaluwarsa')->hourly();
