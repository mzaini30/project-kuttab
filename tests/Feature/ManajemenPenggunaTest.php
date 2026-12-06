<?php

namespace Tests\Feature;

use App\Filament\Resources\ActivityLogResource;
use App\Filament\Resources\BillResource;
use App\Filament\Resources\ScoreSheetResource;
use App\Filament\Resources\StudentResource;
use App\Filament\Resources\UserResource;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Campus;
use App\Models\FeeType;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\AccessControl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Manajemen Pengguna: Hak Akses per peran, Reset Password, dan Log Aktivitas.
 */
class ManajemenPenggunaTest extends TestCase
{
    use RefreshDatabase;

    private function bendahara(array $permissions = ['bills', 'fee-types']): User
    {
        $role = Role::create([
            'key' => 'bendahara',
            'name' => 'Bendahara',
            'panel' => 'admin',
            'is_system' => false,
        ]);

        $role->syncPermissions($permissions);

        return User::factory()->create(['role' => 'bendahara']);
    }

    protected function tearDown(): void
    {
        app(AccessControl::class)->forget();

        parent::tearDown();
    }

    // ------------------------------------------------------------ PERAN

    /**
     * Empat peran asal ditambah Kepala Kuttab, yang menyusul lewat migrasi
     * tersendiri. Semuanya bawaan sistem sehingga tidak bisa terhapus.
     */
    public function test_peran_bawaan_ikut_terpasang(): void
    {
        $this->assertEqualsCanonicalizing(
            ['super_admin', 'tutor', 'parent', 'student', 'kepala_kuttab'],
            Role::pluck('key')->all()
        );

        $this->assertSame(5, Role::where('is_system', true)->count());
    }

    public function test_pilihan_peran_di_form_pengguna_ikut_peran_tambahan(): void
    {
        $this->bendahara();

        $this->assertArrayHasKey('bendahara', UserResource::roleOptions());
        $this->assertArrayHasKey('super_admin', UserResource::roleOptions());
    }

    /**
     * Menu Pengguna boleh dititipkan ke peran staf, tapi jangan sampai peran
     * itu bisa mengangkat dirinya sendiri jadi super admin — kalau bisa,
     * seluruh Hak Akses tidak ada artinya.
     */
    public function test_peran_biasa_tidak_bisa_mengangkat_super_admin(): void
    {
        $this->actingAs($this->bendahara(['users']));

        $pilihan = UserResource::assignableRoleOptions();

        $this->assertArrayNotHasKey('super_admin', $pilihan);
        $this->assertArrayHasKey('tutor', $pilihan);
    }

