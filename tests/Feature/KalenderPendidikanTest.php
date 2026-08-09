<?php

namespace Tests\Feature;

use App\Filament\Resources\AcademicCalendarEventResource;
use App\Filament\Resources\StudentResource;
use App\Filament\Widgets\BillStatusChart;
use App\Filament\Widgets\PengingatKajian;
use App\Filament\Widgets\PengingatKalender;
use App\Filament\Widgets\PengumumanTerbaru;
use App\Filament\Widgets\StudentsPerCampusChart;
use App\Models\AcademicCalendarEvent;
use App\Models\Role;
use App\Models\User;
use App\Services\AcademicCalendarImporter;
use App\Services\AccessControl;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

/**
 * Kalender Pendidikan — impor dari template pengelola dan reminder pada
 * dashboard, serta peran Kepala Kuttab yang tampilannya hanya dashboard.
 */
class KalenderPendidikanTest extends TestCase
{
    use RefreshDatabase;

    private const TAHUN = '2026/2027';

    /**
     * Berkas tiruan dengan struktur yang sama persis dengan
     * "Template_Import_Kalender_Pendidikan…xlsx": sheet Kegiatan berisi data,
     * sheet Petunjuk hanya penjelasan.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function makeWorkbook(array $rows, bool $withPetunjuk = true): string
    {
        $path = tempnam(sys_get_temp_dir(), 'kalender').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Kegiatan');

        $writer->addRow(Row::fromValues([
            'NO', 'KODE KEGIATAN', 'TANGGAL MULAI', 'TANGGAL SELESAI', 'NAMA KEGIATAN',
            'KATEGORI', 'KETERANGAN', 'PENANGGUNG JAWAB', 'LOKASI', 'JAM MULAI', 'JAM SELESAI',
            'REMINDER_7_HARI', 'REMINDER_3_HARI', 'REMINDER_1_HARI', 'GRUP_WA', 'STATUS',
        ]));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        if ($withPetunjuk) {
            $writer->addNewSheetAndMakeItCurrent();
            $writer->getCurrentSheet()->setName('Petunjuk');
            $writer->addRow(Row::fromValues(['TEMPLATE IMPORT KALENDER PENDIDIKAN', '']));
            $writer->addRow(Row::fromValues(['Tahun Pendidikan', self::TAHUN]));
            $writer->addRow(Row::fromValues(['Reminder', 'YA = sistem menjadwalkan reminder pada H-7/H-3/H-1.']));
        }

        $writer->close();

        return $path;
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @return array{dibuat: int, diperbarui: int, dilewati: int, catatan: array<int, string>}
     */
    private function impor(array $rows, bool $withPetunjuk = true): array
    {
        return app(AcademicCalendarImporter::class)
            ->import($this->makeWorkbook($rows, $withPetunjuk), self::TAHUN);
    }

    private function barisMpk(): array
    {
        return [1, 'AKD-001', '2026-07-13', '2026-07-15', 'MPK (Masa Pengenalan Kuttab)', 'Orientasi', '', '', '', '', '', 'YA', 'YA', 'YA', '', 'AKTIF'];
    }

    // ------------------------------------------------------------- IMPOR

    public function test_mengimpor_kegiatan_beserta_seluruh_kolomnya(): void
    {
        $hasil = $this->impor([
            [1, 'AKD-010', '2026-08-24', '2026-08-28', 'Pekan Kunjungan Belajar', 'Kegiatan', 'Catatan uji', 'Ust. Fulan', 'Aula', '08:00', '11:00', 'YA', 'YA', 'YA', 'Grup Wali 3A', 'AKTIF'],
        ]);

        $this->assertSame(1, $hasil['dibuat']);
        $this->assertSame(0, $hasil['dilewati']);

        $event = AcademicCalendarEvent::firstOrFail();

        $this->assertSame('Pekan Kunjungan Belajar', $event->name);
        $this->assertSame('Kegiatan', $event->category);
        $this->assertSame('Catatan uji', $event->description);
        $this->assertSame('Ust. Fulan', $event->person_in_charge);
        $this->assertSame('Aula', $event->location);
        $this->assertSame('Grup Wali 3A', $event->wa_group);
        $this->assertSame(self::TAHUN, $event->academic_year);
        $this->assertSame('2026-08-24', $event->start_date->toDateString());
        $this->assertSame('2026-08-28', $event->end_date->toDateString());
        $this->assertSame('aktif', $event->status);
    }

