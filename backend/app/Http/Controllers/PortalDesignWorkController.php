<?php

namespace App\Http\Controllers;

use App\Services\Design\PortalDesignPlanning;
use App\Services\Design\PortalDesignRequestAccess;
use App\Services\Portal\PortalSession;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class PortalDesignWorkController
{
    public function __construct(private PortalSession $sessions, private PortalDesignRequestAccess $access, private PortalDesignPlanning $planning) {}

    public function start(Request $request, int $design): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($design): JsonResponse {
            $task = $this->assigned($current, $design);
            $active = DB::table('design_work_sessions')->where('active_designer_id', $task->designer_id)->first();
            if ($task->status === 'working' && $active?->design_request_id === $design) {
                return $this->state($task);
            }
            abort_if($active !== null, 409, 'The Designer already has an active timer.');
            abort_unless(in_array($task->status, ['queued', 'paused', 'spv_revision'], true) && $task->accepted_minutes > 0, 409);
            $this->requireNext($task);
            $at = CarbonImmutable::now('UTC');
            $changes = ['status' => 'working'];
            if ($task->first_started_at === null) {
                $changes += ['first_started_at' => $at, 'sla_due_at' => $this->planning->dueAt($task->designer_id, $task->accepted_minutes, $at)];
            }
            DB::table('design_work_sessions')->insert([
                'design_request_id' => $design, 'designer_id' => $task->designer_id, 'active_designer_id' => $task->designer_id,
                'kind' => $task->status === 'spv_revision' ? 'spv_revision' : 'production', 'started_at' => $at,
            ]);
            DB::table('design_requests')->where('id', $design)->update($changes);

            return $this->state($this->task($design));
        });
    }

    public function submitOutput(Request $request, int $design): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $design): JsonResponse {
            $task = $this->assigned($current, $design);
            $input = $request->validate(['key' => ['required', 'uuid'], 'output' => ['required', 'string', 'max:10000']]);
            $key = strtolower($input['key']);
            $outputs = DB::table('design_outputs')->where('design_request_id', $design);
            $existing = (clone $outputs)->where('submit_key', $key)->first();
            if ($existing !== null) {
                abort_unless($existing->author_id === $task->designer_id && $existing->output === $input['output'], 409);

                return $this->state($task, $existing->version);
            }
            abort_unless($task->status === 'working', 409);
            $active = DB::table('design_work_sessions')->where(['design_request_id' => $design, 'active_designer_id' => $task->designer_id])->first();
            abort_if($active === null, 409);
            $version = 1 + (int) $outputs->max('version');
            $at = now();
            DB::table('design_outputs')->insert([
                'design_request_id' => $design, 'version' => $version, 'author_id' => $task->designer_id,
                'submit_key' => $key, 'output' => $input['output'], 'submitted_at' => $at,
            ]);
            $this->stopTimer($active->id, 'output_submitted');
            DB::table('design_requests')->where('id', $design)->update(['status' => 'spv_review']);

            return $this->state($this->task($design), $version, 201);
        });
    }

    public function review(Request $request, int $design): JsonResponse
    {
        return $this->sessions->transaction($request, function (array $current) use ($request, $design): JsonResponse {
            abort_unless($current['state'] === 'completed' && $current['role'] === 'spv', 403);
            $task = $this->task($design);
            $reviewer = $current['user']->id;
            $input = $request->validate([
                'version' => ['required', 'integer', 'min:1'], 'decision' => ['required', 'in:approve,revise'],
                'reason' => ['required_if:decision,revise', 'nullable', 'string', 'max:4000'],
            ]);
            $version = (int) $input['version'];
            $reason = $input['reason'] ?? null;
            $key = ['design_request_id' => $design, 'version' => $version];
            abort_unless(DB::table('design_outputs')->where($key)->exists(), 404);
            $existing = DB::table('design_output_reviews')->where($key)->first();
            if ($existing !== null) {
                abort_unless($existing->reviewer_id === $reviewer && $existing->decision === $input['decision'] && $existing->reason === $reason, 409);

                return $this->state($task, $version);
            }
            abort_unless($task->status === 'spv_review' && (int) DB::table('design_outputs')->where('design_request_id', $design)->max('version') === $version, 409);
            $at = now();
            DB::table('design_output_reviews')->insert($key + [
                'reviewer_id' => $reviewer, 'decision' => $input['decision'], 'reason' => $reason, 'reviewed_at' => $at,
            ]);
            if ($input['decision'] === 'approve') {
                $changes = ['status' => 'orderer_review'];
                if ($task->first_delivered_at === null) {
                    $changes += ['first_delivered_at' => $at, 'first_delivered_version' => $version];
                }
            } else {
                $changes = ['status' => 'spv_revision'];
                $this->pauseForRevision($task->designer_id, $design);
            }
            DB::table('design_requests')->where('id', $design)->update($changes);

            return $this->state($this->task($design), $version);
        });
    }

    public function outputs(Request $request, int $design): JsonResponse
    {
        $current = $this->sessions->current($request);
        $task = $this->readable($current, $design);
        $outputs = DB::table('design_outputs as outputs')->where('outputs.design_request_id', $design)
            ->leftJoin('design_output_reviews as reviews', fn ($join) => $join->on('reviews.design_request_id', '=', 'outputs.design_request_id')
                ->on('reviews.version', '=', 'outputs.version'));
        if ($current['user']->id === $task->user_id) {
            $outputs->where('reviews.decision', 'approve');
        }

        return response()->json($outputs->orderByDesc('outputs.version')->paginate(25, [
            'outputs.version', 'outputs.author_id', 'outputs.output', 'outputs.submitted_at',
            'reviews.decision', 'reviews.reviewed_at',
        ]));
    }

    public function timing(Request $request, int $design): JsonResponse
    {
        $task = $this->readable($this->sessions->current($request), $design);
        $sessions = DB::table('design_work_sessions')->where('design_request_id', $design)->orderByDesc('id')
            ->paginate(25, ['designer_id', 'kind', 'started_at', 'ended_at', 'end_reason', 'trigger_design_id']);

        return response()->json($this->fields($task) + ['work_sessions' => $sessions]);
    }

    private function requireNext(object $task): void
    {
        $queue = DB::table('design_requests')->where('designer_id', $task->designer_id);
        $revision = (clone $queue)->where('status', 'spv_revision')
            ->orderBy(DB::table('design_output_reviews')->whereColumn('design_request_id', 'design_requests.id')->selectRaw('max(reviewed_at)'))
            ->orderBy('id')->value('id');
        if ($revision !== null) {
            abort_unless($revision === $task->id, 409, 'An internal revision takes precedence.');
        } elseif ($task->status === 'queued') {
            $head = $queue->where('status', 'queued')->orderBy('accepted_quadrant')->orderBy('accepted_at')->orderBy('target_date')->orderBy('id')->value('id');
            abort_unless($head === $task->id, 409, 'A queued request takes precedence.');
        }
    }

    private function pauseForRevision(int $designer, int $design): void
    {
        $active = DB::table('design_work_sessions')->where(['active_designer_id' => $designer, 'kind' => 'production'])->first();
        if ($active !== null) {
            $this->stopTimer($active->id, 'paused_for_revision', $design);
            DB::table('design_requests')->where('id', $active->design_request_id)->update(['status' => 'paused']);
        }
    }

    private function stopTimer(int $session, string $reason, ?int $trigger = null): void
    {
        DB::table('design_work_sessions')->where('id', $session)->update([
            'active_designer_id' => null, 'ended_at' => now(), 'end_reason' => $reason, 'trigger_design_id' => $trigger,
        ]);
    }

    private function assigned(array $current, int $design): object
    {
        abort_unless($current['state'] === 'completed' && in_array($current['role'], PortalDesignRequestAccess::DESIGNER_ROLES, true), 403);
        $task = $this->task($design);
        abort_unless($task->designer_id === $current['user']->id, 404);

        return $task;
    }

    private function readable(array $current, int $design): object
    {
        abort_unless($current['state'] === 'completed', 403);
        if (in_array($current['role'], ['admin', ...PortalSession::CREATIVE_LEADERS], true)) {
            return $this->task($design);
        }
        $row = $this->access->visible($current)->where('requests.id', $design)->first(['requests.*', 'drafts.user_id']);
        abort_if($row === null, 404);

        return $row;
    }

    private function task(int $design): object
    {
        $row = $this->access->requests()->where('requests.id', $design)->first(['requests.*', 'drafts.user_id']);
        abort_if($row === null, 404);

        return $row;
    }

    private function state(object $task, ?int $version = null, int $status = 200): JsonResponse
    {
        return response()->json($this->fields($task) + ['output_version' => $version], $status);
    }

    private function fields(object $task): array
    {
        return [
            'id' => $task->id, 'status' => $task->status, 'first_started_at' => $task->first_started_at, 'sla_due_at' => $task->sla_due_at,
            'first_delivered_at' => $task->first_delivered_at, 'first_delivered_version' => $task->first_delivered_version,
            'sla_met' => $task->first_delivered_at === null ? null : $task->first_delivered_at <= $task->sla_due_at,
        ];
    }
}
