<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Builds the picture of a single operational day: every activity, its
 * current state, who touched it and when, plus what was handed over from
 * the previous day.
 */
class DailyBoard
{
    public function for(CarbonImmutable $day): array
    {
        $date = $day->toDateString();

        $updates = ActivityUpdate::query()
            ->where('activity_date', $date)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $updatesByActivity = $updates->groupBy('activity_id');

        // Activities shown: everything active, plus any archived
        // activity that still has updates on this day (history must not vanish).
        $activities = Activity::query()
            ->where(fn ($q) => $q->where('is_active', true)
                ->orWhereIn('id', $updatesByActivity->keys()))
            ->where('created_at', '<=', $day->endOfDay())
            ->get();

        $carriedOver = $this->outstandingBefore($day);

        $rows = $activities->map(function (Activity $activity) use ($updatesByActivity, $carriedOver) {
            /** @var Collection<int, ActivityUpdate> $history */
            $history = $updatesByActivity->get($activity->id, collect());
            $latest = $history->last();

            return (object) [
                'activity' => $activity,
                'history' => $history->reverse()->values(),
                'latest' => $latest,
                'status' => $latest?->status,
                'carried_over' => $carriedOver->get($activity->id),
            ];
        })->sortBy([
            fn ($a, $b) => $this->stateWeight($a) <=> $this->stateWeight($b),
            fn ($a, $b) => $a->activity->priority->weight() <=> $b->activity->priority->weight(),
            fn ($a, $b) => strcmp($a->activity->title, $b->activity->title),
        ])->values();

        $done = $rows->where('status', ActivityStatus::Done)->count();
        $pending = $rows->where('status', ActivityStatus::Pending)->count();
        $total = $rows->count();

        return [
            'rows' => $rows,
            'timeline' => $updates->reverse()->values(),
            'stats' => [
                'total' => $total,
                'done' => $done,
                'pending' => $pending,
                'untouched' => $total - $done - $pending,
                'updates' => $updates->count(),
                'personnel' => $updates->pluck('user_id')->unique()->count(),
                'completion' => $total > 0 ? (int) round($done / $total * 100) : 0,
            ],
            'handover' => $rows->filter(fn ($r) => $r->status !== ActivityStatus::Done && $r->carried_over)->values(),
        ];
    }

    /**
     * Activities whose most recent update before the given day left them
     * "pending": that is the work being handed over into this day, however
     * many days ago it was last touched. Keyed by activity id.
     *
     * @return Collection<int, ActivityUpdate>
     */
    public function outstandingBefore(CarbonImmutable $day): Collection
    {
        // Updates are append-only, so the highest id is the latest update.
        $latestIds = ActivityUpdate::query()
            ->selectRaw('MAX(id)')
            ->where('activity_date', '<', $day->toDateString())
            ->groupBy('activity_id');

        return ActivityUpdate::query()
            ->whereIn('id', $latestIds)
            ->where('status', ActivityStatus::Pending)
            ->get()
            ->keyBy('activity_id');
    }

    /** Pending first (needs attention), then not-yet-touched, then done. */
    private function stateWeight(object $row): int
    {
        return match ($row->status) {
            ActivityStatus::Pending => 0,
            null => 1,
            ActivityStatus::Done => 2,
        };
    }
}
