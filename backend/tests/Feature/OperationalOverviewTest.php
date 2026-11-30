<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalOverviewTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/dashboard/operations';

    public function test_overview_is_read_only_and_manual_run_is_attributed_to_the_local_admin(): void
    {
        Http::preventStrayRequests();
        config(['doran.health_url' => null, 'session.lifetime' => 240]);
        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL)->assertUnauthorized();
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth_provider' => 'local']);
        $this->postJson(self::URL)->assertForbidden();
        $admin = $this->admin();
        $this->actingAs($admin)->withSession(['auth_provider' => 'doran', 'device_session_token' => null]);
        $this->postJson(self::URL)->assertForbidden();
        $this->withSession(['auth_provider' => 'local']);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('latest', null);
        $this->assertDatabaseCount('service_checks', 0);

        $this->postJson(self::URL)->assertCreated()
            ->assertJsonPath('latest.source', 'manual')
            ->assertJsonPath('latest.actor_user_id', $admin->id)
            ->assertJsonPath('latest.checks.database.status', 'healthy')
            ->assertJsonPath('latest.checks.migrations.details.pending', 0)
            ->assertJsonPath('latest.checks.doran.status', 'unavailable')
            ->assertJsonPath('latest.stale', false);
        $this->assertDatabaseHas('service_checks', ['service_code' => 'database', 'actor_user_id' => $admin->id]);
        $this->travel(121)->minutes();
        $this->getJson(self::URL)->assertOk()->assertJsonPath('latest.stale', true)
            ->assertJsonCount(1, 'history');
        Http::assertNothingSent();
    }

    public function test_scheduled_command_uses_only_the_configured_health_endpoint_without_login_credentials(): void
    {
        config(['doran.health_url' => 'https://health.example.test/ready', 'doran.key' => 'fixture-not-for-monitoring']);
        Http::preventStrayRequests();
        Http::fake(['https://health.example.test/ready' => Http::response('untrusted response body', 503)]);

        $this->artisan('creative:check-operations', ['--scheduled' => true])->assertSuccessful();
        $this->assertDatabaseHas('service_checks', [
            'service_code' => 'doran', 'status' => 'failed', 'result_code' => 'http_503',
            'source' => 'scheduled', 'actor_user_id' => null,
        ]);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === 'https://health.example.test/ready'
            && ! $request->hasHeader('Authorization')
            && ! $request->hasHeader('X-API-Key'));
        $this->actingAs($this->admin())->withSession(['auth_provider' => 'local'])
            ->getJson(self::URL)->assertOk()->assertDontSee('untrusted response body')
            ->assertDontSee('fixture-not-for-monitoring')->assertDontSee('health.example.test');
    }

    public function test_manual_run_does_not_overlap_a_check_in_progress(): void
    {
        $this->actingAs($this->admin())->withSession(['auth_provider' => 'local']);
        $lock = Cache::lock('creative:operational-overview', 60);
        $this->assertTrue($lock->get());
        try {
            $this->postJson(self::URL)->assertConflict();
            $this->assertDatabaseCount('service_checks', 0);
        } finally {
            $lock->release();
        }
    }

    public function test_observations_keep_both_last_success_and_last_failure(): void
    {
        $first = now()->subHours(3)->seconds(0);
        $last = now()->subHour()->seconds(0);
        DB::table('service_checks')->insert([
            ['run_id' => (string) \Illuminate\Support\Str::uuid(), 'service_code' => 'backup', 'status' => 'healthy',
                'result_code' => 'backup_reported', 'source' => 'cli', 'checked_at' => $first],
            ['run_id' => (string) \Illuminate\Support\Str::uuid(), 'service_code' => 'backup', 'status' => 'failed',
                'result_code' => 'backup_restore_failed', 'source' => 'cli', 'checked_at' => $last],
        ]);
        $overview = app(\App\Services\OperationalOverview::class)->overview();
        $this->assertSame($first->toIso8601String(), $overview['observations']['backup']['last_success_at']);
        $this->assertSame($last->toIso8601String(), $overview['observations']['backup']['last_failure_at']);
        $this->assertNull($overview['observations']['database']['last_failure_at']);
    }

    public function test_database_queue_warning_and_backup_manifest_expose_only_status_metadata(): void
    {
        $this->actingAs($this->admin())->withSession(['auth_provider' => 'local']);
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->put('backup.json', json_encode([
            'status' => 'success', 'scope' => 'database', 'completed_at' => now()->subHour()->toIso8601String(),
            'restore_tested_at' => now()->subDay()->toIso8601String(), 'location' => 'private backup location',
        ], JSON_THROW_ON_ERROR));
        config(['operations.backup_manifest' => $disk->path('backup.json'), 'operations.queue_pending_warning' => 1,
            'queue.default' => 'database', 'doran.health_url' => null]);
        $job = ['queue' => 'default', 'payload' => '{}', 'attempts' => 0,
            'available_at' => now()->timestamp, 'created_at' => now()->timestamp];
        DB::table('jobs')->insert([$job + ['reserved_at' => null], $job + ['reserved_at' => now()->timestamp]]);

        $this->postJson(self::URL)->assertCreated()
            ->assertJsonPath('latest.checks.queue.status', 'warning')->assertJsonPath('latest.checks.queue.details.pending', 1)
            ->assertJsonPath('latest.checks.backup.status', 'healthy')->assertJsonPath('latest.checks.backup.details.scope', 'database')
            ->assertDontSee('private backup location');
        $this->assertDatabaseCount('jobs', 2);
    }

    public function test_queue_probe_requires_an_actual_worker_and_ages_out(): void
    {
        config(['queue.default' => 'database', 'doran.health_url' => null]);
        $this->actingAs($this->admin())->withSession(['auth_provider' => 'local']);
        $this->artisan('creative:probe-queue-worker')->assertSuccessful();
        $this->artisan('creative:probe-queue-worker')->assertSuccessful();
        $this->assertDatabaseCount('jobs', 1);
        $this->postJson(self::URL)->assertCreated()
            ->assertJsonPath('latest.checks.queue.details.pending', 1)
            ->assertJsonPath('latest.checks.queue.details.worker_status', 'unobserved');
        $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();
        $this->postJson(self::URL)->assertCreated()
            ->assertJsonPath('latest.checks.queue.details.pending', 0)
            ->assertJsonPath('latest.checks.queue.details.worker_status', 'observed');
        $this->travel(16)->minutes();
        $this->postJson(self::URL)->assertCreated()
            ->assertJsonPath('latest.checks.queue.details.worker_status', 'stale');
        config(['queue.default' => 'sync']);
        $this->postJson(self::URL)->assertCreated()
            ->assertJsonPath('latest.checks.queue.details.worker_status', 'not_applicable');
    }

    public function test_retention_preview_counts_unreferenced_files_without_deleting_them(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $disk->put('profile-photos/orphan.png', 'orphan');
        $disk->put('profile-photos/referenced.png', 'referenced');
        $disk->put('profile-photos/recent.png', 'recent');
        User::factory()->create(['profile_picture_key' => 'profile-photos/referenced.png']);
        foreach (['orphan', 'referenced'] as $name) {
            touch($disk->path("profile-photos/$name.png"), now()->subDays(120)->timestamp);
        }
        $this->artisan('creative:preview-cleanup', ['--days' => 90])->expectsTable(['Jenis data', 'Kandidat'], [
            ['Kegagalan sinyal yang sudah selesai', 0],
            ['Tiket selesai', 0],
            ['Bukti dalam paket tiket selesai', 0],
            ['Pesan dalam paket tiket selesai', 0],
            ['Lampiran pesan dalam paket tiket selesai', 0],
            ['Sinyal percakapan yang habis dicoba ulang', 0],
            ['Notifikasi lama tanpa penerima belum baca atau baru membaca', 0],
            ['Audit autentikasi', 0],
            ['Audit akses akun', 0],
            ['Audit pengelolaan akun', 0],
            ['Audit tindakan operasional selesai', 0],
            ['Berkas privat lama tanpa referensi', 1],
            ['Job gagal', 0],
        ])->assertSuccessful();
        $disk->assertExists(['profile-photos/orphan.png', 'profile-photos/referenced.png', 'profile-photos/recent.png']);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        DB::table('auth_identities')->insert([
            'user_id' => $admin->id, 'provider' => 'local', 'provider_subject' => 'operations-admin',
            'username' => 'operations-admin', 'password_hash' => 'fixture-hash',
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $admin->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id'),
            'assigned_at' => now(),
        ]);

        return $admin;
    }
}
