<?php

namespace App\Http\Middleware;

use App\Models\RegistrationAccessCode;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Formulir PPDB hanya boleh dibuka setelah kode akses terverifikasi di
 * halaman gerbang (/pendaftaran). Verifikasi disimpan per sesi browser.
 */
class EnsurePpdbAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $codeId = $request->session()->get('ppdb_code_id');
        $code = $codeId ? RegistrationAccessCode::find($codeId) : null;

        if (! $code || ! $code->isUsable()) {
            $request->session()->forget('ppdb_code_id');

            return redirect()->route('ppdb.gate')
                ->withErrors(['code' => 'Sesi kode akses sudah berakhir, silakan masukkan kembali.']);
        }

        return $next($request);
    }
}
