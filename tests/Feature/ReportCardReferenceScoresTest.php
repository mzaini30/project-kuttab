<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\ScoreSheetStudent;
use App\Models\Student;
use App\Models\Subject;
use App\Services\RombelRanker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Nilai di /admin/report-cards berpatokan pada lembar Olah Nilai Mapel
 * (score_sheets): kolom rata-rata & jumlah nilai, dan peringkat rombel,
 * memakai nilai lembar; nilai rapot (grades) hanya fallback.
 */
class ReportCardReferenceScoresTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2025/2026';

    private Campus $campus;

    private Subject $mtk;

    private Subject $kisah;

    private Rombel $rombel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->mtk = Subject::create(['name' => 'Matematika']);
        $this->kisah = Subject::create(['name' => 'Kisah']);

        $this->rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'paralel' => 'Alif',
            'code' => '1A',
        ]);
    }

    private function makeStudent(string $name): Student
    {
        $student = Student::create([
            'campus_id' => $this->campus->id,
            'name' => $name,
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);

        $this->rombel->students()->attach($student->id, ['roll_number' => $this->rombel->students()->count() + 1]);

        return $student;
    }

    private function makeCard(Student $student, string $type = 'semester'): ReportCard
    {
        return ReportCard::create([
            'student_id' => $student->id,
            'rombel_id' => $this->rombel->id,
            'type' => $type,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
    }

    private function makeSheet(?Subject $subject = null): ScoreSheet
    {
        return ScoreSheet::create([
            'rombel_id' => $this->rombel->id,
            'subject_id' => ($subject ?? $this->mtk)->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
    }

    private function addSheetRow(ScoreSheet $sheet, Student $student, ?float $mid, ?float $report): void
    {
        $data = [
            'score_sheet_id' => $sheet->id,
            'student_id' => $student->id,
            'mid_score' => $mid,
        ];

        if ($report !== null) {
            // Rata-rata sikap + NAK dibuat sama dengan $report supaya
            // report_score (55/45) tepat menghasilkan $report.
            $third = $report / 3;
            $data['attitude_meetings'] = [['d' => $third, 't' => $third, 'a' => $third]];
            $data['academic_override'] = $report;
        }

        ScoreSheetStudent::create($data);
    }

    public function test_sheets_preferred_over_grades(): void
    {
        $student = $this->makeStudent('Andi');
        $card = $this->makeCard($student, 'semester');
        Grade::create(['report_card_id' => $card->id, 'subject_id' => $this->mtk->id, 'score' => 70]);
        $this->addSheetRow($this->makeSheet(), $student, null, 90.5);

        $this->assertSame(90.5, $card->fresh()->referenceScores()->first()['score']);
        $this->assertSame(90.5, $card->fresh()->reference_average);
        $this->assertSame(1, $card->fresh()->reference_count);
    }

    public function test_grades_fallback_when_sheet_empty(): void
    {
        $student = $this->makeStudent('Budi');
        $card = $this->makeCard($student, 'semester');
        Grade::create(['report_card_id' => $card->id, 'subject_id' => $this->mtk->id, 'score' => 70]);
        Grade::create(['report_card_id' => $card->id, 'subject_id' => $this->kisah->id, 'score' => 80]);
        // Lembar ada tapi baris santri kosong.
        $this->makeSheet();

        $card = $card->fresh();
        $this->assertSame(75.0, $card->reference_average);
        $this->assertSame(2, $card->reference_count);
        $this->assertSame(['rapot', 'rapot'], $card->referenceScores()->pluck('source')->all());
    }

    public function test_mid_cards_use_mid_score(): void
    {
        $student = $this->makeStudent('Caca');
        $card = $this->makeCard($student, 'mid');
        Grade::create(['report_card_id' => $card->id, 'subject_id' => $this->mtk->id, 'score' => 50]);
        $this->addSheetRow($this->makeSheet(), $student, 88, 95);

        $this->assertSame(88.0, $card->fresh()->reference_average);
    }

    private function findRow(array $midRows, string $label): array
    {
        foreach ($midRows as $rowsInCat) {
            foreach ($rowsInCat as $row) {
                if ($row['label'] === $label) {
                    return $row;
                }
            }
        }

        $this->fail("Baris '{$label}' tidak ditemukan di midRows.");
    }

    public function test_mid_rows_overlay_sheet_values(): void
    {
        $student = $this->makeStudent('Andi');
        $card = $this->makeCard($student, 'semester');
        Grade::create(['report_card_id' => $card->id, 'subject_id' => $this->mtk->id, 'score' => 70, 'note' => 'lama']);
        $sheet = $this->makeSheet();
        $this->addSheetRow($sheet, $student, null, 90.5);
        $sheet->rows->first()->update(['description' => 'desk lembar']);

        $row = $this->findRow($card->fresh()->midRows(), 'Matematika');

        $this->assertSame(90.5, $row['grade']->score);
        $this->assertSame('desk lembar', $row['grade']->note);
    }

    public function test_mid_rows_sheet_only_subject_without_grade(): void
    {
        $student = $this->makeStudent('Budi');
        $card = $this->makeCard($student, 'semester');
        $sheet = $this->makeSheet($this->kisah);
        $this->addSheetRow($sheet, $student, null, 85);

        $row = $this->findRow($card->fresh()->midRows(), 'Kisah');

        $this->assertNotNull($row['grade']);
        $this->assertSame(85.0, $row['grade']->score);
    }

    public function test_mid_rows_mid_card_uses_mid_score(): void
    {
        $student = $this->makeStudent('Caca');
        $card = $this->makeCard($student, 'mid');
        Grade::create(['report_card_id' => $card->id, 'subject_id' => $this->mtk->id, 'score' => 50]);
        $sheet = $this->makeSheet();
        $this->addSheetRow($sheet, $student, 88, 95);

        $this->assertSame(88.0, $this->findRow($card->fresh()->midRows(), 'Matematika')['grade']->score);
    }

    public function test_ranks_use_sheet_values(): void
    {
        $andi = $this->makeStudent('Andi');
        $budi = $this->makeStudent('Budi');

        // Nilai rapot (grades) berbalik arah dari lembar.
        $cardAndi = $this->makeCard($andi, 'mid');
        $cardBudi = $this->makeCard($budi, 'mid');
        Grade::create(['report_card_id' => $cardAndi->id, 'subject_id' => $this->mtk->id, 'score' => 40]);
        Grade::create(['report_card_id' => $cardBudi->id, 'subject_id' => $this->mtk->id, 'score' => 60]);
        $sheet = $this->makeSheet($this->kisah);
        $this->addSheetRow($sheet, $andi, 70, null);
        $this->addSheetRow($sheet, $budi, 90, null);

        (new RombelRanker)->rankRombel($this->rombel, 1, 'mid');

        $this->assertSame(2, $cardAndi->fresh()->rank);
        $this->assertSame(1, $cardBudi->fresh()->rank);
    }
}
