<?php

namespace App\Http\Controllers;

use App\Services\Design\PortalDesignPlanning;
use App\Services\Design\PortalDesignRequestAccess;
use App\Services\Notifications\PortalNotificationStore;
use App\Services\Portal\PortalAccountAccess;
use App\Services\Portal\PortalSession;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PortalDesignRequestController
{
    public function __construct(
        private PortalSession $sessions,
        private PortalAccountAccess $accounts,
        private PortalDesignPlanning $planning,
        private PortalDesignRequestAccess $access,
        private PortalNotificationStore $notifications,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $current = $this->sessions->current($request);
        $status = $request->validate(['status' => ['sometimes', 'required', 'in:pending,returned,queued,working,paused,spv_review,spv_revision,orderer_review,minor_estimate,minor_queued,replacement,handoff']])['status'] ?? null;
        $list = $this->withBrief($this->access->visible($current))
            ->when($status !== null, fn (Builder $query) => $query->where('requests.status', $status))
            ->orderByDesc('requests.id')->paginate(25, ['requests.id', 'requests.status', 'requests.designer_id', 'briefs.title', 'requests.target_date']);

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
            $this->storeBrief($id, 1, $owner, $row->title, $row->brief, $row->reference_links);
            $this->record($id, 1, $owner, 'submitted');
            $this->notifications->designEvent($id, 1, PortalNotificationStore::DESIGN_BRIEF_READY, $row->designer_id);

            return $this->result($this->find($id), 201);
        });
    }

    public function show(Request $request, int $design): JsonResponse
    {
        return $this->result($this->participant($request, $design));
    }

    public function returnBrief(Request $request, int $design): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $design): JsonResponse {
            $row = $this->assigned($current, $design, lock: true);
            $input = $request->validate([
                'brief_version' => ['required', 'integer', 'min:1'], 'reason' => ['required', 'string', 'max:4000'],
            ]);
            abort_unless($row->brief_version === (int) $input['brief_version'], 409);
            if ($row->status === 'returned') {
                $reason = DB::table('design_request_events')->where([
                    'design_request_id' => $design, 'brief_version' => $row->brief_version, 'kind' => 'returned',
                ])->lockForUpdate()->value('reason');
                abort_unless($reason === $input['reason'], 409);

                return $this->result($row);
            }
            abort_unless($row->status === 'pending', 409);
            DB::table('design_requests')->where('id', $design)->update(['status' => 'returned']);
            $this->record($design, $row->brief_version, $row->designer_id, 'returned', $input['reason']);
            $this->notifications->designEvent($design, $row->brief_version, PortalNotificationStore::DESIGN_BRIEF_RETURNED, $row->user_id);

            return $this->result($this->find($design));
        });
    }

    public function resubmit(Request $request, int $design): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $design): JsonResponse {
            $owner = $this->owner($current);
            $row = $this->find($design, lock: true);
            abort_unless($row->user_id === $owner, 404);
            $input = $request->validate([
                'brief_version' => ['required', 'integer', 'min:1'], 'title' => ['required', 'string', 'max:255'],
                'brief' => ['required', 'string'],
                'reference_links' => ['sometimes', 'array', 'list'],
                'reference_links.*' => ['required', 'url:http,https', 'max:2048'],
                'requested_date' => ['sometimes', 'required', Rule::prohibitedIf($row->mode !== 'manual'), 'date_format:Y-m-d'],
            ]);
            $version = 1 + (int) $input['brief_version'];
            $links = $input['reference_links'] ?? json_decode($row->reference_links ?? '[]', true, flags: JSON_THROW_ON_ERROR);
            $requested = $input['requested_date'] ?? $row->requested_date;
            if ($row->brief_version === $version && in_array($row->status, ['pending', 'queued'], true)) {
                abort_unless($row->title === $input['title'] && $row->brief === $input['brief'] && $row->requested_date === $requested
                    && json_decode($row->reference_links ?? '[]', true, flags: JSON_THROW_ON_ERROR) === $links, 409);

                return $this->result($row);
            }
            abort_unless($row->brief_version + 1 === $version && $row->status === 'returned', 409);
            $plan = $this->planning->estimate($row->designer_id, $row->category_code);
            $target = $this->target($plan, $requested);
            $this->storeBrief($design, $version, $owner, $input['title'], $input['brief'], json_encode($links, JSON_THROW_ON_ERROR));
            DB::table('design_requests')->where('id', $design)->update([
                'status' => 'pending', 'brief_version' => $version, 'requested_date' => $requested,
                'target_date' => $target, 'submitted_at' => now(),
            ]);
            $this->record($design, $version, $owner, 'resubmitted');
            $this->notifications->designEvent($design, $version, PortalNotificationStore::DESIGN_BRIEF_READY, $row->designer_id);

            return $this->result($this->find($design));
        });
    }

    public function briefs(Request $request, int $design): JsonResponse
    {
        $this->participant($request, $design);
        $versions = DB::table('design_request_briefs')->where('design_request_id', $design)->orderByDesc('version')
            ->paginate(25, ['version', 'title', 'brief', 'reference_links', 'author_id', 'created_at'])
            ->through(function (object $version): object {
                $version->reference_links = json_decode($version->reference_links ?? '[]', true, flags: JSON_THROW_ON_ERROR);

                return $version;
            });

        return response()->json($versions);
    }

    public function history(Request $request, int $design): JsonResponse
    {
        $this->participant($request, $design);

        return response()->json(DB::table('design_request_events')->where('design_request_id', $design)->orderByDesc('id')
            ->paginate(25, ['kind', 'brief_version', 'actor_id', 'reason', 'created_at']));
    }

    public function updateTarget(Request $request, int $design): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $design): JsonResponse {
            $owner = $this->owner($current);
            $row = $this->find($design, lock: true);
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
        return $this->sessions->transaction($request, function (array $current) use ($request, $design): JsonResponse {
            $this->planning->lockDesigner($current['user']->id);
            $row = $this->assigned($current, $design, lock: true);
            $expected = $request->validate(['brief_version' => ['sometimes', 'required', 'integer', 'min:1']])['brief_version'] ?? 1;
            abort_unless($row->brief_version === (int) $expected, 409);
            if ($row->accepted_at !== null) {
                return $this->result($row);
            }
            abort_unless($row->status === 'pending' && $this->accounts->activeAccounts()->where('users.id', $row->user_id)->exists(), 409);
            $plan = $this->planning->estimate($row->designer_id, $row->category_code, $design, reserving: true);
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
            $this->record($design, $row->brief_version, $row->designer_id, 'accepted');
            $this->notifications->designEvent($design, $row->brief_version, PortalNotificationStore::DESIGN_BRIEF_ACCEPTED, $row->user_id);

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

    private function withBrief(Builder $requests): Builder
    {
        return $requests->join('design_request_briefs as briefs', fn ($join) => $join->on('briefs.design_request_id', '=', 'requests.id')
            ->on('briefs.version', '=', 'requests.brief_version'));
    }

    private function find(int $id, ?Builder $requests = null, bool $lock = false): object
    {
        $row = $this->withBrief($requests ?? $this->access->requests())->where('requests.id', $id)
            ->when($lock, fn (Builder $query) => $query->lockForUpdate())
            ->first(['requests.*', 'drafts.user_id', 'briefs.title', 'briefs.brief', 'drafts.mode', 'briefs.reference_links']);
        abort_if($row === null, 404);

        return $row;
    }

    private function assigned(array $current, int $design, bool $lock = false): object
    {
        abort_unless($current['state'] === 'completed' && in_array($current['role'], PortalDesignRequestAccess::DESIGNER_ROLES, true), 403);
        $row = $this->find($design, lock: $lock);
        abort_unless($row->designer_id === $current['user']->id, 404);

        return $row;
    }

    private function participant(Request $request, int $design): object
    {
        $current = $this->sessions->current($request);

        return $this->find($design, $this->access->visible($current));
    }

    private function storeBrief(int $design, int $version, int $author, string $title, string $brief, ?string $links): void
    {
        DB::table('design_request_briefs')->insert([
            'design_request_id' => $design, 'version' => $version, 'author_id' => $author,
            'title' => $title, 'brief' => $brief, 'reference_links' => $links, 'created_at' => now(),
        ]);
    }

    private function record(int $design, int $version, int $actor, string $kind, ?string $reason = null): void
    {
        DB::table('design_request_events')->insert([
            'design_request_id' => $design, 'brief_version' => $version, 'actor_id' => $actor,
            'kind' => $kind, 'reason' => $reason, 'created_at' => now(),
        ]);
    }

    private function result(object $row, int $status = 200): JsonResponse
    {
        return response()->json([
            'id' => $row->id, 'status' => $row->status, 'brief_version' => $row->brief_version, 'title' => $row->title, 'brief' => $row->brief,
            'reference_links' => json_decode($row->reference_links ?? '[]', true, flags: JSON_THROW_ON_ERROR),
            'mode' => $row->mode, 'requested_date' => $row->requested_date, 'target_date' => $row->target_date,
            'designer_id' => $row->designer_id, 'category_code' => $row->category_code, 'conversation_id' => $row->conversation_id,
        ], $status);
    }
}
