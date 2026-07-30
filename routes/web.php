<?php

use App\Http\Controllers\QuranReportPdfController;
use App\Http\Controllers\ReportCardPdfController;
use App\Http\Controllers\ScoreSheetPdfController;
use App\Models\Campus;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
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

// Panduan penggunaan aplikasi (PDF). Publik — dokumen manual untuk semua peran.
Route::get('/panduan', function () {
    return Pdf::loadView('panduan')
        ->setPaper('a4', 'portrait')
        ->stream('panduan-penggunaan-homeschooling.pdf');
})->name('panduan');

// Cetak rapot (PDF). Dilindungi auth + otorisasi per peran di controller.
Route::middleware('auth')->group(function () {
    Route::get('/raport/akademik/{reportCard}', [ReportCardPdfController::class, 'akademik'])
        ->name('raport.akademik');
    Route::get('/raport/mid/{reportCard}', [ReportCardPdfController::class, 'mid'])
        ->name('raport.mid');
    Route::get('/raport/tahsin/{tahsinReport}', [QuranReportPdfController::class, 'tahsin'])
        ->name('raport.tahsin');
    Route::get('/raport/tahfidz/{tahfidzReport}', [QuranReportPdfController::class, 'tahfidz'])
        ->name('raport.tahfidz');
    Route::get('/raport/juziyah/{tahfidzReport}', [QuranReportPdfController::class, 'juziyah'])
        ->name('raport.juziyah');

    // Cetak lembar Olah Nilai Mapel (rekap perhitungan & daftar nilai rapot).
    Route::get('/olah-nilai/{scoreSheet}/rekap', [ScoreSheetPdfController::class, 'rekap'])
        ->name('olah-nilai.rekap');
    Route::get('/olah-nilai/{scoreSheet}/raport', [ScoreSheetPdfController::class, 'raport'])
        ->name('olah-nilai.raport');
});
