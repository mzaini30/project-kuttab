<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;

class PrintDate
{
    /**
     * Format tanggal cetak untuk kop PDF (mis. "12 Desember 2026").
     * Ambil query `tanggal` (Y-m-d) bila valid; selain itu pakai hari ini.
     */
    public static function format(Request $request, string $field = 'tanggal'): string
    {
        $raw = trim((string) $request->query($field, ''));
        $bagian = preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) ? array_map('intval', explode('-', $raw)) : [];
        $date = count($bagian) === 3 && checkdate($bagian[1], $bagian[2], $bagian[0])
            ? Date::createFromFormat('Y-m-d', $raw)
            : Date::now();

        static $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return $date->day . ' ' . $bulan[(int) $date->month] . ' ' . $date->year;
    }
}
