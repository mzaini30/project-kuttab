<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Autentikasi (publik)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login');

// Route yang memerlukan token Sanctum
Route::middleware(['auth:sanctum', 'api.user'])->group(function () {
    // Profil & logout
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Jadwal (disaring berdasarkan peran user)
    Route::get('/schedules', [ScheduleController::class, 'index']);

    // Presensi / logbook harian
    Route::post('/attendances', [AttendanceController::class, 'store']);

    // Data anak (siswa) untuk orang tua
    Route::get('/children', [StudentController::class, 'children']);
    Route::get('/students/{student}/spp', [StudentController::class, 'spp']);
    Route::get('/students/{student}/report-cards', [StudentController::class, 'reportCards']);
    Route::get('/students/{student}/attendances', [StudentController::class, 'attendances']);
});
