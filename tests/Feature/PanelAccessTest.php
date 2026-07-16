<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_access_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)->get('/admin')->assertSuccessful();
    }

    public function test_tutor_can_access_guru_dashboard(): void
    {
        $tutor = User::factory()->create(['role' => 'tutor']);

        $this->actingAs($tutor)->get('/guru')->assertSuccessful();
    }

    public function test_parent_can_access_ortu_dashboard(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->actingAs($parent)->get('/ortu')->assertSuccessful();
    }

    public function test_tutor_cannot_access_admin_panel(): void
    {
        $tutor = User::factory()->create(['role' => 'tutor']);

        $this->actingAs($tutor)->get('/admin')->assertForbidden();
    }

    public function test_parent_cannot_access_guru_panel(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->actingAs($parent)->get('/guru')->assertForbidden();
    }

    public function test_guru_resource_pages_render(): void
    {
        $tutor = User::factory()->create(['role' => 'tutor']);

        $this->actingAs($tutor)->get('/guru/schedules')->assertSuccessful();
        $this->actingAs($tutor)->get('/guru/students')->assertSuccessful();
        $this->actingAs($tutor)->get('/guru/tahsin-reports')->assertSuccessful();
    }

    public function test_ortu_resource_pages_render(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->actingAs($parent)->get('/ortu/bills')->assertSuccessful();
        $this->actingAs($parent)->get('/ortu/schedules')->assertSuccessful();
        $this->actingAs($parent)->get('/ortu/report-cards')->assertSuccessful();
    }

    public function test_ortu_can_view_child_report_detail(): void
    {
        $campus = \App\Models\Campus::create(['name' => 'Kampus X']);
        $parent = User::factory()->create(['role' => 'parent']);
        $child = \App\Models\Student::create([
            'campus_id' => $campus->id, 'name' => 'Anak X',
            'gender' => 'L', 'grade_level' => 3, 'status' => 'active',
        ]);
        $parent->children()->attach($child->id);

        $subject = \App\Models\Subject::create(['name' => 'Matematika']);
        $report = \App\Models\ReportCard::create([
            'student_id' => $child->id, 'semester' => 1, 'academic_year' => '2025/2026',
        ]);
        $report->grades()->create(['subject_id' => $subject->id, 'score' => 90, 'note' => 'Baik']);

        $this->actingAs($parent)
            ->get("/ortu/report-cards/{$report->id}")
            ->assertSuccessful()
            ->assertSee('Matematika');
    }
}
