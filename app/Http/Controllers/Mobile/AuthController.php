<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login khusus aplikasi mobile (/m).
 *
 * Memakai guard & tabel users yang sama dengan portal web, tetapi dengan
 * halaman sendiri agar tetap terasa seperti aplikasi saat dipasang sebagai PWA
 * (portal Filament terlalu berat untuk layar ponsel).
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->canUseMobileApp()) {
            return redirect()->route('m.dashboard');
        }

        return view('mobile.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }

        if (! Auth::user()->canUseMobileApp()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Aplikasi ini khusus untuk guru. Orang tua silakan memakai portal /ortu.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('m.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('m.login');
    }
}
