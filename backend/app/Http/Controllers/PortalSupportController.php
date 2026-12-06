<?php

namespace App\Http\Controllers;

use App\Services\Notifications\PortalNotificationStore;
use App\Services\Portal\PortalSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class PortalSupportController
{
    public function __construct(private PortalSession $sessions, private PortalNotificationStore $notifications) {}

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
        $result['reporter_replied'] = $row->status === 'waiting' && DB::table('messages')
            ->where('conversation_id', $row->conversation_id)->where('sender_id', $row->reporter_user_id)
            ->where('id', '>', $row->waiting_after_message_id ?? 0)->exists();
        unset($result['key']);
        if (! in_array($current['user']->id, [$row->reporter_user_id, $row->assignee_user_id], true)) {
            unset($result['conversation_id']);
        }
        $columns = ['status', 'actor_id', 'created_at', 'public_note'];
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

    public function status(Request $request, int $ticket): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $ticket): JsonResponse {
            abort_unless($current['state'] === 'completed' && $this->staff($current), 403);
            $row = DB::table('support_tickets')->where('id', $ticket)->lockForUpdate()->first();
            abort_if($row === null, 404);
            abort_unless($row->assignee_user_id === $current['user']->id, 403);
            $input = $request->validate(['key' => ['required', 'uuid'], 'status' => ['required', Rule::in(['processing', 'waiting', 'resolved'])], 'note' => ['required', 'string', 'max:4000']]);
            $key = strtolower($input['key']);
            $previous = DB::table('support_events')->where(['ticket_id' => $ticket, 'action_key' => $key])->first();
            if ($previous !== null) {
                abort_unless($previous->actor_id === $current['user']->id && $previous->status === $input['status'] && $previous->public_note === $input['note'], 409);

                return response()->json(['status' => $previous->status]);
            }
            abort_unless(in_array($row->status, ['processing', 'waiting'], true) && $row->status !== $input['status'], 409);
            DB::table('support_tickets')->where('id', $ticket)->update([
                'status' => $input['status'], 'updated_at' => now(),
                'waiting_after_message_id' => $input['status'] === 'waiting'
                    ? DB::table('messages')->where('conversation_id', $row->conversation_id)->max('id') : null,
            ]);
            $event = DB::table('support_events')->insertGetId(['ticket_id' => $ticket, 'actor_id' => $current['user']->id, 'status' => $input['status'], 'action_key' => $key, 'public_note' => $input['note'], 'created_at' => now()]);
            $this->notifications->supportEvent($ticket, $event, $row->reporter_user_id);

            return response()->json(['status' => $input['status']]);
        });
    }

    public function claim(Request $request, int $ticket): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($ticket): JsonResponse {
            abort_unless($current['state'] === 'completed' && $this->staff($current), 403);
            $row = DB::table('support_tickets')->where('id', $ticket)->lockForUpdate()->first();
            abort_if($row === null, 404);
            $actor = $current['user']->id;
            abort_if($row->reporter_user_id === $actor, 403);
            if ($row->assignee_user_id !== null) {
                abort_unless($row->assignee_user_id === $actor, 409);

                return response()->json(['conversation_id' => $row->conversation_id]);
            }
            abort_unless($row->status === 'open', 409);
            $conversation = DB::table('conversations')->insertGetId(['type' => 'support', 'created_at' => now(), 'last_activity_at' => now()]);
            foreach ([$actor, $row->reporter_user_id] as $user) {
                DB::table('conversation_members')->insert(['conversation_id' => $conversation, 'user_id' => $user]);
            }
            DB::table('support_tickets')->where('id', $ticket)->update(['assignee_user_id' => $actor, 'conversation_id' => $conversation, 'status' => 'processing', 'updated_at' => now()]);
            $event = DB::table('support_events')->insertGetId(['ticket_id' => $ticket, 'actor_id' => $actor, 'status' => 'processing', 'created_at' => now()]);
            $this->notifications->supportEvent($ticket, $event, $row->reporter_user_id);

            return response()->json(['conversation_id' => $conversation], 201);
        });
    }
}
