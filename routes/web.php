<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\BboPdfController;
use App\Http\Controllers\DaftarHadirPdfController;
use App\Http\Controllers\JurnalPdfController;
use App\Http\Controllers\KehadiranAsatidzahPdfController;
use App\Http\Controllers\Mobile\AuthController as MobileAuthController;
use App\Http\Controllers\Mobile\DashboardController as MobileDashboardController;
use App\Http\Controllers\Mobile\JournalController as MobileJournalController;
use App\Http\Controllers\Mobile\ScoreController as MobileScoreController;
use App\Http\Controllers\Mobile\TeacherAttendanceController as MobileTeacherAttendanceController;
use App\Http\Controllers\PpdbController;
use App\Http\Controllers\LegerAkademikController;
use App\Http\Controllers\QuranAchievementPdfController;
use App\Http\Controllers\QuranReportPdfController;
use App\Http\Controllers\RapotQuranController;
use App\Http\Controllers\ReportCardPdfController;
use App\Http\Controllers\ScoreSheetPdfController;
use App\Models\Campus;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Route;

Route::get('/attachments/attendances/{attendance}', [AttendanceController::class, 'attachment'])
    ->middleware('signed')->name('attendance.attachment');

Route::get('/', function () {
    // Statistik ringkas untuk section "proof" pada landing page.
    $stats = [
        'campuses' => Campus::count(),
        'students' => Student::count(),
        'tutors' => User::where('role', 'tutor')->count(),
        'subjects' => Subject::count(),
    ];

    return view('welcome', [
        'stats' => $stats,
        'psb' => config('ppdb'),
    ]);
});

// Panduan penggunaan aplikasi (PDF). Publik — dokumen manual untuk semua peran.
Route::get('/panduan', function () {
    return Pdf::loadView('panduan')
        ->setPaper('a4', 'portrait')
        ->stream('panduan-penggunaan-homeschooling.pdf');
})->name('panduan');

/*
|--------------------------------------------------------------------------
| Penerimaan Santri Baru (PPDB) — publik, dikunci kode akses
|--------------------------------------------------------------------------
| Kode akses dibuat admin dan dikirim ke calon santri lewat WhatsApp
| setelah pembayaran pendaftaran diterima. Formulir baru terbuka setelah
| kode diverifikasi (lihat App\Http\Middleware\EnsurePpdbAccess).
*/
Route::prefix('pendaftaran')->name('ppdb.')->group(function () {
    Route::get('/', [PpdbController::class, 'gate'])->name('gate');
    Route::post('/', [PpdbController::class, 'verify'])->name('verify')->middleware('throttle:10,1');
    Route::get('/sukses', [PpdbController::class, 'success'])->name('success');

    Route::middleware('ppdb.access')->group(function () {
        Route::get('/formulir', [PpdbController::class, 'form'])->name('form');
        Route::post('/formulir', [PpdbController::class, 'store'])->name('store');
    });
});

