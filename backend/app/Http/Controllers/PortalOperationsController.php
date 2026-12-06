<?php

namespace App\Http\Controllers;

use App\Services\Portal\PortalSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PortalOperationsController
{
    public function __construct(private PortalSession $sessions) {}

    public function activity(Request $request): JsonResponse
    {
        $current = $this->sessions->current($request);
        abort_unless($current['state'] === 'completed' && $current['role'] === 'admin' && $current['provider'] === 'local', 403);
        $input = $request->validate([
            'actor_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'target_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'action' => ['sometimes', 'required', 'string', 'max:32'],
            'from' => ['sometimes', 'required', 'date_format:Y-m-d H:i:s'],
            'to' => ['sometimes', 'required', 'date_format:Y-m-d H:i:s', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]);
        $events = DB::table('account_admin_events')
            ->when(isset($input['actor_id']), fn ($query) => $query->where('actor_id', $input['actor_id']))
            ->when(isset($input['target_id']), fn ($query) => $query->where('user_id', $input['target_id']))
            ->when(isset($input['action']), fn ($query) => $query->where('action', $input['action']))
            ->when(isset($input['from']), fn ($query) => $query->where('created_at', '>=', $input['from']))
            ->when(isset($input['to']), fn ($query) => $query->where('created_at', '<=', $input['to']))
            ->orderByDesc('id')->paginate(25, ['id', 'actor_id', 'user_id as target_id', 'action', 'reason', 'created_at']);

        return response()->json($events)->header('Cache-Control', 'private, no-store');
    }
}
