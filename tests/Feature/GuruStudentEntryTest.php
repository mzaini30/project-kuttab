<?php

namespace Tests\Feature;

use App\Filament\Resources\StudentResource;
use App\Filament\Resources\StudentResource\Pages\CreateStudent;
use App\Models\Campus;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Guru & wali kelas mencatat sendiri data santrinya di panel /guru,
 * tanpa harus lewat super admin.
 */
class GuruStudentEntryTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2026/2027';

    private Campus $campus;

    private User $guru;

    private int $rombelKe = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('guru'));

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->guru = User::factory()->create(['role' => 'tutor']);
    }

    private function makeRombel(array $attributes = []): Rombel
    {
        return Rombel::create($attributes + [
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'code' => '1'.chr(65 + $this->rombelKe++),
        ]);
    }

    private function makeStudent(string $name, array $attributes = []): Student
    {
        return Student::create($attributes + [
            'campus_id' => $this->campus->id,
            'name' => $name,
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);
    }

    private function visibleIds()
    {
        return StudentResource::getEloquentQuery()->pluck('id');
    }

    // --------------------------------------------------------------- CAKUPAN

    public function test_wali_kelas_melihat_santri_rombelnya(): void
    {
        $rombel = $this->makeRombel(['homeroom_teacher_id' => $this->guru->id]);
        $milikSaya = $this->makeStudent('Santri Rombel Saya');
        $rombel->students()->attach($milikSaya->id);

        $lain = $this->makeStudent('Santri Kelas Lain');
        $this->makeRombel()->students()->attach($lain->id);

        $this->actingAs($this->guru);
        $ids = $this->visibleIds();

        $this->assertTrue($ids->contains($milikSaya->id));
        $this->assertFalse($ids->contains($lain->id));
    }

    public function test_pengampu_mapel_melihat_santri_rombel_yang_diampu(): void
    {
        $rombel = $this->makeRombel();
        ScoreSheet::create([
            'rombel_id' => $rombel->id,
            'subject_id' => Subject::create(['name' => 'Kisah'])->id,
            'tutor_id' => $this->guru->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        $santri = $this->makeStudent('Santri Diampu');
        $rombel->students()->attach($santri->id);

        $this->actingAs($this->guru);

        $this->assertTrue($this->visibleIds()->contains($santri->id));
    }

    public function test_guru_pendamping_juga_melihat_santri_rombelnya(): void
    {
        $rombel = $this->makeRombel(['assistant_teacher_id' => $this->guru->id]);
        $santri = $this->makeStudent('Santri Pendamping');
        $rombel->students()->attach($santri->id);

        $this->actingAs($this->guru);

        $this->assertTrue($this->visibleIds()->contains($santri->id));
    }

    // -------------------------------------------------------------- PENCATAT

    public function test_santri_yang_baru_dicatat_tidak_hilang_dari_pembuatnya(): void
    {
        // Belum masuk rombel mana pun — dulu langsung lenyap dari daftar.
        $baru = $this->makeStudent('Santri Baru', ['created_by' => $this->guru->id]);

        $this->actingAs($this->guru);

        $this->assertTrue($this->visibleIds()->contains($baru->id));
    }

    public function test_santri_catatan_guru_lain_tetap_tak_terlihat(): void
    {
        $lain = User::factory()->create(['role' => 'tutor']);
        $santri = $this->makeStudent('Santri Guru Lain', ['created_by' => $lain->id]);

        $this->actingAs($this->guru);

        $this->assertFalse($this->visibleIds()->contains($santri->id));
    }

    public function test_form_menyimpan_penanda_pencatat(): void
    {
        $rombel = $this->makeRombel(['homeroom_teacher_id' => $this->guru->id]);

        Livewire::actingAs($this->guru)
            ->test(CreateStudent::class)
            ->fillForm([
                'name' => 'Abdurrahman Rafi',
                'campus_id' => $this->campus->id,
                'gender' => 'L',
                'grade_level' => 1,
                'status' => 'active',
                'rombels' => [$rombel->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $santri = Student::firstOrFail();

        $this->assertSame($this->guru->id, $santri->created_by);
        // Langsung masuk rombel, sehingga ikut muncul di lembar nilai & jurnal.
        $this->assertTrue($santri->rombels->contains($rombel->id));
    }

    public function test_rombel_wajib_diisi_guru_yang_punya_rombel(): void
    {
        $this->makeRombel(['homeroom_teacher_id' => $this->guru->id]);

        Livewire::actingAs($this->guru)
            ->test(CreateStudent::class)
            ->fillForm([
                'name' => 'Tanpa Rombel',
                'campus_id' => $this->campus->id,
                'gender' => 'L',
                'grade_level' => 1,
                'status' => 'active',
            ])
            ->call('create')
            ->assertHasFormErrors(['rombels']);
    }

    public function test_guru_tanpa_rombel_tidak_terhalang_menyimpan(): void
    {
        // Belum dipasangkan ke rombel mana pun — jangan sampai terkunci.
        Livewire::actingAs($this->guru)
            ->test(CreateStudent::class)
            ->fillForm([
                'name' => 'Santri Pertama',
                'campus_id' => $this->campus->id,
                'gender' => 'L',
                'grade_level' => 1,
                'status' => 'active',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($this->guru->id, Student::firstOrFail()->created_by);
    }

    public function test_kampus_terisi_lebih_dulu_dari_rombel_guru(): void
    {
        Campus::create(['name' => 'Kampus Lain']);
        $this->makeRombel(['homeroom_teacher_id' => $this->guru->id]);

        Livewire::actingAs($this->guru)
            ->test(CreateStudent::class)
            ->assertFormSet(['campus_id' => $this->campus->id]);
    }

    // --------------------------------------------------------------- HAPUS

    public function test_guru_hanya_boleh_menghapus_santri_catatannya_sendiri(): void
    {
        $rombel = $this->makeRombel(['homeroom_teacher_id' => $this->guru->id]);

        $catatanSaya = $this->makeStudent('Catatan Saya', ['created_by' => $this->guru->id]);
        $catatanAdmin = $this->makeStudent('Catatan Admin');
        $rombel->students()->attach([$catatanSaya->id, $catatanAdmin->id]);

        $this->actingAs($this->guru);

        $this->assertTrue(StudentResource::canDelete($catatanSaya));
        // Terlihat karena serombel, tetapi bukan miliknya untuk dihapus.
        $this->assertFalse(StudentResource::canDelete($catatanAdmin));
        $this->assertFalse(StudentResource::canDeleteAny());
    }

    public function test_super_admin_tetap_bebas_menghapus(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $santri = $this->makeStudent('Santri Siapa Saja');
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        $this->assertTrue(StudentResource::canDelete($santri));
        $this->assertTrue(StudentResource::canDeleteAny());
    }

    public function test_panel_ortu_tetap_baca_saja(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('ortu'));

        $santri = $this->makeStudent('Anak Saya');
        $this->actingAs(User::factory()->create(['role' => 'parent']));

        $this->assertFalse(StudentResource::canCreate());
        $this->assertFalse(StudentResource::canDelete($santri));
    }
}