    public function test_super_admin_tetap_bisa_mengangkat_super_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        $this->assertArrayHasKey('super_admin', UserResource::assignableRoleOptions());
    }

    /**
     * Formulir sunting memuat kolom password, jadi tanpa penjagaan ini peran
     * staf bisa mengganti password super admin lalu masuk sebagai dia.
     */
    public function test_akun_super_admin_tidak_bisa_disunting_peran_lain(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $tutor = User::factory()->create(['role' => 'tutor']);

        $this->actingAs($this->bendahara(['users']));

        $this->assertFalse(UserResource::canEdit($admin));
        $this->assertFalse(UserResource::canDelete($admin));
        $this->assertTrue(UserResource::canEdit($tutor));
    }

    public function test_sync_permissions_mengganti_bukan_menumpuk(): void
    {
        $role = Role::create(['key' => 'uji', 'name' => 'Uji']);

        $role->syncPermissions(['bills', 'students']);
        $this->assertEqualsCanonicalizing(['bills', 'students'], $role->permissionKeys());

        $role->syncPermissions(['students', 'campuses']);
        $this->assertEqualsCanonicalizing(['students', 'campuses'], $role->permissionKeys());
    }

    // ------------------------------------------------------- HAK AKSES

    public function test_super_admin_selalu_penuh_walau_tanpa_baris_izin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        $this->assertSame(0, Role::where('key', 'super_admin')->first()->permissions()->count());
        $this->assertTrue(BillResource::canAccess());
        $this->assertTrue(StudentResource::canAccess());
        $this->assertTrue(UserResource::canAccess());
    }

    public function test_peran_tambahan_hanya_membuka_menu_yang_dicentang(): void
    {
        $this->actingAs($this->bendahara());

        $this->assertTrue(BillResource::canAccess());
        $this->assertFalse(StudentResource::canAccess());
        $this->assertFalse(UserResource::canAccess());
    }

    public function test_peran_tanpa_izin_sama_sekali_tidak_membuka_menu_apa_pun(): void
    {
        $this->actingAs($this->bendahara([]));

        $this->assertFalse(BillResource::canAccess());
        $this->assertFalse(StudentResource::canAccess());
    }

    public function test_menu_tertutup_benar_benar_menolak_bukan_sekadar_disembunyikan(): void
    {
        $bendahara = $this->bendahara();

        $this->actingAs($bendahara)->get('/admin/bills')->assertSuccessful();
        $this->actingAs($bendahara)->get('/admin/students')->assertForbidden();
    }

    public function test_peran_tambahan_bisa_masuk_panel_admin(): void
    {
        $this->actingAs($this->bendahara())->get('/admin')->assertSuccessful();
    }

    public function test_peran_tambahan_tanpa_panel_ditolak(): void
    {
        $role = Role::create(['key' => 'arsip', 'name' => 'Arsip', 'panel' => null]);
        $role->syncPermissions(['bills']);

        $this->actingAs(User::factory()->create(['role' => 'arsip']))
            ->get('/admin')
            ->assertForbidden();
    }

    /**
     * Portal guru & ortu punya daftar menunya sendiri dan tidak ikut disaring
     * Hak Akses — kalau ikut, guru bisa kehilangan akses hanya karena peran
     * tutor belum sempat dicentangkan izinnya.
     */
    public function test_portal_guru_tidak_ikut_tersaring_hak_akses(): void
    {
        $tutor = User::factory()->create(['role' => 'tutor']);

        $this->assertSame(0, Role::where('key', 'tutor')->first()->permissions()->count());

        $this->actingAs($tutor)->get('/guru')->assertSuccessful();
        $this->actingAs($tutor)->get('/guru/schedules')->assertSuccessful();
    }

    /**
     * canAccess() kerap dipanggil di luar konteks panel — komponen Livewire,
     * perintah terjadwal, pengujian. Tanpa panel aktif, Filament jatuh ke panel
     * bawaan (admin); penyaringan tidak boleh ikut-ikutan menolak guru di situ.
     */
    public function test_hak_akses_tidak_menolak_guru_di_luar_konteks_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'tutor']));

        $this->assertTrue(ScoreSheetResource::canAccess());
        $this->assertTrue(StudentResource::canAccess());
    }

    public function test_portal_ortu_tidak_ikut_tersaring_hak_akses(): void
    {
        $ortu = User::factory()->create(['role' => 'parent']);

        $this->actingAs($ortu)->get('/ortu')->assertSuccessful();
    }

    /**
     * Peran yang keynya tidak ada di tabel roles tidak punya dasar apa pun
     * untuk diberi izin. Pintu panel memang sudah menolaknya, tapi penyaringan
     * menu harus menolak sendiri juga — bukan menumpang penjagaan berkas lain.
     */
    public function test_peran_yang_tidak_terdaftar_tidak_membuka_menu_apa_pun(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'peran-hantu']));

        $this->assertFalse(BillResource::canAccess());
        $this->assertFalse(StudentResource::canAccess());
        $this->assertFalse(app(AccessControl::class)->allows('bills'));
    }

    public function test_katalog_menu_diambil_dari_resource_terdaftar(): void
    {
        $catalog = app(AccessControl::class)->catalog();
        $semua = app(AccessControl::class)->allPermissions();

        $this->assertArrayHasKey('Keuangan', $catalog);
        $this->assertArrayHasKey('bills', $catalog['Keuangan']);
        $this->assertContains('students', $semua);
        // Dashboard tidak boleh ikut dibatasi, panel jadi buntu tanpanya.
        $this->assertNotContains('', $semua);
    }

    // -------------------------------------------------- RESET PASSWORD

    public function test_reset_password_mengganti_kata_sandi(): void
    {
        $target = User::factory()->create([
            'role' => 'tutor',
            'password' => Hash::make('lama-sekali'),
        ]);

        Livewire::actingAs(User::factory()->create(['role' => 'super_admin']))
            ->test(UserResource\Pages\ListUsers::class)
            ->callTableAction('resetPassword', $target, ['password' => 'rahasia-baru-123'])
            ->assertHasNoTableActionErrors();

        $target->refresh();

        $this->assertTrue(Hash::check('rahasia-baru-123', $target->password));
        $this->assertFalse(Hash::check('lama-sekali', $target->password));
    }

    /**
     * Aplikasi ini memakai autentikasi sesi, bukan token, jadi password baru
     * belum berarti apa-apa selama sesi lama masih dipegang perangkat lain.
     */
    public function test_reset_password_menggugurkan_sesi_lama(): void
    {
        config(['session.driver' => 'database']);

        $target = User::factory()->create(['role' => 'tutor']);
        $target->forceFill(['remember_token' => 'token-lama'])->save();

        DB::table('sessions')->insert([
            ['id' => 'sesi-target', 'user_id' => $target->id, 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesi-orang-lain', 'user_id' => null, 'payload' => '', 'last_activity' => time()],
        ]);

        Livewire::actingAs(User::factory()->create(['role' => 'super_admin']))
            ->test(UserResource\Pages\ListUsers::class)
            ->callTableAction('resetPassword', $target, ['password' => 'rahasia-baru-123'])
            ->assertHasNoTableActionErrors();

        $this->assertNotSame('token-lama', $target->refresh()->remember_token);
        $this->assertFalse(DB::table('sessions')->where('id', 'sesi-target')->exists());
        // Sesi pengguna lain tidak boleh ikut terbawa.
        $this->assertTrue(DB::table('sessions')->where('id', 'sesi-orang-lain')->exists());
    }

    /**
     * LogsActivity sengaja membuang kolom password, sehingga reset password
     * tidak menyisakan perubahan apa pun untuk dicatat otomatis. Padahal
     * justru inilah tindakan yang paling perlu berjejak.
     */
    public function test_reset_password_tercatat_di_log_aktivitas(): void
    {
        $target = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Salim']);
        $admin = User::factory()->create(['role' => 'super_admin']);

        Livewire::actingAs($admin)
            ->test(UserResource\Pages\ListUsers::class)
            ->callTableAction('resetPassword', $target, ['password' => 'rahasia-baru-123'])
            ->assertHasNoTableActionErrors();

        $log = ActivityLog::where('subject_type', User::class)
            ->where('subject_id', $target->id)
            ->where('action', 'password_reset')
            ->firstOrFail();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Ustadz Salim', $log->subject_label);
        // Passwordnya sendiri tetap tidak boleh ikut tersimpan.
        $this->assertNull($log->changes);
    }

    public function test_reset_password_menolak_kata_sandi_terlalu_pendek(): void
    {
        $target = User::factory()->create(['role' => 'tutor']);

        Livewire::actingAs(User::factory()->create(['role' => 'super_admin']))
            ->test(UserResource\Pages\ListUsers::class)
            ->callTableAction('resetPassword', $target, ['password' => 'pendek'])
            ->assertHasTableActionErrors(['password']);
    }

    // ---------------------------------------------------- LOG AKTIVITAS

    private function santri(): Student
    {
        return Student::create([
            'campus_id' => Campus::create(['name' => 'Kampus Kahoi'])->id,
            'name' => 'Abdullah',
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);
    }

    public function test_pembuatan_data_tercatat_beserta_pelakunya(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin);

        $santri = $this->santri();

        $log = ActivityLog::where('subject_type', Student::class)
            ->where('subject_id', $santri->id)
            ->where('action', 'created')
            ->firstOrFail();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Abdullah', $log->subject_label);
        $this->assertSame('Santri', $log->subject_name);
    }

    public function test_perubahan_mencatat_nilai_sebelum_dan_sesudah(): void
    {
        $santri = $this->santri();
        $feeType = FeeType::create(['name' => 'SPP', 'default_amount' => 150000]);

        $bill = Bill::create([
            'student_id' => $santri->id,
            'fee_type_id' => $feeType->id,
            'amount' => 150000,
            'status' => 'unpaid',
        ]);

        $bill->update(['status' => 'paid']);

        $log = ActivityLog::where('subject_type', Bill::class)
            ->where('action', 'updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(['unpaid', 'paid'], $log->changes['status']);
    }

    public function test_simpanan_tanpa_perubahan_tidak_dicatat(): void
    {
        $santri = $this->santri();

        $sebelum = ActivityLog::where('action', 'updated')->count();

        $santri->update(['name' => 'Abdullah']);

        $this->assertSame($sebelum, ActivityLog::where('action', 'updated')->count());
    }

    public function test_penghapusan_tercatat_dan_labelnya_tetap_terbaca(): void
    {
        $santri = $this->santri();
        $id = $santri->id;

        $santri->delete();

        $log = ActivityLog::where('subject_type', Student::class)
            ->where('subject_id', $id)
            ->where('action', 'deleted')
            ->firstOrFail();

        $this->assertSame('Abdullah', $log->subject_label);
    }

    public function test_password_tidak_pernah_ikut_tercatat(): void
    {
        $user = User::factory()->create(['role' => 'tutor']);

        $user->update(['password' => Hash::make('rahasia-baru'), 'name' => 'Ustadz Baru']);

        $log = ActivityLog::where('subject_type', User::class)
            ->where('action', 'updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertArrayNotHasKey('password', $log->changes);
        $this->assertArrayHasKey('name', $log->changes);
    }

    public function test_nitp_pengguna_bisa_diisi_dan_disimpan_di_form_users(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor']);

        Livewire::actingAs($admin)
            ->test(UserResource\Pages\EditUser::class, ['record' => $guru->getRouteKey()])
            ->fillForm(['nip' => '201907 1 024'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('201907 1 024', $guru->refresh()->nip);
    }

    public function test_log_aktivitas_tidak_bisa_diubah_lewat_panel(): void
    {
        $this->assertFalse(ActivityLogResource::canCreate());
        $this->assertFalse(ActivityLogResource::canDeleteAny());
    }
}
