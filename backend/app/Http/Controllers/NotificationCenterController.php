<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class NotificationCenterController extends Controller {
    private function query(int $user) {
        return DB::table('notifications as n')->join('notification_recipients as r', 'r.notification_id', '=', 'n.id')->where('r.user_id', $user);
    }
    public function index(Request $request) {
        $data = $request->validate(['unread' => ['nullable', 'boolean']]); $user = (int) $request->user()->id;
        $total = $this->query($user)->whereNull('r.read_at')->count();
        $items = $this->query($user)->when((bool) ($data['unread'] ?? false), fn ($q) => $q->whereNull('r.read_at'))
            ->orderByDesc('n.id')->paginate(25, ['n.id', 'n.source_module_code', 'n.event_type', 'n.title', 'n.summary', 'n.created_at', 'r.read_at']);
        return response()->json(['unread_count' => $total, 'notifications' => $items])->header('Cache-Control', 'private, no-store');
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
        $row = $this->query($user)->where('n.id', $notification)->first(['n.id', 'n.target_type', 'n.target_id']);
        abort_unless($row, 404);
        $available = false;
        if ($row->target_type === 'conversation') {
            $available = DB::table('conversation_members')->where('conversation_id', $row->target_id)->where('user_id', $user)->whereNull('left_at')->exists();
        } elseif ($row->target_type === 'creative_approval') {
            $role = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')->where('user_roles.user_id', $user)->whereNull('ended_at')->whereIn('roles.code', ['admin', 'manager_creative_production', 'spv_creative_designer'])->exists();
            $available = $role && DB::table('creative_approval_requests')->where('id', $row->target_id)->where('status', 'pending')->exists();
        } elseif ($row->target_type === 'own_onboarding') {
            $available = (string) $user === (string) $row->target_id;
        }
        DB::table('notification_recipients')->where('notification_id', $notification)->where('user_id', $user)->whereNull('read_at')->update(['read_at' => now()]);
        return response()->json(['available' => $available, 'target_type' => $available ? $row->target_type : null, 'target_id' => $available ? $row->target_id : null]);
    }
}
