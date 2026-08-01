<?php

namespace Tests\Feature;

use App\Filament\Resources\ScoreSheetResource\Pages\EditScoreSheet;
use App\Filament\Resources\ScoreSheetResource\RelationManagers\JournalRelationManager;
use App\Models\Campus;
use App\Models\JournalEntry;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Jurnal Pembelajaran Guru Mapel — materi, jenis penilaian, dan presensi
 * per pertemuan, plus cetakannya.
 */
class JournalTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2026/2027';

    private Campus $campus;

    private Subject $subject;

    private User $tutor;

    private int $rombelKe = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->subject = Subject::create(['name' => 'Kisah']);
        $this->tutor = User::factory()->create(['role' => 'tutor']);
    }

    private function makeSheet(int $jumlahSantri = 3, ?User $tutor = null): ScoreSheet
    {
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'code' => '1'.chr(65 + $this->rombelKe++),
        ]);

        $sheet = ScoreSheet::create([
            'rombel_id' => $rombel->id,
            'subject_id' => $this->subject->id,
            'tutor_id' => ($tutor ?? $this->tutor)->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        foreach (range(1, $jumlahSantri) as $i) {
            $student = Student::create([
                'campus_id' => $this->campus->id,
                'name' => "Santri {$i}",
                'gender' => 'L',
                'grade_level' => 1,
                'status' => 'active',
            ]);
            $rombel->students()->attach($student->id);
            $sheet->rows()->create(['student_id' => $student->id]);
        }

        return $sheet->refresh();
    }

    /** @return array<int, int> id santri, urut sesuai daftar hadir */
    private function studentIds(ScoreSheet $sheet): array
    {
        return $sheet->rombel->students()->pluck('students.id')->all();
    }

    // --------------------------------------------------------------- HALAMAN

    public function test_guru_bisa_membuka_layar_jurnal(): void
    {
        $sheet = $this->makeSheet();

        $this->actingAs($this->tutor)
            ->get(route('m.jurnal', $sheet))
            ->assertSuccessful()
            ->assertSee('Pertemuan 1')
            ->assertSee('Santri 1');
    }

    public function test_guru_lain_tidak_bisa_membuka_jurnal_orang(): void
    {
        $sheet = $this->makeSheet(1, User::factory()->create(['role' => 'tutor']));

        $this->actingAs($this->tutor)
            ->get(route('m.jurnal', $sheet))
            ->assertForbidden();
    }

    public function test_nomor_pertemuan_di_luar_jangkauan_dijepit(): void
    {
        $sheet = $this->makeSheet(1);

        // Parameter `ke` berbasis nol, sama seperti pemilih pertemuan nilai.
        $this->actingAs($this->tutor)
            ->get(route('m.jurnal', $sheet).'?ke=999')
            ->assertSuccessful()
            ->assertSee('Pertemuan '.ScoreSheet::JOURNAL_MEETINGS);
    }

    // ---------------------------------------------------------------- SIMPAN

    public function test_menyimpan_jurnal_beserta_ketidakhadiran(): void
    {
        $sheet = $this->makeSheet();
        [$a, $b, $c] = $this->studentIds($sheet);

        $this->actingAs($this->tutor)
            ->post(route('m.jurnal.simpan', $sheet), [
                'pertemuan' => 1,
                'tanggal' => '2026-08-03',
                'materi' => 'Kisah Nabi Ibrahim',
                'jenis' => ['tugas', 'ulangan'],
                'presensi' => 1,
                'absen' => [$a => 'sakit', $b => 'hadir', $c => 'alpha'],
            ])
            ->assertRedirect();

        $entry = $sheet->journalEntries()->with('absences.student')->firstWhere('meeting_no', 1);

        $this->assertNotNull($entry);
        $this->assertSame('Kisah Nabi Ibrahim', $entry->topic);
        $this->assertSame('2026-08-03', $entry->held_on->toDateString());
        $this->assertSame(['tugas', 'ulangan'], $entry->assessment_types);
        $this->assertTrue($entry->attendanceRecorded());

        // Hanya yang tidak hadir yang tersimpan.
        $this->assertSame(2, $entry->absences->count());
        $this->assertSame('sakit', $entry->absences->firstWhere('student_id', $a)->status);
        $this->assertSame('alpha', $entry->absences->firstWhere('student_id', $c)->status);
        $this->assertNull($entry->absences->firstWhere('student_id', $b));
    }

    public function test_mengubah_status_kembali_hadir_menghapus_barisnya(): void
    {
        $sheet = $this->makeSheet();
        [$a, $b] = $this->studentIds($sheet);

        $kirim = fn (array $absen) => $this->actingAs($this->tutor)
            ->post(route('m.jurnal.simpan', $sheet), [
                'pertemuan' => 1,
                'presensi' => 1,
                'absen' => $absen,
            ]);

        $kirim([$a => 'alpha', $b => 'izin'])->assertRedirect();
        $this->assertSame(2, $sheet->journalEntries()->firstWhere('meeting_no', 1)->absences()->count());

        // Guru meralat: si A ternyata hadir.
        $kirim([$a => 'hadir', $b => 'izin'])->assertRedirect();

        $entry = $sheet->journalEntries()->with('absences')->firstWhere('meeting_no', 1);
        $this->assertSame(1, $entry->absences->count());
        $this->assertSame($b, $entry->absences->first()->student_id);
    }

    public function test_semua_hadir_berbeda_dari_belum_dipresensi(): void
    {
        $sheet = $this->makeSheet(2);
        [$a, $b] = $this->studentIds($sheet);

        // Pertemuan 1: presensi diisi, tidak ada yang absen.
        $this->actingAs($this->tutor)->post(route('m.jurnal.simpan', $sheet), [
            'pertemuan' => 1,
            'presensi' => 1,
            'absen' => [$a => 'hadir', $b => 'hadir'],
        ]);

        // Pertemuan 2: hanya materi, layar presensi tidak ikut terkirim.
        $this->actingAs($this->tutor)->post(route('m.jurnal.simpan', $sheet), [
            'pertemuan' => 2,
            'materi' => 'Lanjutan',
        ]);

        $semuaHadir = $sheet->journalEntries()->firstWhere('meeting_no', 1);
        $belumDiisi = $sheet->journalEntries()->firstWhere('meeting_no', 2);

        $this->assertTrue($semuaHadir->attendanceRecorded());
        $this->assertSame('', $semuaHadir->absence_label);

        $this->assertFalse($belumDiisi->attendanceRecorded());
        $this->assertNull($belumDiisi->absence_label);
    }

    public function test_kiriman_ulang_dari_antrian_luring_tidak_menggandakan(): void
    {
        $sheet = $this->makeSheet(2);
        [$a] = $this->studentIds($sheet);

        $payload = [
            'pertemuan' => 1,
            'tanggal' => '2026-08-03',
            'materi' => 'Kisah Nabi Ibrahim',
            'presensi' => 1,
            'absen' => [$a => 'sakit'],
        ];

        // Antrian luring bisa mengirim formulir yang sama lebih dari sekali.
        $this->actingAs($this->tutor)->post(route('m.jurnal.simpan', $sheet), $payload);
        $entry = $sheet->journalEntries()->firstWhere('meeting_no', 1);
        $waktuPertama = $entry->attendance_recorded_at;

        $this->travel(5)->minutes();
        $this->actingAs($this->tutor)->post(route('m.jurnal.simpan', $sheet), $payload);

        $this->assertSame(1, $sheet->journalEntries()->count());
        $this->assertSame(1, $entry->absences()->count());

        // Waktu pencatatan pertama dipertahankan, tidak ikut bergeser.
        $this->assertEquals(
            $waktuPertama->timestamp,
            $sheet->journalEntries()->firstWhere('meeting_no', 1)->attendance_recorded_at->timestamp
        );
    }

    public function test_santri_di_luar_rombel_diabaikan(): void
    {
        $sheet = $this->makeSheet(1);
        $asing = Student::create([
            'campus_id' => $this->campus->id,
            'name' => 'Santri Kelas Lain',
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);

        $this->actingAs($this->tutor)->post(route('m.jurnal.simpan', $sheet), [
            'pertemuan' => 1,
            'presensi' => 1,
            'absen' => [$asing->id => 'alpha'],
        ]);

        $this->assertSame(0, $sheet->journalEntries()->firstWhere('meeting_no', 1)->absences()->count());
    }

    public function test_jenis_penilaian_asing_ditolak(): void
    {
        $sheet = $this->makeSheet(1);

        $this->actingAs($this->tutor)
            ->post(route('m.jurnal.simpan', $sheet), [
                'pertemuan' => 1,
                'jenis' => ['ngarang'],
            ])
            ->assertSessionHasErrors('jenis.0');
    }

    public function test_guru_lain_tidak_bisa_menyimpan_jurnal_orang(): void
    {
        $sheet = $this->makeSheet(1, User::factory()->create(['role' => 'tutor']));

        $this->actingAs($this->tutor)
            ->post(route('m.jurnal.simpan', $sheet), ['pertemuan' => 1])
            ->assertForbidden();

        $this->assertSame(0, $sheet->journalEntries()->count());
    }

    // ----------------------------------------------------------------- MODEL

    public function test_tanggal_jurnal_bisa_disalin_ke_lembar_nilai(): void
    {
        $sheet = $this->makeSheet(1);

        $sheet->journalEntries()->create(['meeting_no' => 1, 'held_on' => '2026-08-03']);
        $sheet->journalEntries()->create(['meeting_no' => 3, 'held_on' => '2026-08-17']);
        $sheet->journalEntries()->create(['meeting_no' => 2]);

        $this->assertSame(
            [1 => '2026-08-03', 3 => '2026-08-17'],
            JournalEntry::datesFor($sheet->refresh())
        );
    }

    // -------------------------------------------------------------- FILAMENT

    private function journalManager(ScoreSheet $sheet)
    {
        return Livewire::actingAs($this->tutor)->test(JournalRelationManager::class, [
            'ownerRecord' => $sheet,
            'pageClass' => EditScoreSheet::class,
        ]);
    }

    public function test_jurnal_tampil_di_portal_guru(): void
    {
        $sheet = $this->makeSheet(1);
        $sheet->journalEntries()->create([
            'meeting_no' => 1,
            'topic' => 'Kisah Nabi Ibrahim',
            'attendance_recorded_at' => now(),
        ]);

        $this->journalManager($sheet)
            ->assertSuccessful()
            ->assertSee('Kisah Nabi Ibrahim')
            // Presensi terisi tanpa yang absen harus terbaca tegas.
            ->assertSee('Semua hadir');
    }

    public function test_pertemuan_belum_dipresensi_ditandai_berbeda(): void
    {
        $sheet = $this->makeSheet(1);
        $sheet->journalEntries()->create(['meeting_no' => 1]);

        $this->journalManager($sheet)
            ->assertSuccessful()
            ->assertSee('Belum dipresensi');
    }

    public function test_menyiapkan_baris_pertemuan_tidak_menggandakan(): void
    {
        $sheet = $this->makeSheet(1);
        $sheet->journalEntries()->create(['meeting_no' => 3, 'topic' => 'Sudah diisi']);

        $this->journalManager($sheet)->callTableAction('siapkanPertemuan');

        $this->assertSame(ScoreSheet::JOURNAL_MEETINGS, $sheet->journalEntries()->count());
        $this->assertSame('Sudah diisi', $sheet->journalEntries()->firstWhere('meeting_no', 3)->topic);

        // Dijalankan lagi: tidak ada baris tambahan, isian lama utuh.
        $this->journalManager($sheet)->callTableAction('siapkanPertemuan');

        $this->assertSame(ScoreSheet::JOURNAL_MEETINGS, $sheet->journalEntries()->count());
        $this->assertSame('Sudah diisi', $sheet->journalEntries()->firstWhere('meeting_no', 3)->topic);
    }

    public function test_menyalin_tanggal_jurnal_ke_lembar_nilai(): void
    {
        $sheet = $this->makeSheet(1);
        $sheet->journalEntries()->create(['meeting_no' => 1, 'held_on' => '2026-08-03']);
        // Pertemuan 2 sengaja dilewati: tanggalnya belum diisi.
        $sheet->journalEntries()->create(['meeting_no' => 2]);
        $sheet->journalEntries()->create(['meeting_no' => 3, 'held_on' => '2026-08-17']);
        // Di luar jangkauan kolom sikap — tidak punya padanan, harus dilewati.
        $sheet->journalEntries()->create(['meeting_no' => 12, 'held_on' => '2026-10-05']);

        $this->journalManager($sheet)->callTableAction('salinTanggal');

        $sheet = $sheet->fresh();

        // Lubang tetap jadi slot kosong, bukan dirapatkan — kalau digeser,
        // tanggal pertemuan 3 akan mendarat di kolom sikap ke-2.
        $this->assertSame('03 Agt 2026', $sheet->dateLabel('meeting_dates', 0));
        $this->assertNull($sheet->dateLabel('meeting_dates', 1));
        $this->assertSame('17 Agt 2026', $sheet->dateLabel('meeting_dates', 2));
        $this->assertCount(3, $sheet->meeting_dates);
    }

    // ----------------------------------------------------------------- CETAK

    public function test_jurnal_bisa_dicetak_oleh_pengampunya(): void
    {
        $sheet = $this->makeSheet(2);
        [$a] = $this->studentIds($sheet);

        $entry = $sheet->journalEntries()->create([
            'meeting_no' => 1,
            'held_on' => '2026-08-03',
            'topic' => 'Kisah Nabi Ibrahim',
            'attendance_recorded_at' => now(),
        ]);
        $entry->absences()->create(['student_id' => $a, 'status' => 'sakit']);

        $response = $this->actingAs($this->tutor)->get(route('jurnal.cetak', $sheet));

        $response->assertSuccessful();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_cetak_jurnal_ditolak_untuk_guru_lain(): void
    {
        $sheet = $this->makeSheet(1, User::factory()->create(['role' => 'tutor']));

        $this->actingAs($this->tutor)
            ->get(route('jurnal.cetak', $sheet))
            ->assertForbidden();
    }
}
