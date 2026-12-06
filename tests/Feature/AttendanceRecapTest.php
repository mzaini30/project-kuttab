<?php

namespace Tests\Feature;

use App\Filament\Pages\DaftarHadir;
use App\Filament\Widgets\StatsOverview;
use App\Models\Campus;
use App\Models\JournalEntry;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\Student;
use App\Models\StudentPermit;
use App\Models\Subject;
use App\Models\User;
use App\Services\AttendanceRecap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Penurunan kehadiran per pertemuan menjadi kehadiran per hari — matriks
 * daftar hadir, cetakannya, dan rekap ketidakhadiran pada rapot.
 */
class AttendanceRecapTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2026/2027';

    private Campus $campus;

    private User $tutor;

    private Rombel $rombel;

    /** @var array<int, Student> */
    private array $students = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->tutor = User::factory()->create(['role' => 'tutor']);

        $this->rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'code' => '1A',
        ]);

        foreach (['Ahmad', 'Bilal', 'Chalid'] as $nama) {
            $student = Student::create([
                'campus_id' => $this->campus->id,
                'name' => $nama,
                'gender' => 'L',
                'grade_level' => 1,
                'status' => 'active',
            ]);
            $this->rombel->students()->attach($student->id);
            $this->students[] = $student;
        }
    }

    /**
     * Lembar nilai satu mapel untuk rombel ini.
     */
    private function makeSheet(string $mapel): ScoreSheet
    {
        return ScoreSheet::create([
            'rombel_id' => $this->rombel->id,
            'subject_id' => Subject::create(['name' => $mapel])->id,
            'tutor_id' => $this->tutor->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
    }

    /**
     * Satu pertemuan berpresensi.
     *
     * @param  array<int, string>  $absen  [student_id => status]
     */
    private function makeEntry(ScoreSheet $sheet, int $no, string $date, array $absen = [], bool $recorded = true): JournalEntry
    {
        $entry = $sheet->journalEntries()->create([
            'meeting_no' => $no,
            'held_on' => $date,
            'attendance_recorded_at' => $recorded ? now() : null,
        ]);

        foreach ($absen as $studentId => $status) {
            $entry->absences()->create(['student_id' => $studentId, 'status' => $status]);
        }

        return $entry;
    }

    private function recapForMonth(string $month = '2026-08'): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();

        return app(AttendanceRecap::class)->forRombel($this->rombel, $start, $start->copy()->endOfMonth());
    }

    // ----------------------------------------------------------- PENURUNAN

    public function test_absen_di_seluruh_pertemuan_dihitung_sehari_penuh(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');
        $adab = $this->makeSheet('Adab');

        $this->makeEntry($kisah, 1, '2026-08-03', [$a->id => 'sakit']);
        $this->makeEntry($adab, 1, '2026-08-03', [$a->id => 'sakit']);

        $recap = $this->recapForMonth();

        $this->assertSame('sakit', $recap['status'][$a->id]['2026-08-03']);
        $this->assertArrayNotHasKey('2026-08-03', $recap['partial'][$a->id]);
        $this->assertSame(1, $recap['totals'][$a->id]['sakit']);
    }

    public function test_absen_sebagian_tidak_dihitung_sebagai_hari(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');
        $adab = $this->makeSheet('Adab');

        // Bolos mapel pertama, hadir di mapel kedua pada hari yang sama.
        $this->makeEntry($kisah, 1, '2026-08-03', [$a->id => 'alpha']);
        $this->makeEntry($adab, 1, '2026-08-03');

        $recap = $this->recapForMonth();

        $this->assertSame('alpha', $recap['status'][$a->id]['2026-08-03']);
        $this->assertTrue($recap['partial'][$a->id]['2026-08-03']);

        // Inilah keputusannya: sebagian tidak menambah hitungan hari.
        $this->assertSame(0, $recap['totals'][$a->id]['alpha']);
        $this->assertSame(1, $recap['totals'][$a->id]['sebagian']);
    }

    public function test_status_bercampur_dimenangkan_yang_paling_berat(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');
        $adab = $this->makeSheet('Adab');

        $this->makeEntry($kisah, 1, '2026-08-03', [$a->id => 'sakit']);
        $this->makeEntry($adab, 1, '2026-08-03', [$a->id => 'alpha']);

        $recap = $this->recapForMonth();

        $this->assertSame('alpha', $recap['status'][$a->id]['2026-08-03']);
        $this->assertSame(1, $recap['totals'][$a->id]['alpha']);
        $this->assertSame(0, $recap['totals'][$a->id]['sakit']);
    }

    public function test_pertemuan_belum_dipresensi_diabaikan_seluruhnya(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');

        // Pertemuan ada, tanggalnya ada, tapi presensi belum ditandai.
        $this->makeEntry($kisah, 1, '2026-08-03', [$a->id => 'alpha'], recorded: false);

        $recap = $this->recapForMonth();

        $this->assertSame([], $recap['dates']);
        $this->assertArrayNotHasKey('2026-08-03', $recap['status'][$a->id]);
        $this->assertSame(0, $recap['totals'][$a->id]['alpha']);
    }

    public function test_santri_tanpa_catatan_absen_dianggap_hadir(): void
    {
        $kisah = $this->makeSheet('Kisah');
        $this->makeEntry($kisah, 1, '2026-08-03', [$this->students[0]->id => 'izin']);

        $recap = $this->recapForMonth();

        $this->assertSame('hadir', $recap['status'][$this->students[1]->id]['2026-08-03']);
        $this->assertSame(0, $recap['totals'][$this->students[1]->id]['izin']);
    }

    public function test_rombel_lain_tidak_ikut_terhitung(): void
    {
        $lain = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Tsaani',
            'code' => '2A',
        ]);

        $sheetLain = ScoreSheet::create([
            'rombel_id' => $lain->id,
            'subject_id' => Subject::create(['name' => 'Lain'])->id,
            'tutor_id' => $this->tutor->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        $this->makeEntry($sheetLain, 1, '2026-08-03', [$this->students[0]->id => 'alpha']);

        $this->assertSame([], $this->recapForMonth()['dates']);
    }

    public function test_lambang_matriks(): void
    {
        $this->assertSame('', AttendanceRecap::symbol(null));
        $this->assertSame('·', AttendanceRecap::symbol(AttendanceRecap::PRESENT));
        $this->assertSame('S', AttendanceRecap::symbol('sakit'));
        $this->assertSame('a', AttendanceRecap::symbol('alpha', partial: true));
    }

    // -------------------------------------------------------------- SEMESTER

    public function test_rentang_semester_mengikuti_tahun_ajaran(): void
    {
        $service = app(AttendanceRecap::class);

        [$from, $to] = $service->semesterRange(1, '2026/2027');
        $this->assertSame('2026-07-01', $from->toDateString());
        $this->assertSame('2026-12-31', $to->toDateString());

        [$from, $to] = $service->semesterRange(2, '2026/2027');
        $this->assertSame('2027-01-01', $from->toDateString());
        $this->assertSame('2027-06-30', $to->toDateString());
    }

    public function test_rekap_ketidakhadiran_mengisi_rapot(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');
        $adab = $this->makeSheet('Adab');

        // Dua hari penuh sakit.
        foreach (['2026-08-03', '2026-09-07'] as $i => $tanggal) {
            $this->makeEntry($kisah, $i + 1, $tanggal, [$a->id => 'sakit']);
            $this->makeEntry($adab, $i + 1, $tanggal, [$a->id => 'sakit']);
        }

        // Satu hari alpha penuh.
        $this->makeEntry($kisah, 3, '2026-10-05', [$a->id => 'alpha']);

        // Satu hari sebagian — tidak boleh ikut terhitung.
        $this->makeEntry($kisah, 4, '2026-11-02', [$a->id => 'alpha']);
        $this->makeEntry($adab, 4, '2026-11-02');

        $card = ReportCard::create([
            'student_id' => $a->id,
            'rombel_id' => $this->rombel->id,
            'type' => 'semester',
            'semester' => 1,
            'academic_year' => self::YEAR,
            'sick_days' => 99,
        ]);

        $filled = app(AttendanceRecap::class)->fillReportCards([$card]);

        $this->assertSame(1, $filled);

        $card->refresh();
        $this->assertSame(2, $card->sick_days);
        $this->assertSame(0, $card->permit_days);
        $this->assertSame(1, $card->absent_days);
    }

    public function test_rapot_tanpa_rombel_dilewati(): void
    {
        $card = ReportCard::create([
            'student_id' => $this->students[0]->id,
            'type' => 'semester',
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        $this->assertSame(0, app(AttendanceRecap::class)->fillReportCards([$card]));
    }

    public function test_pertemuan_pada_hari_terakhir_rentang_ikut_terhitung(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');

        // 31 Desember 2026 adalah hari terakhir semester ganjil. Kolom date
        // disimpan lengkap dengan jam, jadi batas rentang mudah meleset.
        $this->makeEntry($kisah, 1, '2026-12-31', [$a->id => 'alpha']);

        $card = ReportCard::create([
            'student_id' => $a->id,
            'rombel_id' => $this->rombel->id,
            'type' => 'semester',
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        app(AttendanceRecap::class)->fillReportCards([$card]);

        $this->assertSame(1, $card->refresh()->absent_days);
    }

    public function test_rekap_semester_tidak_mengambil_semester_lain(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');

        // Januari 2027 = semester genap, di luar rentang semester ganjil.
        $this->makeEntry($kisah, 1, '2027-01-11', [$a->id => 'alpha']);

        $card = ReportCard::create([
            'student_id' => $a->id,
            'rombel_id' => $this->rombel->id,
            'type' => 'semester',
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        app(AttendanceRecap::class)->fillReportCards([$card]);

        $this->assertSame(0, $card->refresh()->absent_days);
    }

    // -------------------------------------------------------------- HALAMAN

    public function test_halaman_daftar_hadir_menampilkan_matriks(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');
        $this->makeEntry($kisah, 1, '2026-08-03', [$a->id => 'sakit']);

        Livewire::actingAs($this->tutor)
            ->test(DaftarHadir::class)
            ->set('data.rombel_id', $this->rombel->id)
            ->set('data.month', '2026-08')
            ->assertSuccessful()
            ->assertSee('Ahmad')
            ->assertSee('Agustus 2026');
    }

    public function test_guru_hanya_melihat_rombel_yang_diampu(): void
    {
        $this->makeSheet('Kisah');

        $lain = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Tsaani',
            'code' => '2A',
        ]);

        $page = Livewire::actingAs($this->tutor)->test(DaftarHadir::class)->instance();
        $options = $page->rombelOptions();

        $this->assertArrayHasKey($this->rombel->id, $options->all());
        $this->assertArrayNotHasKey($lain->id, $options->all());
    }

    public function test_input_daftar_hadir_semester_dikelompokkan_per_rombel_dan_tersimpan_ke_rapot(): void
    {
        $this->rombel->update(['homeroom_teacher_id' => $this->tutor->id]);

        $rombel2 = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Tsaani',
            'code' => '2A',
            'homeroom_teacher_id' => $this->tutor->id,
        ]);
        $santriRombel2 = Student::create([
            'campus_id' => $this->campus->id,
            'name' => 'Daud',
            'gender' => 'L',
            'grade_level' => 2,
            'status' => 'active',
        ]);
        $rombel2->students()->attach($santriRombel2->id, ['roll_number' => 1]);

        // Daftar rombel tampil di navbar kiri; konten tengah hanya memuat 1 rombel aktif
        // (tidak menumpuk semua rombel) dan input memakai type="tel".
        Livewire::actingAs($this->tutor)
            ->test(DaftarHadir::class)
            ->set('data.semester', 1)
            ->call('loadAbsensi')
            ->assertSee($this->rombel->name)
            ->assertSee($rombel2->name)
            ->assertSee('Ahmad')
            ->assertSee('Bilal')
            ->assertSee('Chalid')
            ->assertDontSee('Daud')
            ->assertSeeHtml('type="tel"')
            ->assertSeeHtml('data-absen-col="sick_days"')
            ->assertDontSeeHtml('type="number"')
            ->set("absensi.{$this->rombel->id}.{$this->students[0]->id}", [
                'sick_days' => 2,
                'permit_days' => 1,
                'absent_days' => 3,
            ])
            ->call('simpanAbsensi', $this->rombel->id)
            ->assertHasNoErrors()
            // Pindah ke rombel kedua lewat navbar kiri.
            ->call('pilihRombel', $rombel2->id)
            ->assertSee('Daud')
            ->assertDontSee('Ahmad');

        $card = ReportCard::query()
            ->where('student_id', $this->students[0]->id)
            ->where('type', 'semester')
            ->where('semester', 1)
            ->where('academic_year', self::YEAR)
            ->firstOrFail();

        $this->assertSame(2, $card->sick_days);
        $this->assertSame(1, $card->permit_days);
        $this->assertSame(3, $card->absent_days);
        $this->assertSame($this->rombel->id, $card->rombel_id);
    }

    public function test_hitung_dari_jurnal_mengisi_form_semester(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');
        $this->makeEntry($kisah, 1, '2026-08-03', [$a->id => 'sakit']);
        $this->makeEntry($kisah, 2, '2026-08-04', [$a->id => 'izin']);
        $this->makeEntry($kisah, 3, '2026-08-05', [$a->id => 'alpha']);

        Livewire::actingAs($this->tutor)
            ->test(DaftarHadir::class)
            ->set('data.semester', 1)
            ->call('hitungDariJurnal', $this->rombel->id)
            ->assertSet("absensi.{$this->rombel->id}.{$a->id}.sick_days", 1)
            ->assertSet("absensi.{$this->rombel->id}.{$a->id}.permit_days", 1)
            ->assertSet("absensi.{$this->rombel->id}.{$a->id}.absent_days", 1);
    }

    public function test_guru_tidak_bisa_simpan_daftar_hadir_rombel_lain(): void
    {
        $guruLain = User::factory()->create(['role' => 'tutor']);

        Livewire::actingAs($guruLain)
            ->test(DaftarHadir::class)
            ->set("absensi.{$this->rombel->id}.{$this->students[0]->id}", [
                'sick_days' => 5,
                'permit_days' => 0,
                'absent_days' => 0,
            ])
            ->call('simpanAbsensi', $this->rombel->id);

        $this->assertDatabaseCount('report_cards', 0);
    }

    // ----------------------------------------------------------------- CETAK

    public function test_daftar_hadir_bisa_dicetak_oleh_pengampunya(): void
    {
        $kisah = $this->makeSheet('Kisah');
        $this->makeEntry($kisah, 1, '2026-08-03', [$this->students[0]->id => 'izin']);

        $response = $this->actingAs($this->tutor)
            ->get(route('daftar-hadir.cetak', [$this->rombel, 'bulan' => '2026-08']));

        $response->assertSuccessful();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_cetak_ditolak_untuk_guru_yang_tidak_mengampu(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'tutor']))
            ->get(route('daftar-hadir.cetak', $this->rombel))
            ->assertForbidden();
    }

    public function test_bulan_tidak_wajar_jatuh_ke_bulan_berjalan(): void
    {
        $this->makeSheet('Kisah');

        $this->actingAs($this->tutor)
            ->get(route('daftar-hadir.cetak', [$this->rombel, 'bulan' => 'bukan-tanggal']))
            ->assertSuccessful();
    }

    // ------------------------------------------------------- SURAT IZIN

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePermit(Student $student, string $from, string $to, array $overrides = []): StudentPermit
    {
        return StudentPermit::create(array_merge([
            'student_id' => $student->id,
            'type' => 'sakit',
            'start_date' => $from,
            'end_date' => $to,
            'reason' => 'Demam',
            'status' => 'disetujui',
        ], $overrides));
    }

    public function test_izin_disetujui_mengisi_hari_yang_belum_dicatat_guru(): void
    {
        $a = $this->students[0];
        $this->makeSheet('Kisah');

        // 12–14 Agustus 2026 = Rabu–Jumat, tidak ada pertemuan tercatat.
        $this->makePermit($a, '2026-08-12', '2026-08-14');

        $recap = $this->recapForMonth();

        $this->assertSame('sakit', $recap['status'][$a->id]['2026-08-12']);
        $this->assertSame('sakit', $recap['status'][$a->id]['2026-08-14']);
        $this->assertSame(3, $recap['totals'][$a->id]['sakit']);

        // Tanggalnya ikut jadi kolom matriks, supaya angka rapot dan cetakan seiring.
        $this->assertSame(['2026-08-12', '2026-08-13', '2026-08-14'], $recap['dates']);
    }

    public function test_catatan_guru_menang_atas_surat_izin(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');

        // Gurunya menandai alpha di hari yang sama dengan surat izin sakit.
        $this->makeEntry($kisah, 1, '2026-08-12', [$a->id => 'alpha']);
        $this->makePermit($a, '2026-08-12', '2026-08-12');

        $recap = $this->recapForMonth();

        $this->assertSame('alpha', $recap['status'][$a->id]['2026-08-12']);
        $this->assertSame(1, $recap['totals'][$a->id]['alpha']);
        $this->assertSame(0, $recap['totals'][$a->id]['sakit']);
    }

    public function test_izin_tidak_menimpa_hari_yang_gurunya_menandai_hadir(): void
    {
        $a = $this->students[0];
        $kisah = $this->makeSheet('Kisah');

        // Presensi terisi tanpa baris absen untuk $a — berarti dia hadir,
        // barangkali izinnya batal dipakai.
        $this->makeEntry($kisah, 1, '2026-08-12');
        $this->makePermit($a, '2026-08-12', '2026-08-12');

        $recap = $this->recapForMonth();

        $this->assertSame(AttendanceRecap::PRESENT, $recap['status'][$a->id]['2026-08-12']);
        $this->assertSame(0, $recap['totals'][$a->id]['sakit']);
    }

    public function test_akhir_pekan_dalam_rentang_izin_tidak_dihitung(): void
    {
        $a = $this->students[0];
        $this->makeSheet('Kisah');

        // 7–10 Agustus = Jumat, Sabtu, Ahad, Senin. Hanya Jumat & Senin hari kerja.
        $this->makePermit($a, '2026-08-07', '2026-08-10');

        $recap = $this->recapForMonth();

        $this->assertSame(['2026-08-07', '2026-08-10'], $recap['dates']);
        $this->assertSame(2, $recap['totals'][$a->id]['sakit']);
        $this->assertArrayNotHasKey('2026-08-08', $recap['status'][$a->id]);
    }

    public function test_izin_belum_disetujui_atau_ditolak_diabaikan(): void
    {
        $a = $this->students[0];
        $this->makeSheet('Kisah');

        $this->makePermit($a, '2026-08-12', '2026-08-12', ['status' => 'diajukan']);
        $this->makePermit($a, '2026-08-13', '2026-08-13', ['status' => 'ditolak']);

        $recap = $this->recapForMonth();

        $this->assertSame([], $recap['dates']);
        $this->assertSame(0, $recap['totals'][$a->id]['sakit']);
    }

    public function test_izin_dipotong_pada_batas_periode(): void
    {
        $a = $this->students[0];
        $this->makeSheet('Kisah');

        // Menyeberang dari Juli ke Agustus; hanya bagian Agustus yang dihitung.
        $this->makePermit($a, '2026-07-29', '2026-08-04', ['type' => 'izin']);

        $recap = $this->recapForMonth();

        $this->assertSame(['2026-08-03', '2026-08-04'], $recap['dates']);
        $this->assertSame(2, $recap['totals'][$a->id]['izin']);
    }

    public function test_izin_hanya_berlaku_bagi_santri_pemiliknya(): void
    {
        [$a, $b] = $this->students;
        $this->makeSheet('Kisah');

        $this->makePermit($a, '2026-08-12', '2026-08-12');

        $recap = $this->recapForMonth();

        $this->assertSame(1, $recap['totals'][$a->id]['sakit']);
        $this->assertSame(0, $recap['totals'][$b->id]['sakit']);
        $this->assertArrayNotHasKey('2026-08-12', $recap['status'][$b->id]);
    }

    public function test_izin_terhitung_pada_rekap_rapot(): void
    {
        $a = $this->students[0];
        $this->makeSheet('Kisah');

        $this->makePermit($a, '2026-08-12', '2026-08-14', ['type' => 'izin']);

        $card = ReportCard::create([
            'student_id' => $a->id,
            'rombel_id' => $this->rombel->id,
            'type' => 'semester',
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        app(AttendanceRecap::class)->fillReportCards([$card]);

        $this->assertSame(3, $card->fresh()->permit_days);
    }

    // ------------------------------------- KEHADIRAN DI WIDGET DASHBOARD

    private function kehadiranSantriDiDashboard(): ?float
    {
        $method = new \ReflectionMethod(StatsOverview::class, 'hitungKehadiranSantri');
        $method->setAccessible(true);

        return $method->invoke(new StatsOverview);
    }

    /**
     * Penyebutnya hanya menghitung pertemuan yang lembarnya terikat rombel,
     * jadi pembilangnya harus dibatasi persis sama. Ketidakhadiran pada lembar
     * tanpa rombel — mis. kegiatan lintas kelas — tidak boleh ikut dikurangkan
     * dari kursi yang tidak pernah menghitungnya.
     */
    public function test_kehadiran_dashboard_tidak_mengurangi_absen_lembar_tanpa_rombel(): void
    {
        $hariIni = now()->toDateString();

        // 1 pertemuan × 3 santri = 3 kursi, 1 di antaranya tidak hadir.
        $this->makeEntry($this->makeSheet('Tahsin'), 1, $hariIni, [
            $this->students[0]->id => 'sakit',
        ]);

        // Lembar tanpa rombel: kursinya tidak pernah dihitung, jadi
        // ketidakhadirannya juga tidak boleh mengurangi apa pun.
        $lintasKelas = ScoreSheet::create([
            'rombel_id' => null,
            'subject_id' => Subject::create(['name' => 'Mabit'])->id,
            'tutor_id' => $this->tutor->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        $this->makeEntry($lintasKelas, 1, $hariIni, [
            $this->students[1]->id => 'alpha',
            $this->students[2]->id => 'alpha',
        ]);

        $this->assertEqualsWithDelta(2 / 3, $this->kehadiranSantriDiDashboard(), 0.0001);
    }

    public function test_kehadiran_dashboard_kosong_bila_belum_ada_presensi(): void
    {
        $this->assertNull($this->kehadiranSantriDiDashboard());
    }
}
