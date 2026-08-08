<?php

namespace Tests\Feature;

use App\Filament\Resources\AdabCaseResource;
use App\Filament\Resources\AdabCaseResource\Pages\ListAdabCases;
use App\Filament\Resources\StudentPermitResource;
use App\Filament\Resources\StudentPermitResource\Pages\ListStudentPermits;
use App\Models\AdabCase;
use App\Models\AdabSession;
use App\Models\Campus;
use App\Models\Student;
use App\Models\StudentPermit;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Modul Kesiswaan — Perizinan Santri dan Klinik Adab.
 */
class KesiswaanTest extends TestCase
{
    use RefreshDatabase;

    private Student $santri;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $campus = Campus::create(['name' => 'Kampus Kahoi']);

        $this->santri = Student::create([
            'campus_id' => $campus->id,
            'name' => 'Abdullah',
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);

        $this->admin = User::factory()->create(['role' => 'super_admin']);
    }

    private function permit(array $overrides = []): StudentPermit
    {
        return StudentPermit::create(array_merge([
            'student_id' => $this->santri->id,
            'type' => 'sakit',
            'start_date' => '2026-08-12',
            'end_date' => '2026-08-14',
            'reason' => 'Demam',
            'status' => 'diajukan',
        ], $overrides));
    }

    // ------------------------------------------------------ PERIZINAN SANTRI

    public function test_hari_kerja_yang_dicakup_izin(): void
    {
        // Jumat 7 s.d. Senin 10 Agustus 2026 — Sabtu & Ahad dibuang.
        $permit = $this->permit(['start_date' => '2026-08-07', 'end_date' => '2026-08-10']);

        $this->assertSame(['2026-08-07', '2026-08-10'], $permit->coveredWorkdays());
        $this->assertSame('2 hari kerja', $permit->duration_label);
    }

    public function test_izin_sehari_penuh_tetap_terhitung(): void
    {
        $permit = $this->permit(['start_date' => '2026-08-12', 'end_date' => '2026-08-12']);

        $this->assertSame(['2026-08-12'], $permit->coveredWorkdays());
        $this->assertSame('1 hari kerja', $permit->duration_label);
    }

    public function test_izin_yang_seluruhnya_akhir_pekan_tidak_menyisakan_hari(): void
    {
        $permit = $this->permit(['start_date' => '2026-08-08', 'end_date' => '2026-08-09']);

        $this->assertSame([], $permit->coveredWorkdays());
    }

    public function test_scope_overlapping_menyaring_izin_di_luar_periode(): void
    {
        $this->permit(['start_date' => '2026-07-01', 'end_date' => '2026-07-03']);
        $dalam = $this->permit(['start_date' => '2026-07-30', 'end_date' => '2026-08-04']);

        $hasil = StudentPermit::query()
            ->overlapping(Carbon::parse('2026-08-01'), Carbon::parse('2026-08-31'))
            ->pluck('id');

        $this->assertSame([$dalam->id], $hasil->all());
    }

    public function test_menyetujui_izin_mencatat_pemutusnya(): void
    {
        $permit = $this->permit();

        Livewire::actingAs($this->admin)
            ->test(ListStudentPermits::class)
            ->callTableAction('approve', $permit, ['decision_note' => 'Lekas sembuh'])
            ->assertHasNoTableActionErrors();

        $permit->refresh();

        $this->assertSame('disetujui', $permit->status);
        $this->assertSame('Lekas sembuh', $permit->decision_note);
        $this->assertSame($this->admin->id, $permit->approved_by);
        $this->assertNotNull($permit->approved_at);
    }

    public function test_menolak_izin_wajib_disertai_alasan(): void
    {
        $permit = $this->permit();

        Livewire::actingAs($this->admin)
            ->test(ListStudentPermits::class)
            ->callTableAction('reject', $permit, ['decision_note' => null])
            ->assertHasTableActionErrors(['decision_note']);

        $this->assertSame('diajukan', $permit->fresh()->status);
    }

