<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivatizeUploadsTest extends TestCase
{
    use RefreshDatabase;

    private function material(string $path = 'materials/old123.txt'): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Material::create([
            'title' => 'Materi', 'subject_id' => Subject::create(['name' => 'Mapel'])->id,
            'tutor_id' => User::factory()->create(['role' => 'tutor'])->id,
            'content_type' => 'file', 'file_path' => $path,
        ]);
    }

    public function test_preview_keeps_public_source_and_apply_moves_and_verifies_it(): void
    {
        $this->material();
        Storage::disk('public')->put('materials/old123.txt', 'lesson');
        $this->artisan('security:privatize-uploads')->assertSuccessful();
        Storage::disk('public')->assertExists('materials/old123.txt');
        Storage::disk('local')->assertMissing('materials/old123.txt');
        $this->artisan('security:privatize-uploads --apply')->assertSuccessful();
        Storage::disk('public')->assertMissing('materials/old123.txt');
        $this->assertSame('lesson', Storage::disk('local')->get('materials/old123.txt'));
        $this->artisan('security:privatize-uploads --apply')->assertSuccessful();
    }

    public function test_different_existing_private_file_does_not_destroy_either_copy(): void
    {
        $this->material();
        Storage::disk('public')->put('materials/old123.txt', 'original');
        Storage::disk('local')->put('materials/old123.txt', 'different');
        $this->artisan('security:privatize-uploads --apply')->assertFailed();
        $this->assertSame('original', Storage::disk('public')->get('materials/old123.txt'));
        $this->assertSame('different', Storage::disk('local')->get('materials/old123.txt'));
    }

    public function test_untrusted_model_path_cannot_escape_storage(): void
    {
        $this->material('../outside.txt');
        $this->artisan('security:privatize-uploads --apply')->assertFailed();
    }
}
