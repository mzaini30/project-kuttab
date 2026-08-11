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
            'rombels index' => ['/admin/rombels'],
            'rombels create' => ['/admin/rombels/create'],
            'fee-types index' => ['/admin/fee-types'],
            'fee-types create' => ['/admin/fee-types/create'],
            'bills index' => ['/admin/bills'],
            'bills create' => ['/admin/bills/create'],
            'guardians index' => ['/admin/guardians'],
            'guardians create' => ['/admin/guardians/create'],
            'facilities index' => ['/admin/facilities'],
            'facilities create' => ['/admin/facilities/create'],
            'report-cards index' => ['/admin/report-cards'],
            'report-cards create' => ['/admin/report-cards/create'],
            'tahsin index' => ['/admin/tahsin-reports'],
            'tahsin create' => ['/admin/tahsin-reports/create'],
            'tahfidz index' => ['/admin/tahfidz-reports'],
            'tahfidz create' => ['/admin/tahfidz-reports/create'],
            'score-sheets index' => ['/admin/score-sheets'],
            'score-sheets create' => ['/admin/score-sheets/create'],
            'rpks index' => ['/admin/rpks'],
            'rpks create' => ['/admin/rpks/create'],
            'announcements index' => ['/admin/announcements'],
            'announcements create' => ['/admin/announcements/create'],
            'foster-guardians index' => ['/admin/foster-guardians'],
            'foster-guardians create' => ['/admin/foster-guardians/create'],
            'foster-sponsorships index' => ['/admin/foster-sponsorships'],
            'foster-sponsorships create' => ['/admin/foster-sponsorships/create'],
            'foster-contributions index' => ['/admin/foster-contributions'],
            'foster-contributions create' => ['/admin/foster-contributions/create'],
            'reminder wali asuh' => ['/admin/reminder-wali-asuh'],
            'student-permits index' => ['/admin/student-permits'],
            'student-permits create' => ['/admin/student-permits/create'],
            'adab-cases index' => ['/admin/adab-cases'],
            'adab-cases create' => ['/admin/adab-cases/create'],
            'quran-classes index' => ['/admin/quran-classes'],
            'quran-classes create' => ['/admin/quran-classes/create'],
            'monthly-targets index' => ['/admin/monthly-targets'],
            'monthly-targets create' => ['/admin/monthly-targets/create'],
            'case-books index' => ['/admin/case-books'],
            'case-books create' => ['/admin/case-books/create'],
            'bbo index' => ['/admin/bbo-activities'],
            'bbo create' => ['/admin/bbo-activities/create'],
            'roles index' => ['/admin/roles'],
            'roles create' => ['/admin/roles/create'],
            'activity-logs index' => ['/admin/activity-logs'],
            'kalender index' => ['/admin/academic-calendar-events'],
            'kalender create' => ['/admin/academic-calendar-events/create'],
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
