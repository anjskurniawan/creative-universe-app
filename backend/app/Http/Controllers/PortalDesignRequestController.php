<?php

namespace App\Http\Controllers;

use App\Services\Design\PortalDesignPlanning;
use App\Services\Portal\PortalAccountAccess;
use App\Services\Portal\PortalSession;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PortalDesignRequestController
{
    public function __construct(private PortalSession $sessions, private PortalAccountAccess $accounts, private PortalDesignPlanning $planning) {}

    public function index(Request $request): JsonResponse
    {
        $current = $this->sessions->current($request);
        abort_unless($current['state'] === 'completed', 403);
        $actor = $current['user']->id;
        $status = $request->validate(['status' => ['sometimes', 'required', 'in:pending,queued']])['status'] ?? null;
        $list = $this->requests()
            ->where(fn (Builder $query) => $query->where('drafts.user_id', $actor)->orWhere('requests.designer_id', $actor))
            ->when($status !== null, fn (Builder $query) => $query->where('requests.status', $status))
            ->orderByDesc('requests.id')->paginate(25, ['requests.id', 'requests.status', 'requests.designer_id', 'drafts.title', 'requests.target_date']);

        return response()->json($list);
    }

    public function estimate(Request $request, int $draft): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($draft): JsonResponse {
            $owner = $this->owner($current);
            $row = $this->draft($draft, $owner);
            abort_if(DB::table('design_requests')->where('draft_id', $draft)->exists(), 409);
            $plan = $this->planDraft($row, $owner);
            $earliest = $plan['earliest_date'];

            return response()->json([
                'earliest_date' => $earliest,
                'manual_feasible' => $row->requested_date === null ? null : $earliest !== null && $row->requested_date >= $earliest,
            ]);
        });
    }

    public function submit(Request $request, int $draft): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $draft): JsonResponse {
            $owner = $this->owner($current);
            $row = $this->draft($draft, $owner);
            $revision = (int) $request->validate(['revision' => ['required', 'integer', 'min:1']])['revision'];
            abort_unless($row->revision === $revision, 409);
            $existing = DB::table('design_requests')->where('draft_id', $draft)->value('id');
            if ($existing !== null) {
                return $this->result($this->find($existing));
            }
            if ($row->title === null || $row->brief === null || $row->mode === null
                || ($row->mode === 'manual') !== ($row->requested_date !== null)) {
                throw ValidationException::withMessages(['draft' => 'Complete the title, brief and deadline selection.']);
            }
            $plan = $this->planDraft($row, $owner);
            $id = DB::table('design_requests')->insertGetId([
                'draft_id' => $draft, 'designer_id' => $row->designer_id, 'category_code' => $row->category_code,
                'status' => 'pending', 'requested_date' => $row->requested_date, 'target_date' => $this->target($plan, $row->requested_date),
                'submitted_at' => now(),
            ]);

            return $this->result($this->find($id), 201);
        });
    }

    public function show(Request $request, int $design): JsonResponse
    {
        $current = $this->sessions->current($request);
        abort_unless($current['state'] === 'completed', 403);
        $row = $this->find($design);
        abort_unless($row->user_id === $current['user']->id || $row->designer_id === $current['user']->id, 404);

        return $this->result($row);
    }

    public function updateTarget(Request $request, int $design): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $design): JsonResponse {
            $owner = $this->owner($current);
            $row = $this->find($design);
            abort_unless($row->user_id === $owner, 404);
            abort_unless($row->status === 'pending' && $row->mode === 'manual', 409);
            $date = $request->validate(['requested_date' => ['required', 'date_format:Y-m-d']])['requested_date'];
            $plan = $this->planning->estimate($row->designer_id, $row->category_code, $design);
            DB::table('design_requests')->where('id', $design)->update(['requested_date' => $date, 'target_date' => $this->target($plan, $date)]);

            return $this->result($this->find($design));
        });
    }

    public function accept(Request $request, int $design): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($design): JsonResponse {
            abort_unless($current['state'] === 'completed' && in_array($current['role'], ['creative_designer', 'spv'], true), 403);
            $row = $this->find($design);
            abort_unless($row->designer_id === $current['user']->id, 404);
            if ($row->status === 'queued') {
                return $this->result($row);
            }
            abort_unless($row->status === 'pending' && $this->accounts->activeAccounts()->where('users.id', $row->user_id)->exists(), 409);
            $plan = $this->planning->estimate($row->designer_id, $row->category_code, $design);
            $target = $this->target($plan, $row->requested_date);
            $conversation = DB::table('conversations')->insertGetId(['type' => 'design', 'created_at' => now(), 'last_activity_at' => now()]);
            DB::table('conversation_members')->insert([
                ['conversation_id' => $conversation, 'user_id' => $row->user_id],
                ['conversation_id' => $conversation, 'user_id' => $row->designer_id],
            ]);
            $allocations = [];
            foreach ($plan['slots'] as $date => $minutes) {
                $allocations[] = ['design_request_id' => $design, 'work_date' => $date, 'minutes' => $minutes];
            }
            DB::table('design_request_allocations')->insert($allocations);
            DB::table('design_requests')->where('id', $design)->update([
                'status' => 'queued', 'target_date' => $target, 'accepted_minutes' => $plan['policy']['minutes'],
                'accepted_quadrant' => $plan['policy']['quadrant'], 'revision_limit' => $plan['policy']['revisions'],
                'conversation_id' => $conversation, 'accepted_at' => now(),
            ]);

            return $this->result($this->find($design));
        });
    }

    private function planDraft(object $row, int $owner): array
    {
        if ($row->category_code === null || $row->designer_id === null || $row->designer_id === $owner) {
            throw ValidationException::withMessages(['designer_id' => 'Select a category and another Designer.']);
        }

        return $this->planning->estimate($row->designer_id, $row->category_code);
    }

    private function target(array $plan, ?string $requested): string
    {
        $earliest = $plan['earliest_date'];
        if ($earliest === null || ($requested !== null && $requested < $earliest)) {
            throw new HttpResponseException(response()->json([
                'message' => 'The requested deadline cannot be met.',
                'errors' => ['requested_date' => ['Choose a feasible deadline.']],
                'earliest_date' => $earliest,
            ], 422));
        }

        return $requested ?? $earliest;
    }

    private function owner(array $current): int
    {
        abort_unless($current['state'] === 'completed' && $this->accounts->canDraftDesign($current['role']), 403);

        return $current['user']->id;
    }

    private function draft(int $id, int $owner): object
    {
        $draft = DB::table('design_request_drafts')->where('user_id', $owner)->find($id);
        abort_if($draft === null, 404);

        return $draft;
    }

    private function requests(): Builder
    {
        return DB::table('design_requests as requests')->join('design_request_drafts as drafts', 'drafts.id', '=', 'requests.draft_id');
    }

    private function find(int $id): object
    {
        $row = $this->requests()->where('requests.id', $id)->first(['requests.*', 'drafts.user_id', 'drafts.title', 'drafts.brief', 'drafts.mode', 'drafts.reference_links']);
        abort_if($row === null, 404);

        return $row;
    }

    private function result(object $row, int $status = 200): JsonResponse
    {
        return response()->json([
            'id' => $row->id, 'status' => $row->status, 'title' => $row->title, 'brief' => $row->brief,
            'reference_links' => json_decode($row->reference_links ?? '[]', true, flags: JSON_THROW_ON_ERROR),
            'mode' => $row->mode, 'requested_date' => $row->requested_date, 'target_date' => $row->target_date,
            'designer_id' => $row->designer_id, 'category_code' => $row->category_code, 'conversation_id' => $row->conversation_id,
        ], $status);
    }
}
