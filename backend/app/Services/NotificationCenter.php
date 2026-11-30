<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class NotificationCenter {
    // Call inside the source transaction to commit the event and recipients atomically.
    public function record(string $source, string $type, string $reference, ?string $targetType, ?string $targetId, string $title, array $users, ?array $signalUsers = null): void {
        if (! $users) return;
        DB::table('notifications')->insertOrIgnore(['source_module_code' => $source, 'event_type' => $type, 'event_reference' => $reference,
            'target_type' => $targetType, 'target_id' => $targetId, 'title' => $title, 'summary' => null, 'created_at' => now()]);
        $id = DB::table('notifications')->where('source_module_code', $source)->where('event_type', $type)->where('event_reference', $reference)->value('id');
        $enabled = array_fill_keys($signalUsers ?? $users, true);
        $broadcast = app(NotificationBroadcastRetry::class);
        foreach (array_unique($users) as $user) {
            $created = DB::table('notification_recipients')->insertOrIgnore(['notification_id' => $id, 'user_id' => $user]);
            if ($created && isset($enabled[$user])) {
                $broadcast->record((int) $user, (int) $id);
            }
        }
    }
    public function signal(array $users): void {
        $broadcast = app(NotificationBroadcastRetry::class);
        foreach (array_unique($users) as $user) {
            $broadcast->signal((int) $user);
        }
    }
    public function reviewers(int $excluded): array {
        return DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->join('users', 'users.id', '=', 'user_roles.user_id')
            ->whereNull('user_roles.ended_at')->where('users.access_status', 'active')->where('users.id', '!=', $excluded)
            ->whereIn('roles.code', ['admin', 'manager_creative_production', 'spv_creative_designer'])->distinct()->pluck('users.id')->all();
    }
}
