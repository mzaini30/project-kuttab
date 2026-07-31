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

        if (! $user) {
            return redirect()->guest(route('m.login'));
        }

        if (! $user->canUseMobileApp()) {
            Auth::logout();

            return redirect()->route('m.login')
                ->withErrors(['email' => 'Aplikasi ini khusus untuk guru.']);
        }

        return $next($request);
    }
}
