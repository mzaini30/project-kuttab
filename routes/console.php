<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Buat tagihan SPP bulan berjalan otomatis setiap awal bulan (tgl 1, 00:05).
Schedule::command('billing:generate-spp', ['--month' => now()->month])
    ->monthlyOn(1, '00:05')
    ->timezone('Asia/Jakarta');