    public function test_sheet_petunjuk_tidak_ikut_terbaca(): void
    {
        $hasil = $this->impor([$this->barisMpk()]);

        // Hanya satu kegiatan; baris sheet Petunjuk tidak boleh ikut masuk.
        $this->assertSame(1, $hasil['dibuat']);
        $this->assertSame(1, AcademicCalendarEvent::count());
    }

    public function test_kolom_reminder_ya_tidak_terbaca_sebagai_boolean(): void
    {
        // Baris "Awal Bulan Safar" pada template: TIDAK | TIDAK | YA.
        $this->impor([
            [1, 'AKD-004', '2026-07-16', '2026-07-16', 'Awal Bulan Safar', 'Keagamaan', '', '', '', '', '', 'TIDAK', 'TIDAK', 'YA', '', 'AKTIF'],
        ]);

        $event = AcademicCalendarEvent::firstOrFail();

        $this->assertFalse($event->remind_7);
        $this->assertFalse($event->remind_3);
        $this->assertTrue($event->remind_1);
    }

    public function test_impor_ulang_memperbarui_bukan_menggandakan(): void
    {
        $this->impor([$this->barisMpk()]);

        $diubah = $this->barisMpk();
        $diubah[4] = 'MPK (nama diperbarui)';

        $hasil = $this->impor([$diubah]);

        $this->assertSame(0, $hasil['dibuat']);
        $this->assertSame(1, $hasil['diperbarui']);
        $this->assertSame(1, AcademicCalendarEvent::count());
        $this->assertSame('MPK (nama diperbarui)', AcademicCalendarEvent::firstOrFail()->name);
    }

    public function test_baris_tanpa_nama_atau_tanggal_dilewati_dengan_catatan(): void
    {
        $hasil = $this->impor([
            [1, 'AKD-001', '2026-07-13', '2026-07-15', '', 'Orientasi', '', '', '', '', '', 'YA', 'YA', 'YA', '', 'AKTIF'],
            [2, 'AKD-002', '', '', 'Tanpa tanggal', 'Akademik', '', '', '', '', '', 'YA', 'YA', 'YA', '', 'AKTIF'],
        ]);

        $this->assertSame(0, $hasil['dibuat']);
        $this->assertSame(2, $hasil['dilewati']);
        $this->assertCount(2, $hasil['catatan']);
    }

    public function test_tanggal_selesai_kosong_dianggap_kegiatan_sehari(): void
    {
        $this->impor([
            [1, 'AKD-003', '2026-07-16', '', 'Awal KBM 2026/2027', 'Akademik', '', '', '', '', '', 'YA', 'YA', 'YA', '', 'AKTIF'],
        ]);

        $event = AcademicCalendarEvent::firstOrFail();

        $this->assertSame('2026-07-16', $event->end_date->toDateString());
    }

    public function test_status_nonaktif_terbaca(): void
    {
        $this->impor([
            [1, 'AKD-099', '2026-07-16', '2026-07-16', 'Kegiatan dibatalkan', 'Kegiatan', '', '', '', '', '', 'YA', 'YA', 'YA', '', 'NONAKTIF'],
        ]);

        $this->assertSame('nonaktif', AcademicCalendarEvent::firstOrFail()->status);
    }

    // ---------------------------------------------------------- REMINDER

    private function event(array $overrides = []): AcademicCalendarEvent
    {
        return AcademicCalendarEvent::create(array_merge([
            'academic_year' => self::TAHUN,
            'name' => 'MID Semester Ganjil',
            'category' => 'Ujian',
            'start_date' => '2026-09-14',
            'end_date' => '2026-09-18',
            'remind_7' => true,
            'remind_3' => true,
            'remind_1' => true,
            'status' => 'aktif',
        ], $overrides));
    }

    /** @dataProvider titikReminder */
    public function test_titik_reminder_mengikuti_kolom_template(string $hariIni, ?int $harapan): void
    {
        Carbon::setTestNow(Carbon::parse($hariIni));

        $this->assertSame($harapan, $this->event()->reminderDueToday());

        Carbon::setTestNow();
    }

    public static function titikReminder(): array
    {
        // Kegiatan mulai 14 September 2026.
        return [
            'H-7' => ['2026-09-07', 7],
            'H-5 bukan titik' => ['2026-09-09', null],
            'H-3' => ['2026-09-11', 3],
            'H-2 bukan titik' => ['2026-09-12', null],
            'H-1' => ['2026-09-13', 1],
            'hari-H bukan titik' => ['2026-09-14', null],
        ];
    }

