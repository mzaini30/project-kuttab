<?php

namespace Tests\Feature;

use App\Filament\Resources\MaterialResource\Pages\CreateMaterial;
use App\Models\Campus;
use App\Models\Material;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class SecureUploadsTest extends TestCase
{
    use RefreshDatabase;

    private function upload(UploadedFile $file): Testable
    {
        Filament::setCurrentPanel(Filament::getPanel('guru'));
        $tutor = User::factory()->create(['role' => 'tutor']);

        return Livewire::actingAs($tutor)->test(CreateMaterial::class)->fillForm([
            'title' => 'Materi', 'subject_id' => Subject::create(['name' => 'Mapel'])->id,
            'tutor_id' => $tutor->id, 'content_type' => 'file', 'file_path' => $file,
        ])->call('create');
    }

    public function test_php_extension_is_rejected_even_when_contents_are_plain_text(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->upload(UploadedFile::fake()->createWithContent('notes.php', 'Harmless audit marker'))
            ->assertHasFormErrors(['file_path']);
        $this->assertSame(0, Material::count());
    }

    public function test_allowed_material_is_stored_privately(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->upload(UploadedFile::fake()->createWithContent('notes.txt', 'Catatan pelajaran'))
            ->assertHasNoFormErrors();
        $path = Material::firstOrFail()->file_path;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_attendance_photo_requires_a_valid_unexpired_signature(): void
    {
        Storage::fake('local');
        $campus = Campus::create(['name' => 'Kampus']);
        $student = Student::create([
            'campus_id' => $campus->id, 'name' => 'Santri', 'gender' => 'L', 'grade_level' => 1, 'status' => 'active',
        ]);
        $tutor = User::factory()->create(['role' => 'tutor']);
        $schedule = Schedule::create([
            'subject_id' => Subject::create(['name' => 'Mapel'])->id, 'tutor_id' => $tutor->id,
            'campus_id' => $campus->id, 'type' => 'offline', 'start_time' => now(),
        ]);
        $schedule->students()->attach($student);
        $parent = User::factory()->create(['role' => 'parent']);
        $parent->children()->attach($student);
        $token = $parent->createToken('phone')->plainTextToken;
        $response = $this->withToken($token)->postJson('/api/attendances', [
            'schedule_id' => $schedule->id, 'student_id' => $student->id, 'status' => 'present',
            'attachment' => UploadedFile::fake()->image('photo.jpg'),
        ])->assertCreated();
        $url = $response->json('data.attachment_url');
        $this->get('/attachments/attendances/'.$response->json('data.id'))->assertForbidden();
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->travel(6)->minutes();
        $this->get($url)->assertForbidden();
    }

    public function test_upload_extension_is_derived_from_contents(): void
    {
        Storage::fake('local');
        $this->upload(UploadedFile::fake()->image('photo.jpeg'))->assertHasNoFormErrors();
        $this->assertStringEndsWith('.jpg', Material::firstOrFail()->file_path);
    }

    public function test_private_file_route_is_signed_and_separate_from_public_storage(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('materials/lesson.txt', 'Private lesson');
        $unsigned = route('storage.local', ['path' => 'materials/lesson.txt']);
        $this->assertStringContainsString('/private-storage/', $unsigned);
        $this->get($unsigned)->assertForbidden();
        $signed = URL::temporarySignedRoute(
            'storage.local', now()->addMinutes(5), ['path' => 'materials/lesson.txt'], absolute: false
        );
        $this->get($signed)->assertOk()->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; sandbox");
        $this->travel(6)->minutes();
        $this->get($signed)->assertForbidden();
    }

    public function test_forged_private_path_cannot_be_saved_or_used_to_issue_a_url(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('materials/another-user.txt', 'Private lesson');
        Filament::setCurrentPanel(Filament::getPanel('guru'));
        $tutor = User::factory()->create(['role' => 'tutor']);
        $form = Livewire::actingAs($tutor)->test(CreateMaterial::class)->fillForm([
            'title' => 'Forged', 'subject_id' => Subject::create(['name' => 'Mapel'])->id,
            'tutor_id' => $tutor->id, 'content_type' => 'file',
        ])->set('data.file_path', ['forged' => 'materials/another-user.txt']);
        $form->call('getFormUploadedFiles', 'data.file_path')->assertHasErrors(['data.file_path']);
        $form->call('create')->assertHasFormErrors(['file_path']);
        $this->assertSame(0, Material::count());
    }
}
