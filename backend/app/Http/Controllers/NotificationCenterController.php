<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class NotificationCenterController extends Controller {
    private function query(int $user) {
        return DB::table('notifications as n')->join('notification_recipients as r', 'r.notification_id', '=', 'n.id')->where('r.user_id', $user);
    }
    public function index(Request $request)
    {
        $data = $request->validate(['unread' => ['nullable', 'boolean'], 'grouped' => ['nullable', 'boolean']]);
        $user = (int) $request->user()->id;
        $total = $this->query($user)->whereNull('r.read_at')->count();
        $columns = ['n.id', 'n.source_module_code', 'n.event_type', 'n.title', 'n.summary', 'n.created_at', 'r.read_at'];
        $query = $this->query($user)->when((bool) ($data['unread'] ?? false), fn ($q) => $q->whereNull('r.read_at'));
        if ($data['grouped'] ?? false) {
            $ungrouped = 'CASE WHEN n.target_type IS NULL OR n.target_id IS NULL THEN n.id ELSE 0 END';
            $groups = (clone $query)->selectRaw(
                'MAX(n.id) AS latest_id, COUNT(*) AS item_count, SUM(CASE WHEN r.read_at IS NULL THEN 1 ELSE 0 END) AS group_unread_count'
            )->groupBy('n.target_type', 'n.target_id')->groupByRaw($ungrouped);
            $query->joinSub($groups, 'notification_groups', 'notification_groups.latest_id', '=', 'n.id');
            array_push($columns, 'notification_groups.item_count', 'notification_groups.group_unread_count');
        }
        $items = $query->orderByDesc('n.id')->paginate(25, $columns);

        return response()->json(['unread_count' => $total, 'notifications' => $items])->header('Cache-Control', 'private, no-store');
    }

    public function realtime(Request $request)
    {
        $data = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
            'active_conversation' => ['nullable', 'integer', 'min:1'],
        ]);
        $user = (int) $request->user()->id;
        $query = $this->query($user);
        $cursor = max((int) ($data['after'] ?? 0), (int) (clone $query)->max('n.id'));
        $unread = $query->whereNull('r.read_at');
        $popup = isset($data['after']) && (clone $unread)
            ->where('n.id', '>', (int) $data['after'])->where('n.id', '<=', $cursor)
            ->where(function ($scope) use ($user, $data) {
                $scope->whereNull('n.target_type')->orWhere('n.target_type', '!=', 'conversation')
                    ->orWhere(function ($chat) use ($user, $data) {
                        $chat->where('n.target_type', 'conversation')
                            ->when(isset($data['active_conversation']),
                                fn ($query) => $query->where('n.target_id', '!=', (string) $data['active_conversation']))
                            ->whereExists(fn ($membership) => $membership->selectRaw('1')->from('conversation_members as m')
                                ->whereRaw('CAST(m.conversation_id AS CHAR) = n.target_id')->where('m.user_id', $user)
                                ->whereNull('m.left_at')->where('m.is_muted', false));
                    });
            })->exists();

        return response()->json(['cursor' => $cursor, 'unread_count' => $unread->count(), 'popup' => $popup])
            ->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $notification) {
        $user = (int) $request->user()->id;
        abort_unless($this->query($user)->where('n.id', $notification)->exists(), 404);
        DB::table('notification_recipients')->where('notification_id', $notification)->where('user_id', $user)->whereNull('read_at')->update(['read_at' => now()]);
        return response()->noContent();
    }
    public function readAll(Request $request) {
        DB::table('notification_recipients')->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);
        return response()->noContent();
    }
    public function open(Request $request, int $notification) {
        $user = (int) $request->user()->id;
        $result = $this->resolveDestination($user, $notification);
        abort_unless($result !== null, 404);
        DB::table('notification_recipients')->where('notification_id', $notification)->where('user_id', $user)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function resolveDestination(int $user, int $notification): ?array
    {
        $row = $this->query($user)->where('n.id', $notification)->first(['n.id', 'n.target_type', 'n.target_id', 'n.source_module_code', 'n.event_type', 'n.event_reference']);
        if (! $row) {
            return null;
        }
        $available = false;
        $messageId = null;
        if ($row->target_type === 'conversation') {
            $available = DirectMessagesController::canRead((int) $row->target_id, $user);
            if ($available && $row->source_module_code === 'messages' && $row->event_type === 'message.created'
                && ctype_digit((string) $row->event_reference)) {
                $messageId = DB::table('messages')->where('conversation_id', $row->target_id)
                    ->where('id', (int) $row->event_reference)->value('id');
            }
        } elseif ($row->target_type === 'support_ticket') {
            $ticket = DB::table('support_tickets')->where('id', $row->target_id)->first();
            $available = $ticket && SupportTicketController::canView($ticket, $user);
        } elseif ($row->target_type === 'creative_approval') {
            $role = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->where('user_roles.user_id', $user)->whereNull('ended_at')->whereIn('roles.code', ['admin', 'manager_creative_production', 'spv_creative_designer'])->exists();
            $available = $role && DB::table('creative_approval_requests')->where('id', $row->target_id)->where('status', 'pending')->exists();
        } elseif ($row->target_type === 'own_onboarding') {
            $available = (string) $user === (string) $row->target_id;
        }
        $result = ['available' => $available, 'target_type' => $available ? $row->target_type : null, 'target_id' => $available ? $row->target_id : null];
        if ($messageId !== null) {
            $result['message_id'] = $messageId;
        }
        return $result;
    }
}
