<?php

namespace App\Services\Portal;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class PortalAccountAccess
{
    public const HRD_ASSESSMENT = 'assessment.hrd';

    public function canManage(string $actor, string $target): bool
    {
        return match ($actor) {
            'admin' => in_array($target, ['member', ...PortalSession::CREATIVE_LEADERS, ...PortalSession::CREATIVE_AGENTS], true),
            'manager' => in_array($target, ['spv', ...PortalSession::CREATIVE_AGENTS], true),
            'spv' => in_array($target, PortalSession::CREATIVE_AGENTS, true),
            default => false,
        };
    }

    public function assignableCreativeRoles(string $actor): array
    {
        return match ($actor) {
            'admin' => [...PortalSession::CREATIVE_AGENTS, ...PortalSession::CREATIVE_LEADERS],
            'manager', 'spv' => PortalSession::CREATIVE_AGENTS,
            default => [],
        };
    }

    public function hasCreativeMembership(int $user, string $role): bool
    {
        return in_array($role, [...PortalSession::CREATIVE_LEADERS, ...PortalSession::CREATIVE_AGENTS], true)
            && DB::table('creative_memberships')->join('users', 'users.id', '=', 'creative_memberships.user_id')
                ->join('departments', 'departments.id', '=', 'users.department_id')
                ->join('onboarding_states', 'onboarding_states.user_id', '=', 'users.id')
                ->where('creative_memberships.user_id', $user)->where('creative_memberships.role', $role)
                ->where('onboarding_states.status', 'completed')->where('departments.code', 'creative')
                ->where('creative_memberships.started_at', '<=', now())->whereNull('creative_memberships.ended_at')->exists();
    }

    public function restriction(int $user): ?object
    {
        $query = $this->restrictions($user);
        $row = $query->first();
        if ($row?->status !== 'suspended' || $row->resumes_at === null || $row->resumes_at > now()->toDateTimeString()) {
            return $row;
        }

        return DB::transaction(function () use ($user, $row) {
            $removed = $this->restrictions($user)->where('status', 'suspended')->where('resumes_at', $row->resumes_at)->delete();
            if ($removed === 1) {
                $this->auditAccess($user, null, 'suspended', 'active', null, $row->resumes_at);
            }

            return $this->restrictions($user)->first();
        }, 3);
    }

    public function restrictions(int $user): Builder
    {
        return DB::table('portal_account_restrictions')->where('user_id', $user);
    }

    public function activeHrdGrant(int $user): Builder
    {
        return DB::table('user_permissions')->where(['user_id' => $user, 'permission' => self::HRD_ASSESSMENT])->whereNull('ended_at');
    }

    public function auditAccess(int $user, ?int $actor, string $before, string $after, ?string $reason = null, ?string $effective = null): void
    {
        DB::table('account_access_events')->insert([
            'user_id' => $user, 'actor_id' => $actor, 'previous_status' => $before, 'new_status' => $after,
            'reason' => $reason, 'effective_at' => $effective ?? now(), 'created_at' => now(),
        ]);
    }

    public function auditAdministration(int $user, int $actor, string $action, array $changes, ?string $reason = null): void
    {
        DB::table('account_admin_events')->insert([
            'user_id' => $user, 'actor_id' => $actor, 'action' => $action, 'changes' => json_encode($changes, JSON_THROW_ON_ERROR),
            'reason' => $reason, 'created_at' => now(),
        ]);
    }
}
