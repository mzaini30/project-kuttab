<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplikasi mobile /m hanya untuk guru (dan super admin untuk pengecekan).
 */
class EnsureMobileUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Permintaan dari antrian offline dikirim lewat fetch — balas dengan
        // kode status, bukan pengalihan, agar antriannya bisa membedakan
        // "sesi habis" (tahan dulu) dari "ditolak" (buang).
        if (! $user) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'pesan' => 'Sesi berakhir.'], 401)
                : redirect()->guest(route('m.login'));
        }

        if (! $user->canUseMobileApp()) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'pesan' => 'Aplikasi ini khusus untuk guru.'], 403);
            }

            Auth::logout();

            return redirect()->route('m.login')
                ->withErrors(['email' => 'Aplikasi ini khusus untuk guru.']);
        }

        return $next($request);
    }
}
