<?php

namespace Tests\Feature;

use App\Filament\Resources\RombelResource\Pages\EditRombel;
use App\Filament\Resources\RombelResource\RelationManagers\StudentsRelationManager;
use App\Filament\Resources\StudentRegistrationResource;
use App\Filament\Resources\StudentRegistrationResource\Pages\ListStudentRegistrations;
use App\Models\Campus;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Penerimaan Santri Baru — dari Pendaftar Baru menjadi santri di daftar,
 * lalu penempatannya ke rombel.
 */
class PenerimaanSantriTest extends TestCase
{
    use RefreshDatabase;

    private Campus $kampus;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kampus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->admin = User::factory()->create(['role' => 'super_admin']);
    }

    private function pendaftar(array $overrides = []): StudentRegistration
    {
        return StudentRegistration::create(array_merge([
            'name' => 'Abdullah Faruq',
            'nickname' => 'Faruq',
            'gender' => 'L',
            'birth_place' => 'Palangka Raya',
            'birth_date' => '2019-05-04',
            'nik' => '6271010504190001',
            'address' => 'Jl. Kahoi No. 1',
            'previous_school' => 'TK Islam',
            'registration_class' => 'Kuttab Awwal',
            'campus_id' => $this->kampus->id,
            'father_name' => 'Umar',
            'father_phone' => '081200000001',
            'father_occupation' => 'Pedagang',
            'mother_name' => 'Hafshah',
            'mother_phone' => '081200000002',
            'status' => 'menunggu',
        ], $overrides));
    }

    private function rombel(array $overrides = []): Rombel
    {
        return Rombel::create(array_merge([
            'campus_id' => $this->kampus->id,
            'academic_year' => '2026/2027',
            'level' => 'Awwal',
            'paralel' => 'Alif',
        ], $overrides));
    }

    private function santri(string $nama, array $overrides = []): Student
    {
        return Student::create(array_merge([
            'campus_id' => $this->kampus->id,
            'name' => $nama,
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ], $overrides));
    }

    // ------------------------------------------------ PENDAFTAR JADI SANTRI

    public function test_pendaftar_yang_diterima_masuk_ke_daftar_santri(): void
    {
        $pendaftar = $this->pendaftar();

        Livewire::actingAs($this->admin)
            ->test(ListStudentRegistrations::class)
            ->callTableAction('terima', $pendaftar, [
                'campus_id' => $this->kampus->id,
                'grade_level' => 1,
                'kuttab' => 'Awwal Alif',
                'nis' => '2026001',
                'registered_at' => '2026-07-15',
            ])
            ->assertHasNoTableActionErrors();

        $santri = Student::firstWhere('name', 'Abdullah Faruq');

        $this->assertNotNull($santri);
        $this->assertSame('2026001', $santri->nis);
        $this->assertSame('Awwal Alif', $santri->kuttab);
        $this->assertSame('active', $santri->status);
        // Data pendaftaran ikut terbawa, bukan diketik ulang.
        $this->assertSame('6271010504190001', $santri->nik);
        $this->assertSame('TK Islam', $santri->previous_school);

        // Ayah dan ibu tercatat; wali kosong tidak dibuatkan baris hampa.
        $this->assertSame(['ayah', 'ibu'], $santri->guardians()->pluck('type')->sort()->values()->all());

        $pendaftar->refresh();
        $this->assertSame('diterima', $pendaftar->status);
        $this->assertSame($santri->id, $pendaftar->student_id);
        $this->assertSame($this->admin->id, $pendaftar->reviewed_by);
    }

    public function test_pendaftar_bisa_langsung_ditempatkan_di_rombel(): void
    {
        $pendaftar = $this->pendaftar();
        $rombel = $this->rombel();

        // Rombel sudah berisi satu santri, jadi pendatang baru dapat nomor 2.
        $rombel->students()->attach($this->santri('Bilal')->id, ['roll_number' => 1]);

        Livewire::actingAs($this->admin)
            ->test(ListStudentRegistrations::class)
            ->callTableAction('terima', $pendaftar, [
                'campus_id' => $this->kampus->id,
                'grade_level' => 1,
                'registered_at' => '2026-07-15',
                'rombel_id' => $rombel->id,
            ])
            ->assertHasNoTableActionErrors();

        $santri = Student::firstWhere('name', 'Abdullah Faruq');

        $this->assertTrue($rombel->students()->whereKey($santri->id)->exists());
        $this->assertSame(2, (int) $rombel->students()->find($santri->id)->pivot->roll_number);
    }

    public function test_pendaftar_yang_sudah_diterima_tidak_menjelma_dua_santri(): void
    {
        $pendaftar = $this->pendaftar();

        $data = [
            'campus_id' => $this->kampus->id,
            'grade_level' => 1,
            'registered_at' => '2026-07-15',
        ];

        StudentRegistrationResource::approve($pendaftar, $data);
        StudentRegistrationResource::approve($pendaftar->refresh(), $data);

        $this->assertSame(1, Student::where('name', 'Abdullah Faruq')->count());
    }

    public function test_pendaftar_yang_ditolak_tidak_membuat_santri(): void
    {
        $pendaftar = $this->pendaftar();

        Livewire::actingAs($this->admin)
            ->test(ListStudentRegistrations::class)
            ->callTableAction('tolak', $pendaftar, ['review_note' => 'Berkas belum lengkap'])
            ->assertHasNoTableActionErrors();

        $pendaftar->refresh();

        $this->assertSame('ditolak', $pendaftar->status);
        $this->assertNull($pendaftar->student_id);
        $this->assertSame(0, Student::count());
    }

    // ------------------------------------------------------- ISI ROMBEL

    private function rombelManager(Rombel $rombel)
    {
        return Livewire::actingAs($this->admin)->test(StudentsRelationManager::class, [
            'ownerRecord' => $rombel,
            'pageClass' => EditRombel::class,
        ]);
    }

    public function test_mencentang_banyak_santri_sekaligus_ke_rombel(): void
    {
        $rombel = $this->rombel();

        $zaid = $this->santri('Zaid');
        $ali = $this->santri('Ali');
        $umar = $this->santri('Umar');

        $this->rombelManager($rombel)
            ->callTableAction('tambahSantri', data: [
                'students' => [$zaid->id, $umar->id, $ali->id],
            ])
            ->assertHasNoTableActionErrors();

        // No. urut mengikuti abjad nama, bukan urutan pencentangan.
        $this->assertSame(
            ['Ali' => 1, 'Umar' => 2, 'Zaid' => 3],
            $rombel->students()->get()
                ->mapWithKeys(fn (Student $s): array => [$s->name => (int) $s->pivot->roll_number])
                ->all()
        );
    }

    public function test_daftar_centang_menyaring_kelas_dan_membuang_yang_sudah_masuk(): void
    {
        $rombel = $this->rombel();

        $kelas1 = $this->santri('Ali', ['grade_level' => 1]);
        $kelas2 = $this->santri('Bilal', ['grade_level' => 2]);
        $sudahMasuk = $this->santri('Zaid', ['grade_level' => 1]);
        $rombel->students()->attach($sudahMasuk->id, ['roll_number' => 1]);

        $manager = new StudentsRelationManager;
        $manager->ownerRecord = $rombel;

        // Tanpa saringan: yang sudah ada di rombel tidak ikut ditawarkan lagi.
        $semua = $manager->availableStudents();
        $this->assertArrayNotHasKey($sudahMasuk->id, $semua->all());
        $this->assertArrayHasKey($kelas1->id, $semua->all());
        $this->assertArrayHasKey($kelas2->id, $semua->all());

        // Disaring per kelas: hanya kelas itu yang tersisa.
        $hanyaKelas1 = $manager->availableStudents(['grade_level' => 1]);
        $this->assertSame([$kelas1->id], $hanyaKelas1->keys()->all());

        // Label memuat NIS bila ada, supaya nama kembar tetap bisa dibedakan.
        $berNis = $this->santri('Hamzah', ['nis' => '2026009']);
        $this->assertSame(
            'Hamzah — 2026009',
            $manager->availableStudents()->get($berNis->id)
        );
    }

    public function test_nomor_urut_bisa_disusun_ulang_menurut_nama(): void
    {
        $rombel = $this->rombel();

        $rombel->students()->attach($this->santri('Zaid')->id, ['roll_number' => 1]);
        $rombel->students()->attach($this->santri('Ali')->id, ['roll_number' => 2]);
        $rombel->students()->attach($this->santri('Umar')->id, ['roll_number' => 3]);

        $this->rombelManager($rombel)
            ->callTableAction('urutkanNama')
            ->assertHasNoTableActionErrors();

        $this->assertSame(
            ['Ali' => 1, 'Umar' => 2, 'Zaid' => 3],
            $rombel->students()->get()
                ->mapWithKeys(fn (Student $s): array => [$s->name => (int) $s->pivot->roll_number])
                ->all()
        );
    }
}
