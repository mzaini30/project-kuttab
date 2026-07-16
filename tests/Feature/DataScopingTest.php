<?php

namespace Tests\Feature;

use App\Filament\Resources\BillResource;
use App\Filament\Resources\ReportCardResource;
use App\Filament\Resources\ScheduleResource;
use App\Filament\Resources\StudentResource;
use App\Models\Bill;
use App\Models\Campus;
use App\Models\FeeType;
use App\Models\ReportCard;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataScopingTest extends TestCase
{
    use RefreshDatabase;

    private function makeStudent(Campus $campus, string $name): Student
    {
        return Student::create([
            'campus_id' => $campus->id,
            'name' => $name,
            'gender' => 'L',
            'grade_level' => 3,
            'status' => 'active',
        ]);
    }

    public function test_guru_panel_scopes_schedules_to_own(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('guru'));

        $subject = Subject::create(['name' => 'Matematika']);
        $tutorA = User::factory()->create(['role' => 'tutor']);
        $tutorB = User::factory()->create(['role' => 'tutor']);

        $mine = Schedule::create([
            'subject_id' => $subject->id, 'tutor_id' => $tutorA->id,
            'type' => 'online', 'start_time' => now(), 'end_time' => now()->addHour(),
        ]);
        $other = Schedule::create([
            'subject_id' => $subject->id, 'tutor_id' => $tutorB->id,
            'type' => 'online', 'start_time' => now(), 'end_time' => now()->addHour(),
        ]);

        $this->actingAs($tutorA);
        $ids = ScheduleResource::getEloquentQuery()->pluck('id');

        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_guru_panel_scopes_students_to_taught(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('guru'));

        $campus = Campus::create(['name' => 'Kampus A']);
        $subject = Subject::create(['name' => 'IPA']);
        $tutor = User::factory()->create(['role' => 'tutor']);

        $taught = $this->makeStudent($campus, 'Anak Diampu');
        $notTaught = $this->makeStudent($campus, 'Anak Lain');

        $schedule = Schedule::create([
            'subject_id' => $subject->id, 'tutor_id' => $tutor->id,
            'type' => 'online', 'start_time' => now(), 'end_time' => now()->addHour(),
        ]);
        $schedule->students()->attach($taught->id);

        $this->actingAs($tutor);
        $ids = StudentResource::getEloquentQuery()->pluck('id');

        $this->assertTrue($ids->contains($taught->id));
        $this->assertFalse($ids->contains($notTaught->id));
    }

    public function test_ortu_panel_scopes_bills_to_children(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('ortu'));

        $campus = Campus::create(['name' => 'Kampus B']);
        $parent = User::factory()->create(['role' => 'parent']);
        $child = $this->makeStudent($campus, 'Anak Saya');
        $stranger = $this->makeStudent($campus, 'Anak Orang');
        $parent->children()->attach($child->id);

        $fee = FeeType::create(['name' => 'SPP Bulanan', 'is_recurring' => true]);
        $mine = Bill::create(['student_id' => $child->id, 'fee_type_id' => $fee->id, 'amount' => 1000, 'status' => 'unpaid']);
        $other = Bill::create(['student_id' => $stranger->id, 'fee_type_id' => $fee->id, 'amount' => 1000, 'status' => 'unpaid']);

        $this->actingAs($parent);
        $ids = BillResource::getEloquentQuery()->pluck('id');

        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_ortu_panel_scopes_report_cards_to_children(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('ortu'));

        $campus = Campus::create(['name' => 'Kampus C']);
        $parent = User::factory()->create(['role' => 'parent']);
        $child = $this->makeStudent($campus, 'Anak C');
        $stranger = $this->makeStudent($campus, 'Bukan Anak');
        $parent->children()->attach($child->id);

        $mine = ReportCard::create(['student_id' => $child->id, 'semester' => 1, 'academic_year' => '2025/2026']);
        $other = ReportCard::create(['student_id' => $stranger->id, 'semester' => 1, 'academic_year' => '2025/2026']);

        $this->actingAs($parent);
        $ids = ReportCardResource::getEloquentQuery()->pluck('id');

        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_ortu_panel_is_read_only(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('ortu'));

        $this->assertFalse(BillResource::canCreate());
        $this->assertFalse(ReportCardResource::canCreate());
    }

    public function test_admin_panel_not_scoped(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $subject = Subject::create(['name' => 'PAI']);
        $admin = User::factory()->create(['role' => 'super_admin']);
        $tutor = User::factory()->create(['role' => 'tutor']);
        Schedule::create([
            'subject_id' => $subject->id, 'tutor_id' => $tutor->id,
            'type' => 'online', 'start_time' => now(), 'end_time' => now()->addHour(),
        ]);

        $this->actingAs($admin);

        $this->assertSame(1, ScheduleResource::getEloquentQuery()->count());
        $this->assertTrue(BillResource::canCreate());
    }
}
