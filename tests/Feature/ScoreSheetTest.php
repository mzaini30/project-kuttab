<?php

namespace Tests\Feature;

use App\Filament\Resources\ScoreSheetResource\Pages\CreateScoreSheet;
use App\Filament\Resources\ScoreSheetResource\Pages\EditScoreSheet;
use App\Filament\Resources\ScoreSheetResource\RelationManagers\RowsRelationManager;
use App\Models\Campus;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\ScoreSheetStudent;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\ScoreSheetPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Perhitungan lembar Olah Nilai Mapel diverifikasi terhadap angka nyata pada
 * berkas "0_Olah Nilai Mapel KISAH.xlsx" (santri "Abdurrahman Rafi").
 */
class ScoreSheetTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2025/2026';

    private Campus $campus;

    private Subject $subject;

    private User $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->subject = Subject::create(['name' => 'Kisah']);
        $this->tutor = User::create([
            'name' => 'Murni Astuti',
            'email' => 'murni@homeschooling.test',
            'password' => bcrypt('password'),
            'role' => 'tutor',
        ]);
    }

    private function makeStudent(string $name): Student
    {
        return Student::create([
            'campus_id' => $this->campus->id,
            'name' => $name,
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);
    }

    /**
     * @param  array<int, string>  $names
     */
    private function makeRombel(array $names): Rombel
    {
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'code' => '1A',
        ]);

        foreach ($names as $name) {
            $rombel->students()->attach($this->makeStudent($name)->id);
        }

        return $rombel;
    }

    private function makeSheet(?Rombel $rombel = null): ScoreSheet
    {
        return ScoreSheet::create([
            'rombel_id' => $rombel?->id,
            'subject_id' => $this->subject->id,
            'tutor_id' => $this->tutor->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
    }

    /**
     * Baris nilai sesuai data "Abdurrahman Rafi" pada berkas Excel.
     */
    private function makeRafiRow(ScoreSheet $sheet, Student $student): ScoreSheetStudent
    {
        return $sheet->rows()->create([
            'student_id' => $student->id,
            'attitude_meetings' => [
                ['d' => 30, 't' => 25, 'a' => 30],   // 85
                ['d' => 25, 't' => 30, 'a' => 20],   // 75
                ['d' => 30, 't' => 20, 'a' => 20],   // 70
                ['d' => 25, 't' => 25, 'a' => 30],   // 80
                ['d' => 30, 't' => 25, 'a' => 30],   // 85
            ],
            'attitude_mid' => ['d' => 30, 't' => 30, 'j' => 30],        // 90
            'attitude_semester' => ['d' => 30, 't' => 30, 'j' => 30],   // 90
            'assignments' => [['score' => 100], ['score' => 60]],       // NTH 80
            'quizzes' => [['score' => 80], ['score' => 100], ['score' => 90]], // NUH 90
            'mid_score' => 95,
            'semester_score' => 93,
        ]);
    }

    public function test_menghitung_nilai_sesuai_rumus_excel(): void
    {
        $sheet = $this->makeSheet();
        $row = $this->makeRafiRow($sheet, $this->makeStudent('Abdurrahman Rafi'));

        $this->assertSame([85.0, 75.0, 70.0, 80.0, 85.0], $row->attitude_meeting_totals);
        $this->assertSame(90.0, $row->attitude_mid_total);
        $this->assertSame(90.0, $row->attitude_semester_total);

        // AVERAGE(85, 75, 70, 80, 85, 90, 90) = 82.142857...
        $this->assertEqualsWithDelta(82.1429, $row->attitude_average, 0.001);
        $this->assertSame(80.0, $row->assignment_average);
        $this->assertSame(90.0, $row->quiz_average);

        // NAK = 80·30% + 90·20% + 95·20% + 93·30% = 88.9
        $this->assertEqualsWithDelta(88.9, $row->academic_final, 0.001);
        $this->assertSame('Sangat Baik', $row->academic_predikat);

        // Nilai rapot = 82.142857·55% + 88.9·45% = 85.1836
        $this->assertEqualsWithDelta(85.18, $row->report_score, 0.01);
        $this->assertSame('Baik', $row->report_predikat);
    }

    public function test_nilai_perbaikan_menimpa_hasil_hitung(): void
    {
        $sheet = $this->makeSheet();
        $row = $this->makeRafiRow($sheet, $this->makeStudent('Abdurrahman Rafi'));

        $row->update(['academic_override' => 95]);

        $this->assertSame(95.0, $row->fresh()->academic_final);
    }

    public function test_baris_kosong_belum_menghasilkan_nilai(): void
    {
        $sheet = $this->makeSheet();
        $row = $sheet->rows()->create(['student_id' => $this->makeStudent('Santri Baru')->id]);

        $this->assertNull($row->attitude_average);
        $this->assertNull($row->academic_final);
        $this->assertNull($row->report_score);
        $this->assertNull($row->report_predikat);
    }

    public function test_menarik_santri_dari_rombel(): void
    {
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'code' => '1A',
        ]);
        $rombel->students()->attach([
            $this->makeStudent('Santri A')->id,
            $this->makeStudent('Santri B')->id,
        ]);

        $sheet = $this->makeSheet($rombel);

        $this->assertSame(2, $sheet->syncStudentsFromRombel());
        // Pemanggilan kedua tidak menduplikasi baris.
        $this->assertSame(0, $sheet->fresh()->syncStudentsFromRombel());
        $this->assertSame(2, $sheet->rows()->count());
    }

    public function test_menyalin_nilai_ke_rapot_akademik(): void
    {
        $sheet = $this->makeSheet();
        $student = $this->makeStudent('Abdurrahman Rafi');
        $row = $this->makeRafiRow($sheet, $student);
        $row->update(['description' => 'Pemahaman baik.']);

        // Santri tanpa nilai harus dilewati.
        $sheet->rows()->create(['student_id' => $this->makeStudent('Santri Kosong')->id]);

        $this->assertSame(1, app(ScoreSheetPublisher::class)->publish($sheet->fresh()));

        $card = ReportCard::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('semester', $card->type);
        $this->assertSame(self::YEAR, $card->academic_year);

        $grade = Grade::where('report_card_id', $card->id)
            ->where('subject_id', $this->subject->id)
            ->firstOrFail();

        $this->assertSame(85, $grade->score);
        $this->assertSame('Pemahaman baik.', $grade->note);
    }

    public function test_menyalin_nilai_mid_ke_rapot_mid_tanpa_rumus(): void
    {
        $sheet = $this->makeSheet();
        $student = $this->makeStudent('Abdurrahman Rafi');
        $this->makeRafiRow($sheet, $student)->update(['description' => 'Pemahaman baik.']);

        // Santri tanpa nilai MID dilewati walau nilai lain terisi.
        $sheet->rows()->create([
            'student_id' => $this->makeStudent('Tanpa MID')->id,
            'semester_score' => 90,
        ]);

        $this->assertSame(1, app(ScoreSheetPublisher::class)->publish($sheet->fresh(), 'mid'));

        $card = ReportCard::where('student_id', $student->id)->firstOrFail();
        $this->assertSame('mid', $card->type);

        $grade = $card->grades()->where('subject_id', $this->subject->id)->firstOrFail();
        $this->assertSame(95, $grade->score);
        $this->assertNull($grade->note);

        // Rapot semester tidak tersentuh.
        $this->assertFalse(ReportCard::where('type', 'semester')->exists());
    }

    public function test_rapot_mid_memakai_susunan_mapel_tetap(): void
    {
        $card = ReportCard::create([
            'student_id' => $this->makeStudent('Abdurrahman Rafi')->id,
            'type' => 'mid',
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
        $card->grades()->create(['subject_id' => $this->subject->id, 'score' => 95]);
        $card->grades()->create(['subject_id' => Subject::create(['name' => 'Matematika'])->id, 'score' => 80]);

        $rows = $card->midRows();

        $this->assertSame(['Muatan Khusus', 'Tsaqofah', 'Murofaqot'], array_keys($rows));
        $this->assertSame(["Syu'abul Iman", 'Adab'], array_column($rows['Muatan Khusus'], 'label'));
        $this->assertSame(['Kisah', "Hadits dan Do'a", 'Fiqih', 'Bahasa Arab/Kitabah'], array_column($rows['Tsaqofah'], 'label'));
        $this->assertSame(['Calis', 'Berhitung', 'Kreatifitas'], array_column($rows['Murofaqot'], 'label'));

        $this->assertSame(95, $rows['Tsaqofah'][0]['grade']->score);
        // Berhitung memakai nilai Matematika bila mapel Berhitung belum bernilai.
        $this->assertSame(80, $rows['Murofaqot'][1]['grade']->score);
        $this->assertNull($rows['Muatan Khusus'][0]['grade']);

        $html = view('raport.mid', ['report' => $card, 'tahsin' => null, 'tahfidz' => null])->render();
        $this->assertStringContainsString('Kreatifitas', $html);
        // Nilai Qur'an tidak lagi tampil di rapot angka (ikut template 2A_cetak angka).
        $this->assertStringNotContainsString('Tahfidz', $html);
        $this->assertStringContainsString('95,00', $html);
    }

    public function test_menyalin_ulang_menimpa_nilai_lama_tanpa_duplikat(): void
    {
        $sheet = $this->makeSheet();
        $student = $this->makeStudent('Abdurrahman Rafi');
        $this->makeRafiRow($sheet, $student);

        $publisher = app(ScoreSheetPublisher::class);
        $publisher->publish($sheet->fresh());
        $publisher->publish($sheet->fresh());

        $this->assertSame(1, ReportCard::where('student_id', $student->id)->count());
        $this->assertSame(1, Grade::count());
    }

    public function test_guru_bisa_membuka_menu_olah_nilai(): void
    {
        $this->actingAs($this->tutor);

        $this->get('/guru/score-sheets')->assertSuccessful();
    }

    public function test_halaman_isi_nilai_dan_form_penilaian_tampil(): void
    {
        $sheet = $this->makeSheet();
        $row = $this->makeRafiRow($sheet, $this->makeStudent('Abdurrahman Rafi'));

        $this->actingAs($this->tutor)
            ->get("/guru/score-sheets/{$sheet->id}/edit")
            ->assertSuccessful();

        // Form modal "Isi Nilai" berisi ringkasan perhitungan langsung.
        Livewire::test(RowsRelationManager::class, [
            'ownerRecord' => $sheet,
            'pageClass' => EditScoreSheet::class,
        ])
            ->mountTableAction('edit', $row)
            ->assertSuccessful()
            ->assertSee('Nilai Akhir Akademik');
    }

    public function test_membuat_lembar_langsung_menarik_seluruh_santri_rombel(): void
    {
        $rombel = $this->makeRombel(['Santri A', 'Santri B', 'Santri C']);

        $this->actingAs($this->tutor);

        Livewire::test(CreateScoreSheet::class)
            ->fillForm([
                'subject_id' => $this->subject->id,
                'rombel_id' => $rombel->id,
                'semester' => 1,
                'academic_year' => self::YEAR,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $sheet = ScoreSheet::where('rombel_id', $rombel->id)->firstOrFail();

        // Tanpa memilih santri satu per satu.
        $this->assertSame(3, $sheet->rows()->count());
    }

    public function test_menyimpan_lembar_menarik_santri_baru_rombel(): void
    {
        $rombel = $this->makeRombel(['Santri A']);
        $sheet = $this->makeSheet($rombel);
        $sheet->syncStudentsFromRombel();

        // Santri baru masuk rombel setelah lembar dibuat.
        $rombel->students()->attach($this->makeStudent('Santri Baru')->id);

        $this->actingAs($this->tutor);

        Livewire::test(EditScoreSheet::class, ['record' => $sheet->getKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(2, $sheet->rows()->count());
    }

    public function test_tahun_ajaran_default_mengikuti_tahun_ajaran_berjalan(): void
    {
        // 30 Juli 2026 berada di tahun ajaran 2026/2027.
        $this->travelTo(now()->setDate(2026, 7, 30));
        $this->assertSame('2026/2027', ScoreSheet::currentAcademicYear());

        // Sebelum Juli masih tahun ajaran sebelumnya.
        $this->travelTo(now()->setDate(2026, 6, 30));
        $this->assertSame('2025/2026', ScoreSheet::currentAcademicYear());

        $this->travelBack();
    }

    public function test_aspek_sikap_harian_bernilai_awal_tiga_puluh(): void
    {
        // Tiap aspek sudah 30 sejak pertemuan ditambahkan, tanpa guru mengisi.
        foreach (['d' => 'Kedisiplinan (D)', 't' => 'Ketertiban (T)', 'a' => 'Keaktifan (A)'] as $key => $label) {
            $this->assertSame(30, RowsRelationManager::dailyAspect($key, $label)->getDefaultState());
        }

        // Pertemuan dengan nilai default penuh = 90 (30 + 30 + 30).
        $sheet = $this->makeSheet();
        $row = $sheet->rows()->create([
            'student_id' => $this->makeStudent('Santri A')->id,
            'attitude_meetings' => [array_map(
                fn (string $key): int => RowsRelationManager::dailyAspect($key, $key)->getDefaultState(),
                ['d' => 'd', 't' => 't', 'a' => 'a'],
            )],
        ]);

        $this->assertSame(90.0, $row->attitude_average);
    }

    public function test_form_edit_nilai_menampilkan_nama_santri_bukan_nomor(): void
    {
        $rombel = $this->makeRombel(['Santri A', 'Santri B']);
        $sheet = $this->makeSheet($rombel);
        $sheet->syncStudentsFromRombel();

        $row = $sheet->rows()->with('student')->firstOrFail();

        $manager = Livewire::actingAs($this->tutor)
            ->test(RowsRelationManager::class, [
                'ownerRecord' => $sheet,
                'pageClass' => EditScoreSheet::class,
            ])
            ->instance();

        // Saat mengubah, santri baris itu wajib ada di daftar pilihan —
        // tanpa itu Filament hanya menampilkan angka ID.
        $options = $manager->studentOptions($row);
        $this->assertArrayHasKey($row->student_id, $options);
        $this->assertSame($row->student->name, $options[$row->student_id]);

        // Saat menambah, santri yang sudah punya baris tidak ditawarkan lagi.
        $this->assertArrayNotHasKey($row->student_id, $manager->studentOptions());

        // Judul modal juga memakai nama, bukan label umum.
        $this->assertSame(
            $row->student->name,
            $manager->getTable()->getRecordTitle($row),
        );
    }

    public function test_tanggal_penilaian_tersimpan_dan_tampil_di_rekap(): void
    {
        $sheet = $this->makeSheet();
        $this->makeRafiRow($sheet, $this->makeStudent('Abdurrahman Rafi'));

        $sheet->update([
            'meeting_dates' => [['date' => '2026-08-03'], ['date' => '2026-08-10']],
            'assignment_dates' => [['date' => '2026-08-17']],
        ]);

        // Nama bulan mengikuti locale Carbon yang dikunci ke bahasa Indonesia.
        $this->assertSame('03 Agt 2026', $sheet->fresh()->dateLabel('meeting_dates', 0));
        $this->assertNull($sheet->dateLabel('meeting_dates', 5));

        $this->actingAs($this->tutor)
            ->get(route('olah-nilai.rekap', $sheet))
            ->assertSuccessful();
    }

    public function test_cetak_empat_lembar_sepadan_sheet_excel(): void
    {
        $sheet = $this->makeSheet();
        $this->makeRafiRow($sheet, $this->makeStudent('Abdurrahman Rafi'));

        $sheet->update([
            'meeting_dates' => [['date' => '2026-08-03']],
            'assignment_dates' => [['date' => '2026-08-10']],
            'quiz_dates' => [['date' => '2026-08-17']],
        ]);

        foreach ([
            'olah-nilai.sikap',
            'olah-nilai.akademik',
            'olah-nilai.rekap',
            'olah-nilai.raport',
        ] as $route) {
            $response = $this->actingAs($this->tutor)->get(route($route, $sheet));

            $response->assertSuccessful();
            $this->assertSame('application/pdf', $response->headers->get('content-type'));
        }
    }

    public function test_guru_lain_tidak_bisa_mencetak_lembar_bukan_miliknya(): void
    {
        $sheet = $this->makeSheet();

        $other = User::create([
            'name' => 'Guru Lain',
            'email' => 'lain@homeschooling.test',
            'password' => bcrypt('password'),
            'role' => 'tutor',
        ]);

        // Keempat cetakan sama-sama dilindungi.
        foreach (['olah-nilai.sikap', 'olah-nilai.akademik', 'olah-nilai.rekap', 'olah-nilai.raport'] as $route) {
            $this->actingAs($other)->get(route($route, $sheet))->assertForbidden();
            $this->actingAs($this->tutor)->get(route($route, $sheet))->assertSuccessful();
        }
    }
}
