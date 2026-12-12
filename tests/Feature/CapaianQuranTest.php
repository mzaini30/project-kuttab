<?php

namespace Tests\Feature;

use App\Filament\Resources\MonthlyTargetResource;
use App\Models\Campus;
use App\Models\MonthlyTarget;
use App\Models\MonthlyTargetStudent;
use App\Models\QuranClass;
use App\Models\Role;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rekapitulasi Capaian Kelas Qur'an — sepadan berkas
 * "…_Laporan Capaian Kelas Quran.xlsx".
 *
 * Dua hal yang membedakannya dari rancangan semula: targetnya melekat pada
 * tiap santri, dan ada dua jalur (Tahsin & Tahfidz) yang berjalan bersamaan.
 */
class CapaianQuranTest extends TestCase
{
    use RefreshDatabase;

    private const TAHUN = '2025/2026';

    private Campus $campus;

    private User $pengampu;

    private QuranClass $halaqah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->pengampu = User::factory()->create(['role' => 'tutor', 'name' => 'Ibrahim']);

        $this->halaqah = QuranClass::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::TAHUN,
            'name' => 'Halaqah Ibrahim',
            'teacher_id' => $this->pengampu->id,
        ]);
    }

    /**
     * Santri beserta rombel akademiknya — kolom "KUTTAB" pada berkas rekap.
     */
    private function santri(string $nama, string $level, string $paralel): Student
    {
        $student = Student::create([
            'campus_id' => $this->campus->id,
            'name' => $nama,
            'gender' => 'L',
            'grade_level' => 2,
            'status' => 'active',
        ]);

        $rombel = Rombel::firstOrCreate(
            ['campus_id' => $this->campus->id, 'academic_year' => self::TAHUN, 'code' => $level.$paralel],
            ['level' => $level, 'paralel' => $paralel]
        );

        $rombel->students()->attach($student->id);
        $this->halaqah->students()->attach($student->id);

        return $student;
    }

    private function target(array $overrides = []): MonthlyTarget
    {
        return MonthlyTarget::create(array_merge([
            'quran_class_id' => $this->halaqah->id,
            'year' => 2026,
            'month' => 1,
            'semester' => 1,
        ], $overrides));
    }

    // ------------------------------------------------- SATU HALAQAH, BANYAK KELAS

    /**
     * Inti temuan berkas rekap: santri dari kelas akademik berbeda duduk di
     * halaqah yang sama. Inilah sebabnya kelas Qur'an tidak boleh menumpang
     * tabel rombel.
     */
    public function test_satu_halaqah_menampung_santri_lintas_kelas_akademik(): void
    {
        $amira = $this->santri('Amira Najla Ramadhani', 'Tsaani', 'Ba');
        $aidil = $this->santri('Muhammad Aidil Athhar', 'Tsaalits', 'Alif');

        $target = $this->target();
        $target->prepareAchievements();

        $baris = $target->achievements()->with('student')->get()
            ->keyBy(fn (MonthlyTargetStudent $r): int => $r->student_id);

        // Kuttab label = nama rombel (level + paralel, hook Rombel::saving).
        $this->assertSame('Tsaani Ba', $baris[$amira->id]->kuttabLabel());
        $this->assertSame('Tsaalits Alif', $baris[$aidil->id]->kuttabLabel());

        // Rombel akademik masing-masing tidak terganggu.
        $this->assertSame('Tsaani Ba', trim($amira->currentRombel()->level.' '.$amira->currentRombel()->paralel));
    }

    // ------------------------------------------------------- DUA JALUR

    public function test_target_dan_capaian_dicatat_terpisah_per_jalur(): void
    {
        $santri = $this->santri('Amira Najla Ramadhani', 'Tsaani', 'Ba');
        $target = $this->target();

        $baris = MonthlyTargetStudent::create([
            'monthly_target_id' => $target->id,
            'student_id' => $santri->id,
            'tahsin_target' => 'Ummi 6',
            'tahsin_achievement' => 'Ummi 3 Hal 36',
            'tahsin_status' => 'belum',
            'tahfidz_target' => 'Asy Syams',
            'tahfidz_achievement' => 'Al Fajr',
            'tahfidz_status' => 'terlampaui',
        ]);

        $this->assertSame('Ummi 6', $baris->tahsin_target);
        $this->assertSame('Al Fajr', $baris->tahfidz_achievement);
        $this->assertSame('Belum Tercapai', MonthlyTargetStudent::statusLabel($baris->tahsin_status));
        $this->assertSame('Terlampaui', MonthlyTargetStudent::statusLabel($baris->tahfidz_status));
    }

    /**
     * Target melekat pada santri, bukan pada kelasnya — dua santri sehalaqah
     * boleh bertarget berbeda.
     */
    public function test_santri_sehalaqah_boleh_bertarget_berbeda(): void
    {
        $amira = $this->santri('Amira Najla Ramadhani', 'Tsaani', 'Ba');
        $aidil = $this->santri('Muhammad Aidil Athhar', 'Tsaalits', 'Alif');

        $target = $this->target();
        $target->prepareAchievements();

        $target->achievements()->where('student_id', $amira->id)->update(['tahsin_target' => 'Ummi 6']);
        $target->achievements()->where('student_id', $aidil->id)->update(['tahsin_target' => 'Ghorib']);

        $this->assertSame('Ummi 6', $target->achievements()->where('student_id', $amira->id)->value('tahsin_target'));
        $this->assertSame('Ghorib', $target->achievements()->where('student_id', $aidil->id)->value('tahsin_target'));
    }

    public function test_baris_capaian_disiapkan_kosong(): void
    {
        $this->santri('Amira Najla Ramadhani', 'Tsaani', 'Ba');

        $target = $this->target();

        $this->assertSame(1, $target->prepareAchievements());

        $baris = $target->achievements()->firstOrFail();

        $this->assertNull($baris->tahsin_target);
        $this->assertSame('belum', $baris->tahsin_status);
        $this->assertSame('belum', $baris->tahfidz_status);
        $this->assertFalse($baris->terisi());
    }

    public function test_target_kelas_boleh_kosong(): void
    {
        $target = $this->target();

        $this->assertNull($target->target);
    }

    // -------------------------------------------------------- KOP CETAK

    public function test_semester_mengikuti_isian_bukan_dihitung_dari_bulan(): void
    {
        // Januari 2026 pada TP 2025-2026 lazimnya Genap, tetapi berkas asli
        // menuliskannya Ganjil. Isian pengguna yang menang.
        $target = $this->target(['semester' => 1]);

        $this->assertSame('Ganjil', $target->semester_label);
        $this->assertSame('Januari 2026', $target->period_label);
        $this->assertSame('2025-2026', $target->academic_year_label);
    }

    public function test_semester_boleh_dikosongkan(): void
    {
        $this->assertNull($this->target(['semester' => null])->semester_label);
    }

    public function test_halaqah_tidak_wajib_memilih_penekanan(): void
    {
        $this->assertNull($this->halaqah->stage);
        $this->assertSame('Halaqah Ibrahim', $this->halaqah->full_name);
    }

    // ------------------------------------------------------------ CETAK

    private function targetLengkap(): MonthlyTarget
    {
        $amira = $this->santri('Amira Najla Ramadhani', 'Tsaani', 'Ba');
        $aidil = $this->santri('Muhammad Aidil Athhar', 'Tsaalits', 'Alif');

        $target = $this->target();
        $target->prepareAchievements();

        $target->achievements()->where('student_id', $amira->id)->update([
            'tahsin_target' => 'Ummi 6', 'tahsin_achievement' => 'Ummi 3 Hal 36', 'tahsin_status' => 'belum',
            'tahfidz_target' => 'Asy Syams', 'tahfidz_achievement' => 'Al Fajr', 'tahfidz_status' => 'terlampaui',
        ]);
        $target->achievements()->where('student_id', $aidil->id)->update([
            'tahsin_target' => 'Ghorib', 'tahsin_achievement' => 'Ummi 5 Hal 27', 'tahsin_status' => 'belum',
            'tahfidz_target' => 'Al Buruuj', 'tahfidz_achievement' => 'Abasa', 'tahfidz_status' => 'terlampaui',
        ]);

        return $target;
    }

    public function test_rekap_bisa_dicetak_pengampunya(): void
    {
        $target = $this->targetLengkap();

        $response = $this->actingAs($this->pengampu)->get(route('quran.capaian', $target));

        $response->assertSuccessful();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_super_admin_boleh_mencetak_rekap_siapa_pun(): void
    {
        $target = $this->targetLengkap();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('quran.capaian', $target))
            ->assertSuccessful();
    }

    public function test_guru_lain_tidak_bisa_mencetak_rekap(): void
    {
        $target = $this->targetLengkap();

        $this->actingAs(User::factory()->create(['role' => 'tutor']))
            ->get(route('quran.capaian', $target))
            ->assertForbidden();
    }

    public function test_tamu_tidak_bisa_mencetak_rekap(): void
    {
        $this->get(route('quran.capaian', $this->targetLengkap()))->assertRedirect();
    }

    /**
     * Peran staf yang dititipi menu Target Bulanan harus bisa mencetaknya juga
     * — percuma capaiannya terlihat di panel kalau tombol Cetak menjawab 403.
     */
    public function test_peran_staf_bermenu_target_boleh_mencetak_rekap(): void
    {
        $target = $this->targetLengkap();

        $role = Role::create([
            'key' => 'kepala_tahfidz',
            'name' => 'Kepala Tahfidz',
            'panel' => 'admin',
        ]);
        $role->syncPermissions([MonthlyTargetResource::getSlug()]);

        $this->actingAs(User::factory()->create(['role' => 'kepala_tahfidz']))
            ->get(route('quran.capaian', $target))
            ->assertSuccessful();
    }

    public function test_peran_staf_tanpa_menu_target_tetap_ditolak(): void
    {
        $target = $this->targetLengkap();

        $role = Role::create([
            'key' => 'bendahara',
            'name' => 'Bendahara',
            'panel' => 'admin',
        ]);
        $role->syncPermissions(['bills']);

        $this->actingAs(User::factory()->create(['role' => 'bendahara']))
            ->get(route('quran.capaian', $target))
            ->assertForbidden();
    }
}