/*
|--------------------------------------------------------------------------
| Aplikasi mobile guru (/m) — dipasang sebagai PWA
|--------------------------------------------------------------------------
| Pengisian nilai berorientasi per pertemuan, dirancang untuk layar ponsel.
*/
Route::prefix('m')->name('m.')->group(function () {
    Route::get('/login', [MobileAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [MobileAuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware(['auth', 'mobile'])->group(function () {
        Route::post('/logout', [MobileAuthController::class, 'logout'])->name('logout');

        Route::get('/', [MobileDashboardController::class, 'index'])->name('dashboard');
        Route::get('/santri', [MobileDashboardController::class, 'students'])->name('santri');
        Route::get('/profil', [MobileDashboardController::class, 'profile'])->name('profil');

        // Jurnal kehadiran guru sendiri — satu layar per hari.
        Route::get('/kehadiran', [MobileTeacherAttendanceController::class, 'index'])->name('kehadiran');
        Route::post('/kehadiran', [MobileTeacherAttendanceController::class, 'simpan'])->name('kehadiran.simpan');

        Route::prefix('lembar/{sheet}')->group(function () {
            Route::get('/jurnal', [MobileJournalController::class, 'index'])->name('jurnal');
            Route::post('/jurnal', [MobileJournalController::class, 'simpan'])->name('jurnal.simpan');

            Route::get('/sikap', [MobileScoreController::class, 'sikap'])->name('sikap');
            Route::post('/sikap', [MobileScoreController::class, 'simpanSikap'])->name('sikap.simpan');
            Route::post('/sikap/isi-semua', [MobileScoreController::class, 'isiSemuaSikap'])->name('sikap.isi-semua');

            Route::get('/akademik/{jenis}', [MobileScoreController::class, 'akademik'])->name('akademik');
            Route::post('/akademik/{jenis}', [MobileScoreController::class, 'simpanAkademik'])->name('akademik.simpan');

            Route::get('/ujian/{jenis}', [MobileScoreController::class, 'ujian'])->name('ujian');
            Route::post('/ujian/{jenis}', [MobileScoreController::class, 'simpanUjian'])->name('ujian.simpan');

            Route::get('/nak', [MobileScoreController::class, 'nak'])->name('nak');
            Route::post('/nak', [MobileScoreController::class, 'simpanNak'])->name('nak.simpan');

            Route::get('/rekap', [MobileScoreController::class, 'rekap'])->name('rekap');
        });
    });
});

// Cetak rapot (PDF) & halaman pengisian nilai Rapot Quran non-Filament. Dilindungi auth + otorisasi per peran di controller.
Route::middleware('auth')->group(function () {
    Route::get('/rapot-akademik/leger', [LegerAkademikController::class, 'index'])
        ->name('rapot-akademik.leger');
    Route::get('/rapot-akademik/leger/cetak', [LegerAkademikController::class, 'cetak'])
        ->name('rapot-akademik.leger.cetak');

    Route::get('/rapot-quran', [RapotQuranController::class, 'index'])
        ->name('rapot-quran.index');
    Route::post('/rapot-quran', [RapotQuranController::class, 'store'])
        ->name('rapot-quran.store');
    Route::post('/rapot-quran/juziyah', [RapotQuranController::class, 'storeJuziyah'])
        ->name('rapot-quran.juziyah.store');
    Route::post('/rapot-quran/penugasan', [RapotQuranController::class, 'syncAssignment'])
        ->name('rapot-quran.assignments.sync');
    Route::delete('/rapot-quran/penugasan/{teacher}', [RapotQuranController::class, 'removeTeacher'])
        ->name('rapot-quran.assignments.remove');
    Route::post('/rapot-quran/koordinator', [RapotQuranController::class, 'storeCoordinator'])
        ->name('rapot-quran.koordinator.store');
    Route::get('/rapot-quran/cetak-semua', [RapotQuranController::class, 'cetakSemua'])
        ->name('rapot-quran.cetak-semua');
    Route::get('/rapot-quran/cetak/{student}', [RapotQuranController::class, 'cetak'])
        ->name('rapot-quran.cetak');
    Route::get('/rapot-quran/lampiran/{student}', [RapotQuranController::class, 'lampiran'])
        ->name('rapot-quran.lampiran');

    Route::get('/raport/akademik/{reportCard}', [ReportCardPdfController::class, 'akademik'])
        ->name('raport.akademik');
    Route::get('/raport/deskripsi/{reportCard}', [ReportCardPdfController::class, 'deskripsi'])
        ->name('raport.deskripsi');
    Route::get('/raport/mid/{reportCard}', [ReportCardPdfController::class, 'mid'])
        ->name('raport.mid');
    Route::get('/raport/pilih-tanggal', [ReportCardPdfController::class, 'pilihTanggal'])
        ->name('raport.pilih-tanggal');
    Route::get('/raport/cetak-semua', [ReportCardPdfController::class, 'cetakSemua'])
        ->name('raport.cetak-semua');
    Route::get('/raport/tahsin/{tahsinReport}', [QuranReportPdfController::class, 'tahsin'])
        ->name('raport.tahsin');
    Route::get('/raport/tahfidz/{tahfidzReport}', [QuranReportPdfController::class, 'tahfidz'])
        ->name('raport.tahfidz');
    Route::get('/raport/juziyah/{tahfidzReport}', [QuranReportPdfController::class, 'juziyah'])
        ->name('raport.juziyah');

    // Cetak lembar Olah Nilai Mapel — empat cetakan sepadan sheet Excel:
    // Sikap, Akademik, Rekap, dan Raport.
    Route::get('/olah-nilai/{scoreSheet}/sikap', [ScoreSheetPdfController::class, 'sikap'])
        ->name('olah-nilai.sikap');
    Route::get('/olah-nilai/{scoreSheet}/akademik', [ScoreSheetPdfController::class, 'akademik'])
        ->name('olah-nilai.akademik');
    Route::get('/olah-nilai/{scoreSheet}/rekap', [ScoreSheetPdfController::class, 'rekap'])
        ->name('olah-nilai.rekap');
    Route::get('/olah-nilai/{scoreSheet}/raport', [ScoreSheetPdfController::class, 'raport'])
        ->name('olah-nilai.raport');

    // Cetak Jurnal Pembelajaran Guru Mapel.
    Route::get('/jurnal/{scoreSheet}', [JurnalPdfController::class, 'cetak'])
        ->name('jurnal.cetak');

    // Cetak Daftar Hadir Santri — matriks sebulan, diturunkan dari jurnal.
    Route::get('/daftar-hadir/{rombel}', [DaftarHadirPdfController::class, 'cetak'])
        ->name('daftar-hadir.cetak');

    // Cetak Jurnal Kehadiran Asatidzah — satu siklus 26 s.d. 25.
    Route::get('/kehadiran-asatidzah/{period}', [KehadiranAsatidzahPdfController::class, 'cetak'])
        ->name('kehadiran-asatidzah.cetak');

    // Cetak Rekap Kehadiran Asatidzah — seluruh guru dalam satu siklus.
    Route::get('/kehadiran-asatidzah-rekap', [KehadiranAsatidzahPdfController::class, 'rekap'])
        ->name('kehadiran-asatidzah.rekap');

    // Rekap yang sama sebagai berkas Excel, untuk diolah lagi di luar aplikasi.
    Route::get('/kehadiran-asatidzah-rekap.xlsx', [KehadiranAsatidzahPdfController::class, 'rekapExcel'])
        ->name('kehadiran-asatidzah.rekap-excel');

    // Cetak Rekapitulasi Capaian Kelas Qur'an — satu lembar per halaqah per bulan.
    Route::get('/quran/capaian/{target}', [QuranAchievementPdfController::class, 'cetak'])
        ->name('quran.capaian');

    // Cetak lembar BBO. Lembarnya per santri, jadi cetak sekelas menghasilkan
    // satu berkas berisi banyak lembar.
    Route::get('/bbo/santri/{report}', [BboPdfController::class, 'santri'])
        ->name('bbo.santri');
    Route::get('/bbo/rombel/{activity}', [BboPdfController::class, 'rombel'])
        ->name('bbo.rombel');
});
