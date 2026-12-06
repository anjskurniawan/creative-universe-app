<?php

namespace App\Http\Controllers;

use App\Services\Portal\PortalAccountAccess;
use App\Services\Portal\PortalSession;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PortalRetailKvController
{
    public function __construct(private PortalSession $sessions, private PortalAccountAccess $accounts) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->visible($this->sessions->current($request))->orderByDesc('id')->paginate(25));
    }

    public function show(Request $request, int $task): JsonResponse
    {
        $row = $this->visible($this->sessions->current($request))->find($task);
        abort_if($row === null, 404);
        $row->people = DB::table('retail_kv_people')->where('task_id', $task)->orderBy('role')->orderBy('user_id')->get(['user_id', 'role']);
        $row->history = DB::table('retail_kv_events')->where('task_id', $task)->orderBy('id')->get(['actor_id', 'type', 'details', 'created_at'])
            ->map(function (object $event): object {
                $event->details = json_decode($event->details, true, flags: JSON_THROW_ON_ERROR);

                return $event;
            });

        return response()->json($row);
    }

    public function store(Request $request): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request): JsonResponse {
            $actor = $this->manager($current);
            $data = $request->validate([
                'key' => ['required', 'uuid'], 'store_id' => ['required', 'integer', 'exists:retail_stores,id'],
                'vendor_id' => ['required', 'integer', 'exists:retail_vendors,id'], 'title' => ['nullable', 'string', 'max:180'],
                'vendor_pic' => ['nullable', 'string', 'max:180'], 'deadline' => ['nullable', 'date_format:Y-m-d'],
                'assignees' => ['required', 'array', 'list', 'min:1'], 'assignees.*' => ['required', 'integer', 'distinct'],
                'cc' => ['sometimes', 'array', 'list'], 'cc.*' => ['required', 'integer', 'distinct'],
            ]);
            $assignees = array_map(intval(...), $data['assignees']);
            $cc = array_map(intval(...), $data['cc'] ?? []);
            sort($assignees);
            sort($cc);
            $values = [
                'store_id' => (int) $data['store_id'], 'vendor_id' => (int) $data['vendor_id'],
                'title' => $data['title'] ?? null, 'vendor_pic' => $data['vendor_pic'] ?? null, 'deadline' => $data['deadline'] ?? null,
            ];
            $fingerprint = hash('sha256', json_encode([$values, $assignees, $cc], JSON_THROW_ON_ERROR));
            $key = ['created_by' => $actor, 'create_key' => strtolower($data['key'])];
            $existing = DB::table('retail_kv_tasks')->where($key)->lockForUpdate()->first();
            if ($existing !== null) {
                abort_unless(hash_equals($existing->fingerprint, $fingerprint), 409);

                return response()->json(['id' => $existing->id]);
            }
            $this->validatePeople($assignees, $cc);
            $id = DB::table('retail_kv_tasks')->insertGetId($key + $values + ['fingerprint' => $fingerprint, 'created_at' => now(), 'updated_at' => now()]);
            $this->replacePeople($id, 'designer', $assignees);
            $this->replacePeople($id, 'cc', $cc);
            $this->event($id, $actor, 'created', $values + ['assignees' => $assignees, 'cc' => $cc]);

            return response()->json(['id' => $id], 201);
        });
    }

    public function people(Request $request, int $task): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $task): JsonResponse {
            $actor = $this->manager($current);
            $row = DB::table('retail_kv_tasks')->where('id', $task)->lockForUpdate()->first();
            abort_if($row === null, 404);
            $data = $request->validate([
                'assignees' => ['sometimes', 'required', 'array', 'list', 'min:1'], 'assignees.*' => ['required', 'integer', 'distinct'],
                'cc' => ['sometimes', 'array', 'list'], 'cc.*' => ['required', 'integer', 'distinct'],
            ]);
            abort_if($data === [], 422);
            $assignees = array_map(intval(...), $data['assignees'] ?? []);
            $cc = array_map(intval(...), $data['cc'] ?? []);
            $this->validatePeople($assignees, $cc);
            foreach (['assignees' => 'designer', 'cc' => 'cc'] as $field => $role) {
                if (array_key_exists($field, $data)) {
                    $this->replacePeople($task, $role, $field === 'cc' ? $cc : $assignees);
                }
            }
            $this->event($task, $actor, 'people_changed', $data);

            return response()->json(['id' => $task]);
        });
    }

    private function visible(array $current): Builder
    {
        abort_unless($current['state'] === 'completed', 403);
        $query = DB::table('retail_kv_tasks')->select(['id', 'store_id', 'vendor_id', 'title', 'vendor_pic', 'deadline', 'status', 'created_at']);
        if (! in_array($current['role'], PortalSession::CREATIVE_LEADERS, true)) {
            $query->whereIn('id', DB::table('retail_kv_people')->where('user_id', $current['user']->id)->select('task_id'));
        }

        return $query;
    }

    private function manager(array $current): int
    {
        abort_unless($current['state'] === 'completed' && $current['role'] === 'manager', 403);
        DB::table('users')->where('id', $current['user']->id)->lockForUpdate()->value('id');

        return $current['user']->id;
    }

    private function validatePeople(array $assignees, array $cc): void
    {
        abort_unless($this->accounts->activeAccounts()->whereIn('users.id', $assignees)->where('user_roles.role', 'creative_designer')->count() === count($assignees), 422);
        abort_unless($this->accounts->activeAccounts()->whereIn('users.id', $cc)->count() === count($cc), 422);
    }

    private function replacePeople(int $task, string $role, array $users): void
    {
        DB::table('retail_kv_people')->where(['task_id' => $task, 'role' => $role])->delete();
        foreach ($users as $user) {
            DB::table('retail_kv_people')->insert(['task_id' => $task, 'user_id' => $user, 'role' => $role]);
        }
    }

    private function event(int $task, int $actor, string $type, array $details): void
    {
        DB::table('retail_kv_events')->insert(['task_id' => $task, 'actor_id' => $actor, 'type' => $type, 'details' => json_encode($details, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
