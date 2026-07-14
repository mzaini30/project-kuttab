<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function adminUser(): User
    {
        return User::factory()->create([
            'role' => 'super_admin',
        ]);
    }

    /** @dataProvider resourcePages */
    public function test_resource_pages_render(string $path): void
    {
        $this->actingAs($this->adminUser())
            ->get($path)
            ->assertSuccessful();
    }

    public static function resourcePages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'users index' => ['/admin/users'],
            'users create' => ['/admin/users/create'],
            'subjects index' => ['/admin/subjects'],
            'subjects create' => ['/admin/subjects/create'],
            'materials index' => ['/admin/materials'],
            'materials create' => ['/admin/materials/create'],
            'schedules index' => ['/admin/schedules'],
            'schedules create' => ['/admin/schedules/create'],
            'campuses index' => ['/admin/campuses'],
            'campuses create' => ['/admin/campuses/create'],
            'students index' => ['/admin/students'],
            'students create' => ['/admin/students/create'],
            'spp index' => ['/admin/spp-payments'],
            'spp create' => ['/admin/spp-payments/create'],
            'facilities index' => ['/admin/facilities'],
            'facilities create' => ['/admin/facilities/create'],
            'report-cards index' => ['/admin/report-cards'],
            'report-cards create' => ['/admin/report-cards/create'],
        ];
    }

    public function test_non_staff_cannot_access_panel(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->actingAs($parent)
            ->get('/admin')
            ->assertForbidden();
    }
}
