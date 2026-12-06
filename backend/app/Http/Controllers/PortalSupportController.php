<?php

namespace App\Http\Controllers;

use App\Services\Portal\PortalSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

    public function queue(Request $request): JsonResponse
    {
        $current = $this->sessions->current($request);
        abort_unless($current['state'] === 'completed' && $this->staff($current), 403);
        $input = $request->validate([
            'status' => ['sometimes', 'required', Rule::in(['open', 'processing', 'waiting', 'resolved'])],
            'q' => ['sometimes', 'required', 'string', 'max:200'],
        ]);

        return response()->json(DB::table('support_tickets')
            ->when(isset($input['status']), fn ($query) => $query->where('status', $input['status']))
            ->when(isset($input['q']), fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('summary', '%'.$input['q'].'%')->orWhere('id', ctype_digit($input['q']) ? (int) $input['q'] : -1)))
            ->orderBy('id')->paginate(25, ['id', 'summary', 'module', 'status', 'assignee_user_id', 'created_at']));
    }

    public function show(Request $request, int $ticket): JsonResponse
    {
        $current = $this->sessions->current($request);
        abort_unless($current['state'] === 'completed', 403);
        $row = DB::table('support_tickets')->where('id', $ticket)->first();
        abort_if($row === null, 404);
        abort_unless($row->reporter_user_id === $current['user']->id || $this->staff($current), 404);
        $result = (array) $row;
        unset($result['key']);
        if (! in_array($current['user']->id, [$row->reporter_user_id, $row->assignee_user_id], true)) {
            unset($result['conversation_id']);
        }
        $columns = ['status', 'actor_id', 'created_at'];
        if ($this->staff($current)) {
            $columns[] = 'note';
        }
        $result['history'] = DB::table('support_events')->where('ticket_id', $ticket)->orderBy('id')->get($columns);

        return response()->json($result);
    }

    private function staff(array $current): bool
    {
        return in_array($current['role'], ['admin', ...PortalSession::CREATIVE_LEADERS], true);
    }
}
