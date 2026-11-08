<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Login dan terbitkan token Sanctum.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
            'device_name' => ['sometimes', 'string', 'max:255'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        // Verifikasi kredensial
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        abort_unless($user->canUseApi(), 403);

        $deviceName = $credentials['device_name'] ?? 'mobile';
        $token = $user->createToken($deviceName, ['*'], now()->addMinutes(config('sanctum.expiration')))->plainTextToken;

        return $this->successResponse([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'Login berhasil.');
    }

    /**
     * Ambil profil user yang sedang login.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();

        // Muat relasi anak bila user adalah orang tua
        if ($user->isParent()) {
            $user->load('children');
        }

        return $this->successResponse(
            new UserResource($user),
            'Profil pengguna.'
        );
    }

    /**
     * Logout: hapus token yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logout berhasil.');
    }
}
