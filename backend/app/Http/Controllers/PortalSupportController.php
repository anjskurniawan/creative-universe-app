<?php

namespace App\Http\Controllers;

use App\Services\Portal\PortalSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PortalSupportController
{
    public function __construct(private PortalSession $sessions) {}

    public function store(Request $request): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request): JsonResponse {
            abort_unless($current['state'] === 'completed', 403);
            $actor = $current['user']->id;
            $input = $request->validate([
                'key' => ['required', 'uuid'],
                'module' => ['required', 'string', 'max:60', 'regex:/\A[a-z0-9][a-z0-9_-]*\z/'],
                'summary' => ['required', 'string', 'max:200'],
                'description' => ['required', 'string', 'max:4000'],
                'steps' => ['nullable', 'string', 'max:4000'],
                'attachment' => ['missing'],
            ]) + ['steps' => null];
            $input['key'] = strtolower($input['key']);
            $created = DB::table('support_tickets')->insertOrIgnore($input + [
                'reporter_user_id' => $actor, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $ticket = DB::table('support_tickets')->where('reporter_user_id', $actor)->where('key', $input['key'])->first();
            abort_if($ticket === null, 409);
            foreach ($input as $field => $value) {
                abort_unless($value === $ticket->$field, 409);
            }
            if ($created) {
                DB::table('support_events')->insert(['ticket_id' => $ticket->id, 'actor_id' => $actor, 'status' => 'open', 'created_at' => now()]);
            }

            return response()->json(['id' => $ticket->id], $created ? 201 : 200);
        });
    }

    public function index(Request $request): JsonResponse
    {
        $current = $this->sessions->current($request);
        abort_unless($current['state'] === 'completed', 403);
        $actor = $current['user']->id;

        return response()->json(DB::table('support_tickets')->where('reporter_user_id', $actor)
            ->latest('id')->simplePaginate(25, ['id', 'module', 'summary', 'status', 'assignee_user_id']));
    }
}
