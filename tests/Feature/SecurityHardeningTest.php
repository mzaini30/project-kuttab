<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function student(): Student
    {
        return Student::create([
            'campus_id' => Campus::create(['name' => 'Audit'])->id,
            'name' => 'Santri', 'gender' => 'L', 'grade_level' => 1, 'status' => 'active',
        ]);
    }

    public function test_roles_without_api_access_cannot_login_or_use_existing_tokens(): void
    {
        $user = User::factory()->create(['role' => 'audit_no_permissions']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden();
        $this->assertSame(0, $user->tokens()->count());

        Sanctum::actingAs($user);
        $this->getJson('/api/profile')->assertForbidden();
        $this->getJson('/api/schedules')->assertForbidden();
        foreach (['spp', 'report-cards', 'attendances'] as $endpoint) {
            $this->getJson('/api/students/'.$this->student()->id.'/'.$endpoint)->assertForbidden();
        }
    }

    public function test_tutor_cannot_read_unrelated_student_data(): void
    {
        $student = $this->student();
        Sanctum::actingAs(User::factory()->create(['role' => 'tutor']));
        foreach (['spp', 'report-cards', 'attendances'] as $endpoint) {
            $this->getJson("/api/students/{$student->id}/{$endpoint}")->assertForbidden();
        }
    }

    public function test_resetting_password_revokes_bearer_tokens(): void
    {
        $user = User::factory()->create(['role' => 'parent']);
        $token = $user->createToken('old-device')->plainTextToken;
        $user->update(['password' => 'new-secure-password']);
        $user->invalidateSessions();
        $this->withToken($token)->getJson('/api/profile')->assertUnauthorized();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_new_tokens_expire_and_expired_tokens_are_rejected(): void
    {
        $user = User::factory()->create(['role' => 'parent']);
        $login = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
        $this->assertNotNull($user->tokens()->firstOrFail()->expires_at);
        $this->travel(31)->days();
        $this->withToken($login->json('data.token'))->getJson('/api/profile')->assertUnauthorized();
    }

    public function test_api_login_is_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', ['email' => 'brute@example.test', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/api/login', ['email' => 'brute@example.test', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_password_and_role_changes_revoke_tokens_without_a_manual_logout_call(): void
    {
        $user = User::factory()->create(['role' => 'parent']);
        $user->createToken('phone');
        $user->update(['password' => 'changed-secure-password']);
        $this->assertSame(0, $user->tokens()->count());
        $user->createToken('another-device');
        $user->update(['role' => 'tutor']);
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_security_headers_apply_to_login_and_authentication_errors(): void
    {
        $this->withoutVite();
        $this->get('/m/login')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response = $this->getJson('/api/profile')->assertUnauthorized()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_forwarded_headers_are_only_accepted_from_configured_proxies(): void
    {
        config(['trustedproxy.proxies' => ['10.0.0.1']]);
        foreach (['10.0.0.1' => true, '203.0.113.10' => false] as $remote => $trusted) {
            $request = Request::create('/', server: [
                'REMOTE_ADDR' => $remote, 'HTTP_X_FORWARDED_FOR' => '198.51.100.10',
                'HTTP_X_FORWARDED_PROTO' => 'https',
            ]);
            (new TrustProxies)->handle($request, function ($request) use ($trusted, $remote) {
                $this->assertSame($trusted ? '198.51.100.10' : $remote, $request->ip());
                $this->assertSame($trusted, $request->isSecure());

                return response('ok');
            });
        }
    }
}
