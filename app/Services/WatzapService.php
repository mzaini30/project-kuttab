<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Klien tipis untuk API Watzap.id (https://api-docs.watzap.id).
 * Dipakai untuk kirim reminder tagihan/SPP lewat WhatsApp.
 */
class WatzapService
{
    public function isConfigured(): bool
    {
        return filled(config('watzap.api_key')) && filled(config('watzap.number_key'));
    }

    /**
     * Kirim satu pesan teks. Mengembalikan true bila API menerima permintaan.
     * Kegagalan (nomor tidak valid, kredensial kosong, API down) dicatat ke
     * log dan tidak melempar exception — pemanggil (reminder massal) tetap
     * lanjut memproses tagihan lain walau satu nomor gagal.
     */
    public function send(?string $phone, string $message): bool
    {
        $phone = $this->normalizePhone($phone);

        if (! $phone) {
            return false;
        }

        if (! $this->isConfigured()) {
            Log::warning('Watzap belum dikonfigurasi (WATZAP_API_KEY / WATZAP_NUMBER_KEY kosong).');

            return false;
        }

        try {
            $response = Http::timeout(15)->post(rtrim(config('watzap.base_url'), '/').'/send_message', [
                'api_key' => config('watzap.api_key'),
                'number_key' => config('watzap.number_key'),
                'phone_no' => $phone,
                'message' => $message,
            ]);

            if (! $response->successful()) {
                Log::warning('Watzap gagal mengirim pesan.', [
                    'phone' => $phone,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('Watzap error saat mengirim pesan: '.$e->getMessage(), ['phone' => $phone]);

            return false;
        }
    }

    /**
     * Nomor Indonesia -> format 62xxxxxxxxxx (tanpa +/spasi/strip/leading 0),
     * sesuai yang disyaratkan API Watzap.
     */
    public function normalizePhone(?string $phone): ?string
    {
        if (blank($phone)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);

        if (blank($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }
}
