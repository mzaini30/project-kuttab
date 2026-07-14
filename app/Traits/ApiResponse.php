<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * Format response JSON standar untuk seluruh REST API.
 *
 * Struktur konsisten:
 * {
 *   "success": bool,
 *   "message": string,
 *   "data": mixed|null,
 *   "errors": object|null
 * }
 */
trait ApiResponse
{
    /**
     * Response sukses.
     */
    protected function successResponse(mixed $data = null, string $message = 'Berhasil', int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    /**
     * Response error.
     *
     * @param  array<string, mixed>|null  $errors
     */
    protected function errorResponse(string $message = 'Terjadi kesalahan', int $code = 400, ?array $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $code);
    }
}
