<?php

namespace App\Services\Messages;

use App\Services\Portal\PortalSession;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class PortalDirectMessageAccess
{
    public function actor(array $current): int
    {
        abort_unless($current['state'] === 'completed', 403);

        return $current['user']->id;
    }

    public function writable(?string $role, ?string $other): bool
    {
        return $role !== null && $other !== null
            && ! ($role === 'member' && $other === 'member') && ! ($role === 'admin' && $other === 'admin');
    }

    public function member(int $user, int $conversation): ?object
    {
        return DB::table('conversation_members')->join('conversations', 'conversations.id', '=', 'conversation_members.conversation_id')
            ->where('conversation_members.user_id', $user)->where('conversations.id', $conversation)->where('conversations.type', 'direct')
            ->first(['muted_at', 'archived_at', 'last_read_message_id']);
    }

    public function accounts(): Builder
    {
        $creative = [...PortalSession::CREATIVE_AGENTS, ...PortalSession::CREATIVE_LEADERS];

        return DB::table('users')->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->leftJoin('onboarding_states', 'onboarding_states.user_id', '=', 'users.id')
            ->leftJoin('departments', 'departments.id', '=', 'users.department_id')
            ->where('user_roles.access_enabled', true)
            ->whereNotExists(DB::table('portal_account_restrictions')->whereColumn('portal_account_restrictions.user_id', 'users.id')
                ->where(fn (Builder $query) => $query->where('status', 'resigned')->orWhereNull('resumes_at')->orWhere('resumes_at', '>', now())))
            ->where(function (Builder $query) use ($creative) {
                $query->where(function (Builder $local) {
                    $local->where('role', 'admin')->whereExists(DB::table('auth_identities')->whereColumn('auth_identities.user_id', 'users.id')
                        ->where('provider', 'local')->where('provider_subject', 'like', 'dev-admin:%'));
                })->orWhere(function (Builder $doran) use ($creative) {
                    $doran->where('onboarding_states.status', 'completed')
                        ->whereExists(DB::table('auth_identities')->whereColumn('auth_identities.user_id', 'users.id')
                            ->where('provider', 'doran')->where('provider_subject', 'like', 'sandbox:%'))
                        ->where(fn (Builder $roles) => $roles->where('role', 'member')->orWhere(function (Builder $team) use ($creative) {
                            $team->whereIn('role', $creative)->where('departments.code', 'creative')
                                ->whereExists(DB::table('creative_memberships')->whereColumn('creative_memberships.user_id', 'users.id')
                                    ->whereColumn('creative_memberships.role', 'user_roles.role')->where('started_at', '<=', now())->whereNull('ended_at'));
                        }));
                });
            });
    }
}
