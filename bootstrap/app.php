<?php

use App\Http\Middleware\EnsureApiUser;
use App\Http\Middleware\EnsureMobileUser;
use App\Http\Middleware\EnsurePpdbAccess;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Proxy terpercaya dibaca dari config/trustedproxy.php saat request.
        $middleware->append(SecurityHeaders::class);

        // Tidak ada route `login` global (login ada di tiap panel Filament).
        // Arahkan tamu pada route web non-API ke halaman login admin agar
        // middleware `auth` tidak melempar RouteNotFoundException (500).
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            // Aplikasi mobile punya halaman login sendiri.
            if ($request->is('m') || $request->is('m/*')) {
                return route('m.login');
            }

            return route('filament.admin.auth.login');
        });

        $middleware->alias([
            'api.user' => EnsureApiUser::class,
            'mobile' => EnsureMobileUser::class,
            'ppdb.access' => EnsurePpdbAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->respond(fn (Response $response) => SecurityHeaders::apply($response, request()));

        // Pastikan seluruh error pada route API dikembalikan sebagai JSON standar.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return match (true) {
                $e instanceof ValidationException => response()->json([
                    'success' => false,
                    'message' => 'Data yang dikirim tidak valid.',
                    'errors' => $e->errors(),
                ], 422),

                $e instanceof AuthenticationException => response()->json([
                    'success' => false,
                    'message' => 'Anda belum terautentikasi.',
                    'errors' => null,
                ], 401),

                $e instanceof AuthorizationException => response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk tindakan ini.',
                    'errors' => null,
                ], 403),

                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan.',
                    'errors' => null,
                ], 404),

                default => response()->json([
                    'success' => false,
                    'message' => app()->hasDebugModeEnabled() ? $e->getMessage() : 'Terjadi kesalahan pada server.',
                    'errors' => null,
                ], $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500,
                    $e instanceof HttpExceptionInterface ? $e->getHeaders() : []),
            };
        });
    })->create();
