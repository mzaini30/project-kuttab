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

// Reminder WA tagihan/SPP belum lunas: H-3, hari-H, lalu tiap 3 hari saat menunggak.
Schedule::command('billing:send-reminders')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta');

// Reminder WA wali asuh GOTAPS, jadwal sama dengan reminder tagihan.
// Dipisah jamnya agar tidak menumpuk di antrean pengiriman Watzap.
Schedule::command('gotaps:send-reminders')
    ->dailyAt('08:30')
    ->timezone('Asia/Jakarta');
