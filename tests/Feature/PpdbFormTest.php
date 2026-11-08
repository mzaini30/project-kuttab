<?php

namespace Tests\Feature;

use App\Filament\Resources\StudentRegistrationResource\Pages\ListStudentRegistrations;
use App\Models\Campus;
use App\Models\RegistrationAccessCode;
use App\Models\Student;
use App\Models\StudentRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Formulir PPDB publik mengikuti Formulir PSB cetak dan menampilkan
 * syarat pendaftaran, pembiayaan, serta jadwal PSB.
 */
class PpdbFormTest extends TestCase
{
    use RefreshDatabase;

    private function code(): RegistrationAccessCode
    {
        return RegistrationAccessCode::create(['code' => 'AB12CD34', 'status' => 'aktif']);
    }

    public function test_halaman_kode_akses_menampilkan_persyaratan_dan_biaya(): void
    {
        $this->get(route('ppdb.gate'))
            ->assertOk()
            ->assertSee('Syarat Pendaftaran')
            ->assertSee('Beragama Islam')
            ->assertSee('Usia 5 s.d. 7 tahun')
            ->assertSee('Pembiayaan Siswa Baru')
            ->assertSee('7.250.000')
            ->assertSee('6.250.000')
            ->assertSee('6.750.000')
            ->assertSee('Pembukaan PSB')
            ->assertSee('2027/2028');
    }

    public function test_halaman_depan_menampilkan_psb_dan_nomor_wa_admin(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Kuttab Baitul Izzah')
            ->assertSee('Syarat Pendaftaran')
            ->assertSee('Beragama Islam')
            ->assertSee('6.250.000')
            ->assertSee('wa.me/6285111324896', false)
            ->assertSee('+62 851-1132-4896')
            ->assertSee(route('ppdb.gate'), false);
    }

    public function test_formulir_menampilkan_bagian_seperti_formulir_cetak(): void
    {
        $code = $this->code();

        $this->withSession(['ppdb_code_id' => $code->id])
            ->get(route('ppdb.form'))
            ->assertOk()
            ->assertSee('Identitas Anak')
            ->assertSee('Kondisi Anak')
            ->assertSee('Orang Tua / Wali')
            ->assertSee('Golongan Darah')
            ->assertSee('Alergi / Pantangan Makan')
            ->assertSee('Penghasilan per Bulan')
            ->assertSee('Syarat Pendaftaran');
    }

    public function test_isian_lengkap_tersimpan_dan_terbawa_saat_diterima(): void
    {
        $code = $this->code();
        $campus = Campus::create(['name' => 'Kampus Kahoi']);

        $this->withSession(['ppdb_code_id' => $code->id])
            ->post(route('ppdb.store'), [
                'name' => 'Abdullah Faruq',
                'nik' => '6472010504190001',
                'nickname' => 'Faruq',
                'birth_place' => 'Samarinda',
                'birth_date' => '2020-05-04',
                'address' => 'Jl. Kahoi 6',
                'gender' => 'L',
                'child_order' => 2,
                'height_cm' => 110,
                'blood_type' => 'O',
                'campus_id' => $campus->id,
                'birth_weight' => '3,2 kg',
                'medical_history' => 'Tidak ada',
                'immunizations' => 'BCG, Polio',
                'allergies' => 'Udang',
                'father_name' => 'Umar',
                'father_nik' => '6472010101900001',
                'father_birth_place' => 'Samarinda',
                'father_birth_date' => '1990-01-01',
                'father_education' => 'S1/D4',
                'father_occupation' => 'Pedagang',
                'father_income' => '3.000.000 - 5.000.000',
                'father_address' => 'Jl. Kahoi 6',
                'father_phone' => '081200000001',
                'mother_name' => 'Hafshah',
                'mother_income' => '< 1.000.000',
            ])
            ->assertRedirect(route('ppdb.success'));

        $registration = StudentRegistration::sole();
        $this->assertSame(2, $registration->child_order);
        $this->assertSame('O', $registration->blood_type);
        $this->assertSame('Udang', $registration->allergies);
        $this->assertSame('S1/D4', $registration->father_education);
        $this->assertSame('1990-01-01', $registration->father_birth_date->toDateString());

        Livewire::actingAs(User::factory()->create(['role' => 'super_admin']))
            ->test(ListStudentRegistrations::class)
            ->callTableAction('terima', $registration, [
                'campus_id' => $campus->id,
                'grade_level' => 1,
            ])
            ->assertHasNoTableActionErrors();

        $ayah = Student::sole()->guardians()->firstWhere('type', 'ayah');
        $this->assertSame('6472010101900001', $ayah->nik);
        $this->assertSame('3.000.000 - 5.000.000', $ayah->income_range);
    }

    public function test_pilihan_di_luar_daftar_ditolak(): void
    {
        $code = $this->code();

        $this->withSession(['ppdb_code_id' => $code->id])
            ->post(route('ppdb.store'), [
                'name' => 'Abdullah',
                'gender' => 'L',
                'blood_type' => 'Z',
                'father_income' => 'banyak',
            ])
            ->assertSessionHasErrors(['blood_type', 'father_income']);

        $this->assertSame(0, StudentRegistration::count());
    }
}