    public function test_titik_reminder_yang_dimatikan_tidak_berbunyi(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-07'));

        $this->assertNull($this->event(['remind_7' => false])->reminderDueToday());

        Carbon::setTestNow();
    }

    public function test_kegiatan_yang_sedang_berlangsung_masih_terhitung_mendatang(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16'));

        $this->event();

        $this->assertSame(1, AcademicCalendarEvent::query()->mendatang()->count());
        $this->assertTrue(AcademicCalendarEvent::firstOrFail()->isBerlangsung());
        $this->assertSame('Sedang berlangsung', AcademicCalendarEvent::firstOrFail()->countdown_label);

        Carbon::setTestNow();
    }

    public function test_kegiatan_yang_sudah_lewat_tidak_ikut_mendatang(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-20'));

        $this->event();

        $this->assertSame(0, AcademicCalendarEvent::query()->mendatang()->count());

        Carbon::setTestNow();
    }

    public function test_label_rentang_tanggal(): void
    {
        $this->assertSame('14 – 18 September 2026', $this->event()->date_label);

        $sehari = $this->event(['code' => 'X1', 'start_date' => '2026-08-17', 'end_date' => '2026-08-17']);
        $this->assertSame('17 Agustus 2026', $sehari->date_label);

        $lintasBulan = $this->event(['code' => 'X2', 'start_date' => '2026-12-30', 'end_date' => '2027-01-04']);
        $this->assertSame('30 Desember – 4 Januari 2027', $lintasBulan->date_label);
    }

    public function test_kajian_dipisahkan_dari_kalender_akademik(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-01'));

        $this->event(['code' => 'A1']);
        $this->event(['code' => 'K1', 'name' => 'Kajian Pekanan', 'category' => AcademicCalendarEvent::KATEGORI_KAJIAN]);

        $this->assertSame(1, AcademicCalendarEvent::query()->mendatang()->bukanKajian()->count());
        $this->assertSame(1, AcademicCalendarEvent::query()->mendatang()->kajian()->count());

        Carbon::setTestNow();
    }

    // ---------------------------------------------------- KEPALA KUTTAB

    public function test_peran_kepala_kuttab_terpasang(): void
    {
        $peran = Role::where('key', 'kepala_kuttab')->firstOrFail();

        $this->assertSame('admin', $peran->panel);
        $this->assertTrue($peran->is_system);
        // Tanpa izin menu apa pun — itulah yang membuat tampilannya hanya dashboard.
        $this->assertSame(0, $peran->permissions()->count());
    }

    public function test_kepala_kuttab_hanya_melihat_dashboard(): void
    {
        $kepala = User::factory()->create(['role' => 'kepala_kuttab']);

        // Dashboard terbuka…
        $this->actingAs($kepala)->get('/admin')->assertSuccessful();

        // …tetapi menu lain benar-benar tertutup, bukan sekadar disembunyikan.
        $this->actingAs($kepala)->get('/admin/students')->assertForbidden();
        $this->actingAs($kepala)->get('/admin/bills')->assertForbidden();
        $this->actingAs($kepala)->get('/admin/academic-calendar-events')->assertForbidden();
    }

    /**
     * Widget tabel Filament dimuat lazy, jadi isinya belum ada pada HTML awal
     * dashboard — diuji langsung ke komponennya supaya closure kolomnya
     * benar-benar dijalankan.
     */
    public function test_widget_reminder_kalender_menampilkan_kegiatan_mendatang(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-07'));

        $this->event();
        $this->event(['code' => 'K1', 'name' => 'Kajian Pekanan Ahad', 'category' => AcademicCalendarEvent::KATEGORI_KAJIAN]);
        $this->event(['code' => 'L1', 'name' => 'Kegiatan Lampau', 'start_date' => '2026-08-01', 'end_date' => '2026-08-02']);

        Livewire::actingAs(User::factory()->create(['role' => 'kepala_kuttab']))
            ->test(PengingatKalender::class)
            ->assertSuccessful()
            ->assertSee('MID Semester Ganjil')
            // Hari ini tepat H-7 dari 14 September.
            ->assertSee('Jatuh H-7 hari ini')
            ->assertSee('7 hari lagi')
            // Kajian punya widgetnya sendiri, dan yang sudah lewat tidak ikut.
            ->assertDontSee('Kajian Pekanan Ahad')
            ->assertDontSee('Kegiatan Lampau');

        Carbon::setTestNow();
    }

