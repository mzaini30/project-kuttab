<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\FeeType;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Bangun 1 kampus, 1 tutor, 1 siswa (student) yang terdaftar pada 1 jadwal.
     *
     * @return array{0: Student, 1: Schedule, 2: User}
     */
    private function makeStudentInSchedule(): array
    {
        $campus = Campus::create(['name' => 'Rumah Belajar Test']);
        $tutor = User::factory()->create(['role' => 'tutor']);
        $student = Student::create([
            'campus_id' => $campus->id,
            'name' => 'Siswa Test',
            'gender' => 'L',
            'grade_level' => 3,
            'status' => 'active',
        ]);
        $subject = Subject::create(['name' => 'Matematika']);
        $schedule = Schedule::create([
            'subject_id' => $subject->id,
            'tutor_id' => $tutor->id,
            'campus_id' => $campus->id,
            'title' => 'Perkalian',
            'type' => 'offline',
            'start_time' => now()->addDay(),
        ]);
        $schedule->students()->attach($student->id);

        return [$student, $schedule, $tutor];
    }

    public function test_login_returns_token(): void
    {
        User::factory()->create([
            'email' => 'ortu@test.com',
            'password' => bcrypt('rahasia123'),
            'role' => 'parent',
        ]);

        $this->postJson('/api/login', ['email' => 'ortu@test.com', 'password' => 'rahasia123'])
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure(['data' => ['user', 'token', 'token_type']]);
    }

    public function test_login_with_wrong_password_fails(): void
    {
        User::factory()->create(['email' => 'a@test.com', 'password' => bcrypt('correct')]);

        $this->postJson('/api/login', ['email' => 'a@test.com', 'password' => 'salah'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_profile_requires_auth(): void
    {
        $this->getJson('/api/profile')->assertStatus(401);
    }

    public function test_parent_profile_includes_children(): void
    {
        [$student] = $this->makeStudentInSchedule();
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($student->id);

        Sanctum::actingAs($parent);

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.role', 'parent')
            ->assertJsonPath('data.children.0.id', $student->id);
    }

    public function test_parent_sees_only_their_childrens_schedules(): void
    {
        [$student, $schedule] = $this->makeStudentInSchedule();
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($student->id);

        [, $otherSchedule] = $this->makeStudentInSchedule();

        Sanctum::actingAs($parent);

        $response = $this->getJson('/api/schedules')->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->all();

        $this->assertContains($schedule->id, $ids);
        $this->assertNotContains($otherSchedule->id, $ids);
    }

    public function test_parent_can_submit_attendance_for_child_with_photo(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        [$student, $schedule] = $this->makeStudentInSchedule();
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($student->id);

        Sanctum::actingAs($parent);

        $response = $this->postJson('/api/attendances', [
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'status' => 'present',
            'notes' => 'Hadir dan aktif.',
            'attachment' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $response->assertStatus(201)->assertJsonPath('data.status', 'present');
        $this->assertNotNull($response->json('data.attachment_url'));
        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'submitted_by' => $parent->id,
        ]);
    }

    public function test_parent_cannot_submit_attendance_for_non_child(): void
    {
        [$student, $schedule] = $this->makeStudentInSchedule();
        $parent = User::factory()->create(['role' => 'parent']); // tidak punya anak

        Sanctum::actingAs($parent);

        $this->postJson('/api/attendances', [
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'status' => 'present',
        ])->assertStatus(403);
    }

    public function test_cannot_submit_attendance_if_not_enrolled(): void
    {
        [, $schedule] = $this->makeStudentInSchedule();
        $campus = Campus::first();
        $otherStudent = Student::create([
            'campus_id' => $campus->id,
            'name' => 'Bukan Peserta',
            'gender' => 'P',
            'grade_level' => 2,
            'status' => 'active',
        ]);
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($otherStudent->id);

        Sanctum::actingAs($parent);

        $this->postJson('/api/attendances', [
            'schedule_id' => $schedule->id,
            'student_id' => $otherStudent->id,
            'status' => 'present',
        ])->assertStatus(422);
    }

    public function test_parent_can_list_children(): void
    {
        [$student] = $this->makeStudentInSchedule();
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($student->id);

        Sanctum::actingAs($parent);

        $this->getJson('/api/children')
            ->assertOk()
            ->assertJsonPath('data.0.id', $student->id)
            ->assertJsonPath('data.0.grade_label', 'Kelas 3 SD');
    }

    public function test_parent_can_view_child_spp(): void
    {
        [$student] = $this->makeStudentInSchedule();
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($student->id);
        $feeType = FeeType::create(['name' => 'SPP Bulanan', 'is_recurring' => true]);
        $student->bills()->create([
            'fee_type_id' => $feeType->id,
            'period_month' => 1, 'period_year' => 2026, 'amount' => 150000, 'status' => 'unpaid',
        ]);

        Sanctum::actingAs($parent);

        $this->getJson("/api/students/{$student->id}/spp")
            ->assertOk()
            ->assertJsonPath('data.unpaid_count', 1);
    }

    public function test_parent_cannot_view_other_childs_spp(): void
    {
        [$student] = $this->makeStudentInSchedule();
        $parent = User::factory()->create(['role' => 'parent']); // bukan orang tua student

        Sanctum::actingAs($parent);

        $this->getJson("/api/students/{$student->id}/spp")->assertStatus(403);
    }

    public function test_parent_can_view_child_report_cards(): void
    {
        [$student] = $this->makeStudentInSchedule();
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($student->id);
        $report = $student->reportCards()->create([
            'semester' => 1, 'academic_year' => '2025/2026',
        ]);
        $report->grades()->create(['subject_id' => Subject::first()->id, 'score' => 90]);

        Sanctum::actingAs($parent);

        $this->getJson("/api/students/{$student->id}/report-cards")
            ->assertOk()
            ->assertJsonPath('data.0.average_score', 90);
    }

    public function test_tutor_can_read_only_the_student_they_teach(): void
    {
        [$student, , $tutor] = $this->makeStudentInSchedule();
        Sanctum::actingAs($tutor);
        foreach (['spp', 'report-cards', 'attendances'] as $endpoint) {
            $this->getJson("/api/students/{$student->id}/{$endpoint}")->assertOk();
        }
    }
}
