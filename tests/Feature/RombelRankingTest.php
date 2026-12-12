<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\Subject;
use App\Services\RombelRanker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RombelRankingTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2025/2026';

    private Campus $campus;

    private Subject $mtk;

    private Subject $ipa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->mtk = Subject::create(['name' => 'Matematika']);
        $this->ipa = Subject::create(['name' => 'IPA']);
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
     * Buat rapot semester + dua nilai (mtk, ipa) untuk seorang santri.
     */
    private function makeReport(Student $student, float $mtk, float $ipa): ReportCard
    {
        $card = ReportCard::create([
            'student_id' => $student->id,
            'type' => 'semester',
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        Grade::create(['report_card_id' => $card->id, 'subject_id' => $this->mtk->id, 'score' => $mtk]);
        Grade::create(['report_card_id' => $card->id, 'subject_id' => $this->ipa->id, 'score' => $ipa]);

        return $card;
    }

    public function test_rombel_name_mengikuti_level(): void
    {
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'paralel' => 'Alif',
            'code' => '1A',
        ]);

        // Nama rombel selalu = level + paralel, tanpa kode (hook Rombel::saving).
        $this->assertSame('Awwal Alif', $rombel->name);
    }

    public function test_ranking_orders_by_average_and_links_rombel(): void
    {
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal', 'paralel' => 'Alif', 'code' => '1A',
        ]);

        $andi = $this->makeStudent('Andi');   // rata-rata 90
        $budi = $this->makeStudent('Budi');   // rata-rata 80
        $caca = $this->makeStudent('Caca');   // rata-rata 95 (tertinggi)

        $cardAndi = $this->makeReport($andi, 90, 90);
        $cardBudi = $this->makeReport($budi, 80, 80);
        $cardCaca = $this->makeReport($caca, 100, 90);

        $rombel->students()->attach([$andi->id, $budi->id, $caca->id]);

        $ranked = app(RombelRanker::class)->rankRombel($rombel, semester: 1);

        $this->assertSame(3, $ranked);
        $this->assertSame(1, $cardCaca->refresh()->rank);
        $this->assertSame(2, $cardAndi->refresh()->rank);
        $this->assertSame(3, $cardBudi->refresh()->rank);
        $this->assertSame($rombel->id, $cardAndi->rombel_id);
    }

    public function test_tied_averages_share_rank_and_next_skips(): void
    {
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal', 'paralel' => 'Alif', 'code' => '1A',
        ]);

        $a = $this->makeStudent('A');   // 90
        $b = $this->makeStudent('B');   // 85 (seri)
        $c = $this->makeStudent('C');   // 85 (seri)
        $d = $this->makeStudent('D');   // 70

        $cardA = $this->makeReport($a, 90, 90);
        $cardB = $this->makeReport($b, 85, 85);
        $cardC = $this->makeReport($c, 85, 85);
        $cardD = $this->makeReport($d, 70, 70);

        $rombel->students()->attach([$a->id, $b->id, $c->id, $d->id]);

        app(RombelRanker::class)->rankRombel($rombel, semester: 1);

        $this->assertSame(1, $cardA->refresh()->rank);
        $this->assertSame(2, $cardB->refresh()->rank);
        $this->assertSame(2, $cardC->refresh()->rank);
        // Seri di peringkat 2 (dua santri) → peringkat berikutnya lompat ke 4.
        $this->assertSame(4, $cardD->refresh()->rank);
    }

    public function test_reports_without_grades_are_skipped(): void
    {
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal', 'paralel' => 'Alif', 'code' => '1A',
        ]);

        $withGrades = $this->makeStudent('Punya Nilai');
        $noGrades = $this->makeStudent('Tanpa Nilai');

        $cardWith = $this->makeReport($withGrades, 88, 88);
        $cardEmpty = ReportCard::create([
            'student_id' => $noGrades->id,
            'type' => 'semester', 'semester' => 1, 'academic_year' => self::YEAR,
        ]);

        $rombel->students()->attach([$withGrades->id, $noGrades->id]);

        $ranked = app(RombelRanker::class)->rankRombel($rombel, semester: 1);

        $this->assertSame(1, $ranked);
        $this->assertSame(1, $cardWith->refresh()->rank);
        $this->assertNull($cardEmpty->refresh()->rank);
    }
}