    public function test_izin_yang_sudah_disetujui_tidak_bisa_ditolak_lagi(): void
    {
        $permit = $this->permit(['status' => 'disetujui']);

        Livewire::actingAs($this->admin)
            ->test(ListStudentPermits::class)
            ->assertTableActionHidden('reject', $permit)
            ->assertTableActionHidden('approve', $permit);
    }

    public function test_badge_menghitung_pengajuan_yang_menunggu(): void
    {
        $this->permit();
        $this->permit();
        $this->permit(['status' => 'disetujui']);

        $this->assertSame('2', StudentPermitResource::getNavigationBadge());
    }

    public function test_menghapus_santri_ikut_menghapus_izinnya(): void
    {
        $this->permit();

        $this->santri->delete();

        $this->assertSame(0, StudentPermit::count());
    }

    // ----------------------------------------------------------- KLINIK ADAB

    private function adabCase(array $overrides = []): AdabCase
    {
        return AdabCase::create(array_merge([
            'student_id' => $this->santri->id,
            'category' => 'adab_makan',
            'finding' => 'Belum tertib adab makan',
            'status' => 'dalam_pembinaan',
            'started_on' => '2026-08-03',
        ], $overrides));
    }

    public function test_berkas_pembinaan_menyimpan_riwayat_sesi(): void
    {
        $case = $this->adabCase();

        AdabSession::create([
            'adab_case_id' => $case->id,
            'held_on' => '2026-08-10',
            'topic' => 'Adab makan sesuai sunnah',
            'progress' => 'membaik',
        ]);
        AdabSession::create([
            'adab_case_id' => $case->id,
            'held_on' => '2026-08-17',
            'topic' => 'Evaluasi',
            'progress' => 'membaik',
        ]);

        $this->assertSame(2, $case->sessions()->count());
    }

    public function test_scope_berjalan_hanya_berkas_yang_belum_tuntas(): void
    {
        $dibina = $this->adabCase();
        $dipantau = $this->adabCase(['status' => 'dipantau']);
        $this->adabCase(['status' => 'tuntas']);

        $this->assertEqualsCanonicalizing(
            [$dibina->id, $dipantau->id],
            AdabCase::query()->berjalan()->pluck('id')->all()
        );
    }

    public function test_menuntaskan_berkas_menyimpan_kesimpulan(): void
    {
        $case = $this->adabCase();

        Livewire::actingAs($this->admin)
            ->test(ListAdabCases::class)
            ->callTableAction('resolve', $case, [
                'outcome' => 'Sudah tertib, dipantau berkala',
                'resolved_on' => '2026-08-24',
            ])
            ->assertHasNoTableActionErrors();

        $case->refresh();

        $this->assertTrue($case->isResolved());
        $this->assertSame('Sudah tertib, dipantau berkala', $case->outcome);
        $this->assertSame('2026-08-24', $case->resolved_on->toDateString());
    }

    public function test_berkas_tuntas_tidak_bisa_dituntaskan_ulang(): void
    {
        $case = $this->adabCase(['status' => 'tuntas']);

        Livewire::actingAs($this->admin)
            ->test(ListAdabCases::class)
            ->assertTableActionHidden('resolve', $case);
    }

    public function test_guru_hanya_melihat_berkas_yang_dibinanya(): void
    {
        $pembina = User::factory()->create(['role' => 'tutor']);
        $lain = User::factory()->create(['role' => 'tutor']);

        $milikPembina = $this->adabCase(['coach_id' => $pembina->id]);
        $this->adabCase(['coach_id' => $lain->id]);

        // Panel guru belum mendaftarkan resource ini, jadi scoping diuji lewat
        // query resource-nya langsung dengan panel guru sebagai konteks.
        Filament::setCurrentPanel(Filament::getPanel('guru'));

        $this->actingAs($pembina);

        $this->assertSame(
            [$milikPembina->id],
            AdabCaseResource::getEloquentQuery()->pluck('id')->all()
        );
    }

    public function test_menghapus_berkas_ikut_menghapus_sesinya(): void
    {
        $case = $this->adabCase();

        AdabSession::create([
            'adab_case_id' => $case->id,
            'held_on' => '2026-08-10',
            'topic' => 'Sesi 1',
        ]);

        $case->delete();

        $this->assertSame(0, AdabSession::count());
    }
}
