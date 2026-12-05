<?php

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DevelopmentPortalOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'synthetic-portal-password';

    private array $browsers = [];

    public function test_non_creative_onboarding_is_idempotent_and_rotates_the_limited_session(): void
    {
        $this->setUpPortal();
        $this->login('member', 'employee-one');
        $this->requestFrom('member', 'GET', '/api/portal/onboarding')->assertOk()
            ->assertJsonFragment(['code' => 'demo-business'])->assertJsonMissing(['code' => 'demo-disabled']);
        $this->requestFrom('member', 'GET', '/api/portal/home')->assertForbidden();
        $this->requestFrom('member', 'POST', '/api/portal/onboarding', $this->profile('demo-disabled'))->assertUnprocessable();
        $limited = $this->browsers['member'];
        $originalRegistryToken = DB::table('account_device_sessions')->value('token_hash');
        $this->requestFrom('member', 'POST', '/api/portal/onboarding', $this->profile('demo-business'))
            ->assertOk()->assertJsonPath('state', 'completed');
        $this->requestFrom('member', 'GET', '/api/portal/home')->assertOk()->assertJsonPath('role', 'member');
        $this->assertNotSame($limited[config('session.cookie')], $this->browsers['member'][config('session.cookie')]);
        $this->assertNotSame($originalRegistryToken, DB::table('account_device_sessions')->value('token_hash'));
        $this->browsers['obsolete'] = $limited;
        $this->requestFrom('obsolete', 'GET', '/api/portal/home')->assertUnauthorized();
        $this->requestFrom('member', 'POST', '/api/portal/onboarding', $this->profile('demo-business'))->assertOk();
        $this->assertDatabaseCount('user_roles', 2);
        $this->assertSame(1, DB::table('user_roles')->where('role', 'member')->count());
        $this->assertDatabaseCount('creative_approval_requests', 0);
    }

    public function test_creative_approval_enforces_reviewer_scope_slot_and_atomicity(): void
    {
        $this->setUpPortal();
        $first = $this->submitCreative('first', 'employee-one');
        $second = $this->submitCreative('second', 'employee-two');
        $third = $this->submitCreative('third', 'employee-three');
        $this->requestFrom('first', 'GET', '/api/portal/home')->assertForbidden();
        $this->requestFrom('first', 'GET', '/api/portal/creative-approvals')->assertForbidden();
        $this->requestFrom('first', 'POST', '/api/portal/onboarding', $this->profile('demo-business'))->assertConflict();
        $this->requestFrom('first', 'POST', '/api/portal/onboarding', $this->profile('creative'))->assertOk();
        $this->assertDatabaseCount('creative_approval_requests', 3);
        $this->login('admin', 'sample-admin');
        $this->requestFrom('admin', 'GET', '/api/portal/creative-approvals')->assertOk()->assertJsonPath('total', 3)
            ->assertJsonMissingPath('data.0.whatsapp_number');
        $this->requestFrom('admin', 'GET', "/api/portal/creative-approvals/$first")->assertOk()
            ->assertJsonPath('application.whatsapp_number', '+12025550141');

        DB::unprepared("CREATE TRIGGER reject_portal_membership BEFORE INSERT ON creative_memberships BEGIN SELECT RAISE(ABORT, 'synthetic portal membership failure'); END");
        $this->approve('admin', $first, 'manager')->assertInternalServerError();
        $this->assertDatabaseHas('creative_approval_requests', ['user_id' => $first, 'status' => 'pending']);
        $this->assertDatabaseMissing('user_roles', ['user_id' => $first]);
        $this->assertDatabaseMissing('auth_audit_events', ['user_id' => $first, 'reason_code' => 'creative_approved']);
        DB::unprepared('DROP TRIGGER reject_portal_membership');

        $old = $this->browsers['first'][config('session.cookie')];
        $this->approve('admin', $first, 'manager')->assertOk();
        $this->approve('admin', $first, 'manager')->assertConflict();
        $this->requestFrom('first', 'GET', '/api/portal/onboarding')->assertOk()->assertJsonPath('destination', '/api/portal/home');
        $this->assertNotSame($old, $this->browsers['first'][config('session.cookie')]);
        $this->requestFrom('first', 'GET', '/api/portal/home')->assertOk()->assertJsonPath('role', 'manager');
        $this->approve('first', $second, 'spv')->assertForbidden();
        $this->approve('admin', $second, 'manager')->assertConflict();
        $this->approve('admin', $second, 'spv')->assertOk();
        $this->approve('first', $third, 'creative_designer')->assertOk();
        $this->assertDatabaseCount('creative_memberships', 3);
        $this->requestFrom('third', 'GET', '/api/portal/creative-approvals')->assertForbidden();
        DB::table('creative_memberships')->where('user_id', $first)->update(['ended_at' => now()]);
        $this->requestFrom('first', 'GET', '/api/portal/creative-approvals')->assertForbidden();
    }

    public function test_first_rejection_removes_application_and_is_visible_only_to_its_waiting_session(): void
    {
        $this->setUpPortal();
        $candidate = $this->submitCreative('candidate', 'employee-one');
        $this->login('other', 'employee-two');
        $this->login('admin', 'sample-admin');
        $decision = '/api/portal/creative-approvals/'.$candidate.'/decision';
        $this->requestFrom('admin', 'POST', $decision, ['decision' => 'rejected'])->assertNoContent();
        $this->requestFrom('admin', 'POST', $decision, ['decision' => 'rejected'])->assertNotFound();
        foreach (['users', 'auth_identities', 'onboarding_states', 'creative_approval_requests', 'account_device_sessions', 'auth_audit_events'] as $table) {
            $this->assertDatabaseMissing($table, [$table === 'users' ? 'id' : 'user_id' => $candidate]);
        }
        $this->assertDatabaseCount('portal_onboarding_rejections', 1);
        $this->requestFrom('candidate', 'GET', '/api/portal/onboarding')->assertOk()->assertExactJson(['state' => 'rejected']);
        $this->requestFrom('candidate', 'GET', '/api/portal/home')->assertUnauthorized();
        $this->requestFrom('other', 'GET', '/api/portal/onboarding')->assertOk()->assertJsonPath('state', 'onboarding_required');
        $this->requestFrom('anon', 'GET', '/api/portal/onboarding')->assertUnauthorized();
        $this->login('candidate', 'employee-one');
        $user = DB::table('auth_identities')->where('username', 'employee-one')->value('user_id');
        $this->assertNotSame($candidate, $user);
        $this->requestFrom('candidate', 'GET', '/api/portal/onboarding')->assertOk()
            ->assertJsonPath('state', 'onboarding_required')->assertJsonPath('name', null);
        $this->assertDatabaseMissing('onboarding_states', ['user_id' => $user]);
    }

    private function setUpPortal(): void
    {
        $this->app->instance('env', 'local');
        $hash = Hash::make(self::PASSWORD);
        config([
            'app.development_admin' => true,
            'app.development_portal' => true,
            'app.development_doran_accounts' => [
                'employee-one' => ['subject' => 'employee-1', 'password_hash' => $hash],
                'employee-two' => ['subject' => 'employee-2', 'password_hash' => $hash],
                'employee-three' => ['subject' => 'employee-3', 'password_hash' => $hash],
            ],
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'session.driver' => 'database',
        ]);
        DB::table('departments')->insert([
            ['code' => 'creative', 'name' => 'Creative', 'is_active' => true],
            ['code' => 'demo-business', 'name' => 'Synthetic Business', 'is_active' => true],
            ['code' => 'demo-disabled', 'name' => 'Closed Department', 'is_active' => false],
        ]);
        $this->artisan('dev:provision-admin sample-admin')->expectsQuestion('Password', self::PASSWORD)->assertSuccessful();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function submitCreative(string $browser, string $username): int
    {
        $this->login($browser, $username);
        $this->requestFrom($browser, 'POST', '/api/portal/onboarding', $this->profile('creative'))->assertOk()->assertJsonPath('state', 'pending');

        return DB::table('auth_identities')->where('username', $username)->value('user_id');
    }

    private function profile(string $department): array
    {
        return ['name' => 'Synthetic Employee', 'department_code' => $department, 'whatsapp_number' => '+12025550141'];
    }

    private function approve(string $browser, int $candidate, string $role): TestResponse
    {
        return $this->requestFrom($browser, 'POST', "/api/portal/creative-approvals/$candidate/decision", ['decision' => 'approved', 'role' => $role]);
    }

    private function login(string $browser, string $username): void
    {
        $this->requestFrom($browser, 'POST', '/api/portal/login', ['username' => $username, 'password' => self::PASSWORD])->assertOk();
    }

    private function requestFrom(string $browser, string $method, string $uri, array $data = []): TestResponse
    {
        Auth::forgetGuards();
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $response = $this->call($method, $uri, $data, $this->browsers[$browser] ?? [], [], ['HTTP_ACCEPT' => 'application/json']);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->browsers[$browser][$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }
}
