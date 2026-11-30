<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CreativeLeadershipTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/api/creative-leadership';

    public function test_manager_and_supervisor_see_the_same_ticket_counts_and_different_work_scopes(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30));
        $manager = $this->account('manager_creative_production', 'Manajer');
        $supervisor = $this->account('spv_creative_designer', 'SPV');
        $designer = $this->account('creative_designer', 'Designer');
        $video = $this->account('creative_video', 'Video');
        $this->account('content_creator', 'Tanpa keanggotaan', joinedAt: null);
        $departed = $this->account('creative_video_analyst', 'Pindah divisi');
        DB::table('creative_memberships')->where('user_id', $departed->id)->update(['ended_at' => '2026-11-20 00:00:00']);
        $this->actingAs($designer)->postJson('/api/support/tickets', [
            'client_request_id' => '7ceff425-e50e-47f2-ae09-378ef81a0268',
            'module_code' => 'home',
            'summary' => 'Kendala',
            'description' => 'Uji antrean bersama.',
        ])->assertCreated();

        $this->actingAs($manager)->getJson(self::PATH.'/dashboard')->assertOk()
            ->assertJsonPath('active_creative_agents', 2)->assertJsonPath('support_tickets.open', 1)
            ->assertJsonCount(4, 'work_activity.sources')->assertJsonPath('work_activity.sources.0.metrics', null);
        $this->getJson(self::PATH.'/members')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.1.id', $video->id);
        $this->getJson(self::PATH.'/members?search=Design')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $designer->id)->assertJsonMissingPath('data.0.email');
        $this->getJson(self::PATH.'/members?search=%25')->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($supervisor)->getJson(self::PATH.'/dashboard')->assertOk()
            ->assertJsonPath('active_creative_agents', 1)->assertJsonPath('support_tickets.open', 1)
            ->assertJsonPath('work_activity.sources.0.code', 'odcs_design')->assertJsonCount(1, 'work_activity.sources');
        $this->getJson(self::PATH.'/members')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $designer->id);
        $this->getJson(self::PATH."/members/{$video->id}/history")->assertNotFound();
        $this->getJson(self::PATH."/members/{$designer->id}/history?month=2026-11")->assertOk()
            ->assertJsonPath('memberships.data.0.joined_at', '2026-11-08 00:00:00')
            ->assertJsonCount(1, 'memberships.data')->assertJsonPath('work_activity.status', 'unavailable');
        $this->getJson(self::PATH."/members/{$designer->id}/history?month=2026-10")->assertOk()
            ->assertJsonCount(0, 'memberships.data')->assertJsonPath('work_activity.status', 'unavailable');

        DB::table('user_roles')->where('user_id', $designer->id)->update(['ended_at' => now()]);
        $this->getJson(self::PATH."/members/{$designer->id}/history")->assertNotFound();
        $this->getJson(self::PATH.'/members')->assertJsonCount(0, 'data');
    }

    public function test_assessment_preview_applies_role_and_membership_period_without_exposing_scores(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 30));
        $manager = $this->account('manager_creative_production', 'Manajer');
        $supervisor = $this->account('spv_creative_designer', 'Atasan Design');
        $designer = $this->account('creative_designer', 'Designer');
        $this->account('creative_video', 'Video bergabung belakangan', '2026-11-25 00:00:00');
        $pending = $this->account('creative_video_analyst', 'Keanggotaan masa depan', '2026-12-01 00:00:00');
        $assessment = self::PATH.'/assessment?month=2026-11';

        $this->actingAs($manager)->getJson($assessment)->assertOk()
            ->assertJsonPath('status', 'unavailable')->assertJsonPath('candidate_scope', 'current_members_only')
            ->assertJsonCount(3, 'candidates.data')->assertJsonPath('candidates.data.0.id', $supervisor->id)
            ->assertJsonMissingPath('candidates.data.0.score');
        $this->getJson(self::PATH.'/assessment?month=2026-10')->assertOk()->assertJsonCount(0, 'candidates.data');
        $this->getJson(self::PATH.'/assessment?month=2026-12')->assertUnprocessable();
        $this->getJson(self::PATH.'/assessment?month=2026-99')->assertUnprocessable();
        $this->getJson(self::PATH."/members/{$pending->id}/history")->assertNotFound();
        $this->actingAs($supervisor)->getJson($assessment)->assertOk()
            ->assertJsonCount(1, 'candidates.data')->assertJsonPath('candidates.data.0.id', $designer->id);
        $this->actingAs($designer)->getJson($assessment)->assertForbidden();
        $this->actingAs($this->account('admin', 'Admin'))->getJson(self::PATH.'/members')->assertForbidden();
    }

    public function test_one_failed_dashboard_source_does_not_hide_available_counts(): void
    {
        $manager = $this->account('manager_creative_production', 'Manajer');
        \Illuminate\Support\Facades\Schema::rename('support_tickets', 'support_tickets_fixture_unavailable');
        try {
            $this->actingAs($manager)->getJson(self::PATH.'/dashboard')->assertOk()
                ->assertJsonPath('open_support_tickets', null)
                ->assertJsonPath('support_attention.transfer_requested', null)
                ->assertJsonPath('pending_creative_approvals', 0)
                ->assertJsonPath('work_activity.status', 'unavailable');
        } finally {
            \Illuminate\Support\Facades\Schema::rename('support_tickets_fixture_unavailable', 'support_tickets');
        }
    }

    private function account(string $role, string $name, ?string $joinedAt = '2026-11-08 00:00:00'): User
    {
        $user = User::factory()->create([
            'name' => $name,
            'department_id' => DB::table('departments')->where('code', 'creative')->value('id'),
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => DB::table('roles')->where('code', $role)->value('id'),
            'assigned_at' => now(),
        ]);
        if ($joinedAt !== null) {
            DB::table('creative_memberships')->insert(['user_id' => $user->id, 'joined_at' => $joinedAt]);
        }

        return $user;
    }
}
