<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\ReportCard;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Regresi: unique index `report_cards` harus menyertakan kolom `type`.
 *
 * Sisa index lama (student_id, semester, academic_year) pernah tertinggal di
 * produksi dan membuat satu santri tidak bisa punya rapot MID sekaligus
 * Semester pada periode yang sama.
 */
class ReportCardPeriodTest extends TestCase
{
    use RefreshDatabase;

    public function test_santri_bisa_punya_rapot_mid_dan_semester_pada_periode_sama(): void
    {
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $student = Student::create([
            'campus_id' => $campus->id,
            'name' => 'Santri Uji',
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);

        $period = [
            'student_id' => $student->id,
            'semester' => 1,
            'academic_year' => '2025/2026',
        ];

        ReportCard::create($period + ['type' => 'mid']);
        ReportCard::create($period + ['type' => 'semester']);

        $this->assertSame(2, ReportCard::where($period)->count());
    }

    public function test_index_unik_lama_tanpa_kolom_type_sudah_tidak_ada(): void
    {
        $names = array_map(
            fn (array $index): string => $index['name'],
            Schema::getIndexes('report_cards')
        );

        $this->assertNotContains('report_cards_student_id_semester_academic_year_unique', $names);
        $this->assertContains('report_cards_unique', $names);
    }
}