    public function test_widget_reminder_kajian_hanya_menampilkan_kajian(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-07'));

        $this->event();
        $this->event(['code' => 'K1', 'name' => 'Kajian Pekanan Ahad', 'category' => AcademicCalendarEvent::KATEGORI_KAJIAN]);

        Livewire::actingAs(User::factory()->create(['role' => 'kepala_kuttab']))
            ->test(PengingatKajian::class)
            ->assertSuccessful()
            ->assertSee('Kajian Pekanan Ahad')
            ->assertDontSee('MID Semester Ganjil');

        Carbon::setTestNow();
    }

    public function test_widget_kajian_disembunyikan_saat_tidak_ada_kajian(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-07'));

        $this->event();

        $this->assertFalse(PengingatKajian::canView());

        $this->event(['code' => 'K1', 'name' => 'Kajian Pekanan', 'category' => AcademicCalendarEvent::KATEGORI_KAJIAN]);

        $this->assertTrue(PengingatKajian::canView());

        Carbon::setTestNow();
    }

    /**
     * Dashboard Kepala Kuttab harus berisi persis poin 1 spesifikasi:
     * statistik, reminder kalender, reminder kajian, dan pengumuman —
     * tanpa grafik operasional yang bukan bagiannya.
     */
    public function test_dashboard_kepala_kuttab_berisi_persis_poin_satu(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create(['role' => 'kepala_kuttab']));
        app(AccessControl::class)->forget();

        $tampil = collect(Filament::getPanel('admin')->getWidgets())
            ->filter(fn (string $w): bool => $w::canView())
            ->map(fn (string $w): string => class_basename($w))
            ->values()
            ->all();

        $this->assertContains('StatsOverview', $tampil);
        $this->assertContains('PengingatKalender', $tampil);
        $this->assertContains('PengingatKajian', $tampil);
        $this->assertContains('PengumumanTerbaru', $tampil);

        $this->assertNotContains('StudentsPerCampusChart', $tampil);
        $this->assertNotContains('BillStatusChart', $tampil);
        $this->assertNotContains('MonthlyPaymentChart', $tampil);

        app(AccessControl::class)->forget();
    }

    public function test_super_admin_tetap_melihat_grafik_operasional(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        app(AccessControl::class)->forget();

        $this->assertTrue(BillStatusChart::canView());
        $this->assertTrue(StudentsPerCampusChart::canView());

        app(AccessControl::class)->forget();
    }

    /**
     * Bagi Kepala Kuttab, kotak kosong lebih jujur daripada widget yang
     * menghilang — poin 1 menyebut kedua bagian ini.
     */
    public function test_widget_kajian_dan_pengumuman_tetap_tampil_untuk_kepala_kuttab_meski_kosong(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kepala_kuttab']));
        app(AccessControl::class)->forget();

        $this->assertSame(0, AcademicCalendarEvent::query()->kajian()->count());

        $this->assertTrue(PengingatKajian::canView());
        $this->assertTrue(PengumumanTerbaru::canView());

        app(AccessControl::class)->forget();
    }

    public function test_widget_info_filament_tidak_dipasang(): void
    {
        $terpasang = collect(Filament::getPanel('admin')->getWidgets())
            ->map(fn (string $w): string => class_basename($w))
            ->all();

        $this->assertNotContains('FilamentInfoWidget', $terpasang);
    }

    public function test_menu_kepala_kuttab_tidak_muncul_di_navigasi(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'kepala_kuttab']));

        $this->assertFalse(StudentResource::canAccess());
        $this->assertFalse(AcademicCalendarEventResource::canAccess());

        app(AccessControl::class)->forget();
    }

    public function test_kepala_kuttab_bisa_diberi_menu_lewat_hak_akses(): void
    {
        $peran = Role::where('key', 'kepala_kuttab')->firstOrFail();
        $peran->syncPermissions(['academic-calendar-events']);

        app(AccessControl::class)->forget();

        $kepala = User::factory()->create(['role' => 'kepala_kuttab']);

        $this->actingAs($kepala)->get('/admin/academic-calendar-events')->assertSuccessful();
        $this->actingAs($kepala)->get('/admin/students')->assertForbidden();

        app(AccessControl::class)->forget();
    }
}
