<?php

use App\Http\Controllers\ReportCardPdfController;
use App\Models\Campus;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // Statistik ringkas untuk section "proof" pada landing page.
    $stats = [
        'campuses' => Campus::count(),
        'students' => Student::count(),
        'tutors' => User::where('role', 'tutor')->count(),
        'subjects' => Subject::count(),
    ];

    return view('welcome', compact('stats'));
});

// Cetak rapot akademik (PDF). Dilindungi auth + otorisasi per peran di controller.
Route::middleware('auth')->group(function () {
    Route::get('/raport/akademik/{reportCard}', [ReportCardPdfController::class, 'akademik'])
        ->name('raport.akademik');
});
