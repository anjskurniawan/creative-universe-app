<?php

namespace App\Services\Notifications;

use App\Services\Portal\PortalAccountAccess;
use App\Services\Portal\PortalSession;
use Illuminate\Support\Facades\DB;

final class PortalNotificationStore
{
    public const APPLICATION_SUBMITTED = 'creative_application_submitted';

    public const APPLICATION_APPROVED = 'creative_application_approved';

    public const LOGIN_TICKET_ASSIGNED = 'login_ticket_assigned';

    public const DIRECT_MESSAGE = 'direct_message';

    public function __construct(private PortalAccountAccess $access) {}

    public function applicationSubmitted(int $applicant): void
    {
        $reviewers = DB::table('user_roles')->where('access_enabled', true)->whereIn('role', PortalSession::CREATIVE_LEADERS)
            ->get(['user_id', 'role'])->filter(fn (object $entry) => $this->access->hasCreativeMembership($entry->user_id, $entry->role)
                && $this->access->restriction($entry->user_id) === null)->pluck('user_id')->all();
        $this->publish("onboarding:submitted:$applicant", self::APPLICATION_SUBMITTED, (string) $applicant, $reviewers);
    }

    public function applicationApproved(int $applicant): void
    {
        $this->publish("onboarding:approved:$applicant", self::APPLICATION_APPROVED, (string) $applicant, [$applicant]);
    }

    public function loginTicketAssigned(string $reference, string $action, int $assignee): void
    {
        $this->publish("login-ticket:$reference:$action", self::LOGIN_TICKET_ASSIGNED, $reference, [$assignee]);
    }

    public function directMessage(int $message, int $conversation, int $recipient, bool $signal): void
    {
        $this->publish("direct-message:$message", self::DIRECT_MESSAGE, (string) $conversation, [$recipient], $signal);
    }

    private function publish(string $key, string $type, string $target, array $recipients, bool $signal = true): void
    {
        if ($recipients === []) {
            return;
        }
        DB::transaction(function () use ($key, $type, $target, $recipients, $signal): void {
            $events = DB::table('notifications');
            if ($events->insertOrIgnore(['event_key' => $key, 'type' => $type, 'target' => $target, 'created_at' => now()]) !== 1) {
                return;
            }
            $event = $events->where('event_key', $key)->value('id');
            $members = array_map(
                fn (int $user) => ['notification_id' => $event, 'user_id' => $user],
                array_values(array_unique($recipients)),
            );
            DB::table('notification_recipients')->insert($members);
            if ($signal) {
                $available = now();
                DB::table('notification_broadcast_deliveries')->insert(array_map(
                    fn (array $member) => $member + ['available_at' => $available],
                    $members,
                ));
            }
        }, 3);
    }
}
