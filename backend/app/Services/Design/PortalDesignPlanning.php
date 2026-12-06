<?php

namespace App\Services\Design;

use App\Services\Portal\PortalAccountAccess;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PortalDesignPlanning
{
    public function __construct(private DesignCapacity $capacity, private PortalAccountAccess $accounts) {}

    public function estimate(int $designer, string $category, ?int $request = null): array
    {
        $calendar = config('app.development_design_calendar');
        abort_unless(is_array($calendar) && is_array($calendar['categories'] ?? null) && is_array($calendar['holidays'] ?? null), 503, 'Design planning is not configured.');
        $unavailable = $calendar['unavailable'][$designer] ?? [];
        abort_unless(is_array($unavailable), 503, 'The Designer calendar is not configured.');
        $policy = $this->policy($calendar['categories'][$category] ?? null);
        if ($policy === null || ! in_array($designer, $policy['designers'], true)
            || ! $this->accounts->activeAccounts()->where('users.id', $designer)->whereIn('user_roles.role', PortalDesignRequestAccess::DESIGNER_ROLES)->exists()) {
            throw ValidationException::withMessages(['designer_id' => 'The Designer or category is unavailable.']);
        }

        $now = CarbonImmutable::now('Asia/Jakarta');
        $start = $now->startOfDay();
        $booked = DB::table('design_request_allocations as slots')->join('design_requests as requests', 'requests.id', '=', 'slots.design_request_id')
            ->where('requests.designer_id', $designer)->where('slots.work_date', '>=', $start->toDateString())
            ->selectRaw('slots.work_date, sum(slots.minutes) as minutes')->groupBy('slots.work_date')->pluck('minutes', 'work_date')->all();
        $submitted = $request === null ? null : DB::table('design_requests')->where('id', $request)->value('submitted_at');
        $pendingMinutes = 0;
        $pending = DB::table('design_requests')->where('designer_id', $designer)->where('status', 'pending')
            ->when($request !== null, fn ($query) => $query->where('id', '!=', $request))->get(['id', 'category_code', 'submitted_at']);
        foreach ($pending as $row) {
            $other = $this->policy($calendar['categories'][$row->category_code] ?? null);
            abort_if($other === null, 409, 'A pending brief is missing its category policy.');
            $earlier = $submitted === null || [$row->submitted_at, $row->id] < [$submitted, $request];
            if ($other['quadrant'] < $policy['quadrant'] || ($other['quadrant'] === $policy['quadrant'] && $earlier)) {
                $pendingMinutes += $other['minutes'];
            }
        }
        $slots = $this->capacity->project($start, function (CarbonImmutable $day) use ($now, $start, $calendar, $unavailable): int {
            $daily = $this->capacity->dayMinutes($day, $calendar['holidays'], $unavailable);
            if ($daily === 0 || ! $day->isSameDay($start)) {
                return $daily;
            }
            $end = $day->setHour($day->isSaturday() ? 14 : 16);
            $workStart = $now->max($day->setHour(8));

            // Keep the full flexible break in today's estimate because break time is not recorded.
            return max(0, min($daily, (int) floor($workStart->diffInMinutes($end)) - 60));
        }, $booked, $pendingMinutes, $policy['minutes']);

        return ['earliest_date' => array_key_last($slots), 'slots' => $slots, 'policy' => $policy];
    }

    private function policy(mixed $value): ?array
    {
        if (! is_array($value) || ! is_int($value['minutes'] ?? null) || $value['minutes'] < 1
            || ! in_array($value['quadrant'] ?? null, [1, 2, 3, 4], true)
            || ! is_int($value['revisions'] ?? null) || $value['revisions'] < 0 || $value['revisions'] > 255
            || ! is_array($value['designers'] ?? null)) {
            return null;
        }

        return $value;
    }
}
