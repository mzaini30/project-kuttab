<?php

namespace App\Http\Controllers\Mobile\Concerns;

use App\Models\ScoreSheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Perilaku bersama formulir mobile yang menempel pada satu lembar nilai.
 *
 * Dipakai bersama oleh pengisian nilai dan jurnal — bentuk balasannya adalah
 * kontrak dengan antrian luring di sisi peramban, jadi harus sama persis.
 */
trait HandlesSheetForms
{
    /**
     * Balasan setelah menyimpan.
     *
     * Antrian offline mengirim ulang lewat fetch dan butuh balasan JSON —
     * redirect akan diikuti fetch dan menyulitkan pembedaan sukses dari
     * pengalihan ke halaman login saat sesi habis.
     */
    protected function tersimpan(Request $request, string $pesan): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'pesan' => $pesan]);
        }

        return back()->with('status', $pesan);
    }

    protected function authorizeSheet(ScoreSheet $sheet): void
    {
        $user = Auth::user();

        abort_unless(
            $user->isSuperAdmin() || $sheet->tutor_id === $user->id,
            Response::HTTP_FORBIDDEN,
            'Lembar nilai ini bukan milik Anda.'
        );
    }
}
