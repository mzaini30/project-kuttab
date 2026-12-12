<?php

namespace Tests\Feature;

use App\Filament\Resources\BboActivityResource;
use App\Models\BboActivity;
use App\Models\BboTask;
use App\Models\Campus;
use App\Models\Role;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lembar Belajar Bersama Orangtua — sepadan berkas "BBO- 3A.pdf".
 *
 * Lembarnya per santri: poin A.2 menyebut nama ananda beserta target tahsin
 * dan hafalannya sendiri.
 */
class BboSheetTest extends TestCase
{
    use RefreshDatabase;

    private Rombel $rombel;

    private User $tutor;

    /** @var array<int, Student> */
    private array $santri = [];

    protected function setUp(): void
    {
        parent::setUp();

        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->tutor = User::factory()->create(['role' => 'tutor']);

        $this->rombel = Rombel::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'level' => 'Tsaalits',
            'paralel' => 'Alif',
            'code' => '3A',
        ]);

        foreach (['Medina Humaira Azzahra', 'Abdullah'] as $nama) {
            $student = Student::create([
                'campus_id' => $campus->id,
                'name' => $nama,
                'gender' => 'P',
                'grade_level' => 3,
                'status' => 'active',
            ]);
            $this->rombel->students()->attach($student->id);
            $this->santri[] = $student;
        }
    }

    private function lembar(array $overrides = []): BboActivity
    {
        return BboActivity::create(array_merge([
            'rombel_id' => $this->rombel->id,
            'tutor_id' => $this->tutor->id,
            'title' => 'Belajar Bersama Orangtua',
            'subject_line' => "Kisah, Syu'abul Iman, dan Matematika",
            'assigned_on' => '2026-08-03',
            'period_end' => '2026-09-03',
            'due_on' => '2026-09-03',
        ], $overrides));
    }

    // ------------------------------------------------------------ KOP

    public function test_periode_ditulis_seperti_pada_kop_lembar(): void
    {
        $this->assertSame('3 Agustus s.d 3 September 2026', $this->lembar()->period_label);
    }

    public function test_periode_menyeberang_tahun_menyertakan_kedua_tahunnya(): void
    {
        $lembar = $this->lembar(['assigned_on' => '2026-12-20', 'period_end' => '2027-01-20']);

        $this->assertSame('20 Desember 2026 s.d 20 Januari 2027', $lembar->period_label);
    }

    public function test_nama_kelas_mengikuti_jenjang_dan_paralel(): void
    {
        // Nama rombel selalu = level Kuttab + paralel (hook Rombel::saving).
        $this->assertSame('Kuttab Tsaalits Alif', $this->lembar()->class_label);
    }

    // -------------------------------------------------- PERSONALISASI

    public function test_kalimat_tahsin_menyebut_nama_dan_target_ananda(): void
    {
        $lembar = $this->lembar();
        $lembar->prepareReports();

        $report = $lembar->reports()->whereBelongsTo($this->santri[0])->firstOrFail();
        $report->update(['tahsin_target' => 'Ghorib', 'tahfidz_target' => 'Juz 1']);

        $this->assertSame(
            "Orangtua membersamai ananda Medina Humaira Azzahra untuk tahsin Ghorib dan muroja'ah hafalannya Juz 1.",
            $report->fresh()->pembiasaanTahsin()
        );
    }

    public function test_kalimat_tahsin_tetap_wajar_tanpa_target(): void
    {
        $lembar = $this->lembar();
        $lembar->prepareReports();

        $report = $lembar->reports()->whereBelongsTo($this->santri[1])->firstOrFail();

        $this->assertSame(
            "Orangtua membersamai ananda Abdullah untuk tahsin dan muroja'ah hafalannya.",
            $report->pembiasaanTahsin()
        );
    }

    // ------------------------------------------------------- TUGAS

    public function test_daftar_tugas_dipecah_per_baris(): void
    {
        $lembar = $this->lembar();

        $task = BboTask::create([
            'bbo_activity_id' => $lembar->id,
            'heading' => 'Bahasa Indonesia',
            'tasks' => "Belajar mengenal kata dasar dan kata berimbuhan\n\nMenjelaskan arti dan contoh\n   \nMengerjakan latihan 1 dan 2",
        ]);

        // Baris kosong dan spasi berlebih dibuang supaya penomorannya rapi.
        $this->assertSame([
            'Belajar mengenal kata dasar dan kata berimbuhan',
            'Menjelaskan arti dan contoh',
            'Mengerjakan latihan 1 dan 2',
        ], $task->lines());
    }

    /**
     * Kolom Adab pada lembar asli bukan daftar bernomor: ada judul, kalimat
     * instruksi, dan sederet kotak centang. Penomoran hanya boleh berjalan
     * pada butir tugas yang sebenarnya.
     */
    public function test_penanda_baris_membedakan_judul_kotak_centang_dan_tugas(): void
    {
        $lembar = $this->lembar();

        $task = BboTask::create([
            'bbo_activity_id' => $lembar->id,
            'heading' => 'Adab',
            'tasks' => "- Praktik Adab Berdoa Bersama Orang Tua\n[] Menghadap kiblat.\n[] Memulai doa dengan memuji Allah.\nMengerjakan latihan adab",
        ]);

        $this->assertSame([
            ['tipe' => 'teks', 'teks' => 'Praktik Adab Berdoa Bersama Orang Tua', 'nomor' => null],
            ['tipe' => 'centang', 'teks' => 'Menghadap kiblat.', 'nomor' => null],
            ['tipe' => 'centang', 'teks' => 'Memulai doa dengan memuji Allah.', 'nomor' => null],
            ['tipe' => 'nomor', 'teks' => 'Mengerjakan latihan adab', 'nomor' => 1],
        ], $task->items());

        // Judul dan kotak centang tidak ikut terhitung sebagai tugas.
        $this->assertSame(1, $task->taskCount());
    }

    public function test_penomoran_berlanjut_melewati_judul_dan_centang(): void
    {
        $lembar = $this->lembar();

        $task = BboTask::create([
            'bbo_activity_id' => $lembar->id,
            'heading' => 'Campuran',
            'tasks' => "Tugas satu\n- Sisipan judul\n[] Centang\nTugas dua",
        ]);

        $nomor = array_column(
            array_filter($task->items(), fn (array $i): bool => $i['tipe'] === 'nomor'),
            'nomor'
        );

        $this->assertSame([1, 2], array_values($nomor));
    }

    public function test_kolom_tugas_urut_sesuai_sort_order(): void
    {
        $lembar = $this->lembar();

        BboTask::create(['bbo_activity_id' => $lembar->id, 'heading' => 'Hadits dan Doa', 'tasks' => 'c', 'sort_order' => 3]);
        BboTask::create(['bbo_activity_id' => $lembar->id, 'heading' => 'Adab', 'tasks' => 'a', 'sort_order' => 1]);
        BboTask::create(['bbo_activity_id' => $lembar->id, 'heading' => 'Bahasa Indonesia', 'tasks' => 'b', 'sort_order' => 2]);

        $this->assertSame(
            ['Adab', 'Bahasa Indonesia', 'Hadits dan Doa'],
            $lembar->tasks()->pluck('heading')->all()
        );
    }

    public function test_menghapus_lembar_ikut_menghapus_kolom_tugasnya(): void
    {
        $lembar = $this->lembar();
        BboTask::create(['bbo_activity_id' => $lembar->id, 'heading' => 'Adab', 'tasks' => 'a']);

        $lembar->delete();

        $this->assertSame(0, BboTask::count());
    }

    // ------------------------------------------------------- CETAK

    private function siapkanLembarLengkap(): BboActivity
    {
        $lembar = $this->lembar();
        $lembar->prepareReports();

        BboTask::create([
            'bbo_activity_id' => $lembar->id,
            'heading' => 'Bahasa Indonesia',
            'tasks' => "Belajar mengenal kata dasar\nMengerjakan latihan 1 dan 2",
            'sort_order' => 1,
        ]);

        $lembar->reports()->whereBelongsTo($this->santri[0])->first()
            ->update(['tahsin_target' => 'Ghorib', 'tahfidz_target' => 'Juz 1']);

        return $lembar;
    }

    public function test_lembar_satu_santri_bisa_dicetak(): void
    {
        $lembar = $this->siapkanLembarLengkap();
        $report = $lembar->reports()->whereBelongsTo($this->santri[0])->firstOrFail();

        $response = $this->actingAs($this->tutor)->get(route('bbo.santri', $report));

        $response->assertSuccessful();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_cetak_sekelas_menghasilkan_satu_berkas(): void
    {
        $lembar = $this->siapkanLembarLengkap();

        $response = $this->actingAs($this->tutor)->get(route('bbo.rombel', $lembar));

        $response->assertSuccessful();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_cetak_sekelas_ditolak_bila_belum_ada_santri(): void
    {
        $lembar = $this->lembar();

        $this->actingAs($this->tutor)
            ->get(route('bbo.rombel', $lembar))
            ->assertNotFound();
    }

    public function test_guru_lain_tidak_bisa_mencetak_lembar_bukan_miliknya(): void
    {
        $lembar = $this->siapkanLembarLengkap();

        $this->actingAs(User::factory()->create(['role' => 'tutor']))
            ->get(route('bbo.rombel', $lembar))
            ->assertForbidden();
    }

    public function test_super_admin_boleh_mencetak_lembar_siapa_pun(): void
    {
        $lembar = $this->siapkanLembarLengkap();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('bbo.rombel', $lembar))
            ->assertSuccessful();
    }

    public function test_tamu_tidak_bisa_mencetak(): void
    {
        $lembar = $this->siapkanLembarLengkap();

        $this->get(route('bbo.rombel', $lembar))->assertRedirect();
    }

    /**
     * Peran staf yang dititipi menu BBO harus bisa mencetaknya juga — percuma
     * lembarnya terlihat di panel kalau tombol Cetak menjawab 403.
     */
    public function test_peran_staf_bermenu_bbo_boleh_mencetak(): void
    {
        $lembar = $this->siapkanLembarLengkap();

        $role = Role::create([
            'key' => 'kesiswaan',
            'name' => 'Kesiswaan',
            'panel' => 'admin',
        ]);
        $role->syncPermissions([BboActivityResource::getSlug()]);

        $this->actingAs(User::factory()->create(['role' => 'kesiswaan']))
            ->get(route('bbo.rombel', $lembar))
            ->assertSuccessful();
    }

    public function test_peran_staf_tanpa_menu_bbo_tetap_ditolak(): void
    {
        $lembar = $this->siapkanLembarLengkap();

        $role = Role::create([
            'key' => 'bendahara',
            'name' => 'Bendahara',
            'panel' => 'admin',
        ]);
        $role->syncPermissions(['bills']);

        $this->actingAs(User::factory()->create(['role' => 'bendahara']))
            ->get(route('bbo.rombel', $lembar))
            ->assertForbidden();
    }

    // -------------------------------------------------- CATATAN ORTU

    public function test_catatan_ortu_tersimpan_terpisah_per_pembiasaan(): void
    {
        $lembar = $this->lembar();
        $lembar->prepareReports();

        $report = $lembar->reports()->first();

        $report->update([
            'status' => 'sudah',
            'done_on' => '2026-09-03',
            'note_sholat' => 'Sudah tertib, sesekali diingatkan',
            'note_tahsin' => 'Lancar Juz 1',
            'note_adab' => 'Masih perlu dibiasakan adab makan',
            'note_learning' => 'Latihan halaman 24 selesai',
            'suggestion' => 'Mohon tambahan latihan menulis',
        ]);

        $report->refresh();

        $this->assertSame('Lancar Juz 1', $report->note_tahsin);
        $this->assertSame('Mohon tambahan latihan menulis', $report->suggestion);
        $this->assertSame('2026-09-03', $report->done_on->toDateString());
        $this->assertSame(1, $lembar->submittedCount());
    }
}
