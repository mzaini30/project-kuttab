<?php

namespace Tests\Feature;

use App\Filament\Resources\BboActivityResource\Pages\ListBboActivities;
use App\Filament\Resources\CaseBookResource\Pages\ListCaseBooks;
use App\Filament\Resources\MonthlyTargetResource\Pages\ListMonthlyTargets;
use App\Models\AdabCase;
use App\Models\BboActivity;
use App\Models\BboReport;
use App\Models\Campus;
use App\Models\CaseBook;
use App\Models\MonthlyTarget;
use App\Models\QuranClass;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Tambahan modul Akademik: Rombel Kelas Qur'an, Target Bulanan,
 * Buku Kasus, dan BBO.
 */
class AkademikTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2026/2027';

    private Campus $campus;

    private Rombel $rombel;

    private User $admin;

    /** @var array<int, Student> */
    private array $santri = [];

    private ?QuranClass $kelas = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->admin = User::factory()->create(['role' => 'super_admin']);

        $this->rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'code' => '1A',
        ]);

        foreach (['Abdullah', 'Bilal'] as $nama) {
            $student = Student::create([
                'campus_id' => $this->campus->id,
                'name' => $nama,
                'gender' => 'L',
                'grade_level' => 1,
                'status' => 'active',
            ]);
            $this->rombel->students()->attach($student->id);
            $this->santri[] = $student;
        }
    }

    private function quranClass(array $overrides = []): QuranClass
    {
        return QuranClass::create(array_merge([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'stage' => 'tahfidz',
            'level' => 'Juz 30',
            'name' => 'Halaqah Abu Bakar',
        ], $overrides));
    }

    /**
     * Halaqah bawaan yang dipakai ulang — namanya unik per kampus & tahun
     * ajaran, jadi tidak boleh dibuat dua kali dalam satu test.
     */
    private function defaultQuranClass(): QuranClass
    {
        return $this->kelas ??= $this->quranClass();
    }

    // -------------------------------------------------- ROMBEL KELAS QUR'AN

    /**
     * Alasan utama kelas Qur'an tidak menumpang tabel rombels: rombel akademik
     * dipakai rapot, leger, dan peringkat lewat currentRombel().
     */
    public function test_kelas_quran_tidak_mengubah_rombel_akademik_santri(): void
    {
        $santri = $this->santri[0];
        $this->quranClass()->students()->attach($santri->id);

        $this->assertSame($this->rombel->id, $santri->currentRombel()?->id);
        $this->assertSame(1, $santri->rombels()->count());
        $this->assertSame(1, $santri->quranClasses()->count());
    }

    public function test_nama_lengkap_halaqah_menyertakan_jenjang_dan_tingkat(): void
    {
        $this->assertSame(
            'Halaqah Abu Bakar — Tahfidz Juz 30',
            $this->quranClass()->full_name
        );

        $this->assertSame(
            'Halaqah Umar',
            $this->quranClass(['name' => 'Halaqah Umar', 'stage' => '', 'level' => null])->full_name
        );
    }

    public function test_nama_halaqah_unik_per_kampus_dan_tahun_ajaran(): void
    {
        $this->quranClass();

        $this->expectException(QueryException::class);

        $this->quranClass();
    }

    public function test_menghapus_halaqah_tidak_menghapus_santrinya(): void
    {
        $kelas = $this->defaultQuranClass();
        $kelas->students()->attach($this->santri[0]->id);

        $kelas->delete();

        $this->assertSame(2, Student::count());
    }

    // ------------------------------------------------------- TARGET BULANAN

    private function target(array $overrides = []): MonthlyTarget
    {
        return MonthlyTarget::create(array_merge([
            'quran_class_id' => $this->defaultQuranClass()->id,
            'year' => 2026,
            'month' => 8,
            'target' => 'An-Naba ayat 1-20',
        ], $overrides));
    }

    public function test_menyiapkan_capaian_mengambil_seluruh_santri_halaqah(): void
    {
        $kelas = $this->defaultQuranClass();
        $kelas->students()->attach([$this->santri[0]->id, $this->santri[1]->id]);

        $target = $this->target(['quran_class_id' => $kelas->id]);

        $this->assertSame(2, $target->prepareAchievements());
        $this->assertSame(2, $target->achievements()->count());
    }

    public function test_menyiapkan_capaian_aman_diulang(): void
    {
        $kelas = $this->defaultQuranClass();
        $kelas->students()->attach($this->santri[0]->id);

        $target = $this->target(['quran_class_id' => $kelas->id]);
        $target->prepareAchievements();

        // Santri menyusul masuk halaqah setelah target dibuat.
        $kelas->students()->attach($this->santri[1]->id);

        $this->assertSame(1, $target->prepareAchievements());
        $this->assertSame(2, $target->achievements()->count());
    }

    public function test_label_periode_target(): void
    {
        $this->assertSame('Agustus 2026', $this->target()->period_label);
    }

    public function test_satu_target_per_halaqah_per_bulan(): void
    {
        $kelas = $this->defaultQuranClass();
        $this->target(['quran_class_id' => $kelas->id]);

        $this->expectException(QueryException::class);

        $this->target(['quran_class_id' => $kelas->id]);
    }

    public function test_tombol_siapkan_santri_menambahkan_baris_capaian(): void
    {
        $kelas = $this->defaultQuranClass();
        $kelas->students()->attach([$this->santri[0]->id, $this->santri[1]->id]);

        $target = $this->target(['quran_class_id' => $kelas->id]);

        Livewire::actingAs($this->admin)
            ->test(ListMonthlyTargets::class)
            ->callTableAction('prepare', $target)
            ->assertHasNoTableActionErrors();

        $this->assertSame(2, $target->achievements()->count());
    }

    // ----------------------------------------------------------- BUKU KASUS

    private function kasus(array $overrides = []): CaseBook
    {
        return CaseBook::create(array_merge([
            'student_id' => $this->santri[0]->id,
            'occurred_on' => '2026-08-03',
            'category' => 'adab',
            'title' => 'Berebut mainan',
            'chronology' => 'Terjadi saat istirahat di halaman.',
            'status' => 'baru',
        ], $overrides));
    }

    public function test_kasus_bisa_dinaikkan_ke_klinik_adab(): void
    {
        $kasus = $this->kasus();

        Livewire::actingAs($this->admin)
            ->test(ListCaseBooks::class)
            ->callTableAction('escalate', $kasus, [
                'category' => 'adab_bergaul',
                'plan' => 'Pendampingan sepekan',
            ])
            ->assertHasNoTableActionErrors();

        $kasus->refresh();

        $this->assertTrue($kasus->isEscalated());
        $this->assertSame('ditangani', $kasus->status);

        $berkas = AdabCase::firstOrFail();
        $this->assertSame($this->santri[0]->id, $berkas->student_id);
        $this->assertSame('adab_bergaul', $berkas->category);
        // Kronologi ikut terbawa supaya tidak diketik ulang.
        $this->assertStringContainsString('Berebut mainan', $berkas->finding);
        $this->assertStringContainsString('halaman', $berkas->finding);
    }

    public function test_kasus_yang_sudah_dinaikkan_tidak_bisa_dinaikkan_lagi(): void
    {
        $kasus = $this->kasus();

        Livewire::actingAs($this->admin)
            ->test(ListCaseBooks::class)
            ->callTableAction('escalate', $kasus, ['category' => 'adab_bergaul'])
            ->assertHasNoTableActionErrors();

        Livewire::actingAs($this->admin)
            ->test(ListCaseBooks::class)
            ->assertTableActionHidden('escalate', $kasus->fresh());

        $this->assertSame(1, AdabCase::count());
    }

    public function test_menghapus_berkas_adab_menyisakan_catatan_kasusnya(): void
    {
        $kasus = $this->kasus();

        Livewire::actingAs($this->admin)
            ->test(ListCaseBooks::class)
            ->callTableAction('escalate', $kasus, ['category' => 'adab_bergaul']);

        AdabCase::firstOrFail()->delete();

        $kasus->refresh();

        $this->assertSame(1, CaseBook::count());
        $this->assertNull($kasus->adab_case_id);
    }

    public function test_scope_belum_selesai(): void
    {
        $baru = $this->kasus();
        $ditangani = $this->kasus(['status' => 'ditangani']);
        $this->kasus(['status' => 'selesai']);

        $this->assertEqualsCanonicalizing(
            [$baru->id, $ditangani->id],
            CaseBook::query()->belumSelesai()->pluck('id')->all()
        );
    }

    // ------------------------------------------------------------------ BBO

    private function bbo(array $overrides = []): BboActivity
    {
        return BboActivity::create(array_merge([
            'rombel_id' => $this->rombel->id,
            'title' => 'Praktik adab makan',
            'instruction' => 'Dampingi ananda makan sesuai sunnah.',
            'assigned_on' => '2026-08-12',
        ], $overrides));
    }

    public function test_menyiapkan_laporan_mengambil_seluruh_santri_rombel(): void
    {
        $kegiatan = $this->bbo();

        $this->assertSame(2, $kegiatan->prepareReports());
        $this->assertSame(2, $kegiatan->reports()->count());
        $this->assertSame(0, $kegiatan->submittedCount());
    }

    public function test_menyiapkan_laporan_aman_diulang(): void
    {
        $kegiatan = $this->bbo();
        $kegiatan->prepareReports();

        $this->assertSame(0, $kegiatan->prepareReports());
        $this->assertSame(2, $kegiatan->reports()->count());
    }

    public function test_hitungan_laporan_masuk(): void
    {
        $kegiatan = $this->bbo();
        $kegiatan->prepareReports();

        $kegiatan->reports()->first()->update([
            'status' => 'sudah',
            'done_on' => '2026-08-13',
            'parent_note' => 'Alhamdulillah lancar',
        ]);

        $this->assertSame(1, $kegiatan->submittedCount());
    }

    public function test_tombol_siapkan_laporan_dari_daftar(): void
    {
        $kegiatan = $this->bbo();

        Livewire::actingAs($this->admin)
            ->test(ListBboActivities::class)
            ->callTableAction('prepare', $kegiatan)
            ->assertHasNoTableActionErrors();

        $this->assertSame(2, $kegiatan->reports()->count());
    }

    public function test_menghapus_kegiatan_ikut_menghapus_laporannya(): void
    {
        $kegiatan = $this->bbo();
        $kegiatan->prepareReports();

        $kegiatan->delete();

        $this->assertSame(0, BboReport::count());
    }
}
