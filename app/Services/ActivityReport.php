<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Models\ActivityUpdate;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Queries activity history over a custom date range with optional filters.
 */
class ActivityReport
{
    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly ?int $activityId = null,
        public readonly ?int $userId = null,
        public readonly ?ActivityStatus $status = null,
        public readonly ?string $search = null,
    ) {}

    public static function fromFilters(array $filters): self
    {
        return new self(
            from: CarbonImmutable::parse($filters['from'])->startOfDay(),
            to: CarbonImmutable::parse($filters['to'])->startOfDay(),
            activityId: isset($filters['activity_id']) ? (int) $filters['activity_id'] : null,
            userId: isset($filters['user_id']) ? (int) $filters['user_id'] : null,
            status: isset($filters['status']) ? ActivityStatus::from($filters['status']) : null,
            search: $filters['q'] ?? null,
        );
    }

    public function query(): Builder
    {
        return ActivityUpdate::query()
            ->betweenDates($this->from->toDateString(), $this->to->toDateString())
            ->when($this->activityId, fn (Builder $q, int $id) => $q->where('activity_id', $id))
            ->when($this->userId, fn (Builder $q, int $id) => $q->where('user_id', $id))
            ->when($this->status, fn (Builder $q, ActivityStatus $s) => $q->where('status', $s))
            ->when($this->search, function (Builder $q, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $w) => $w
                    ->where('remark', 'like', $like)
                    ->orWhere('updater_name', 'like', $like)
                    ->orWhere('updater_staff_id', 'like', $like)
                    ->orWhereHas('activity', fn (Builder $a) => $a->where('title', 'like', $like)));
            });
    }

    public function entries(int $perPage = 25): LengthAwarePaginator
    {
        return $this->query()
            ->with('activity:id,title,category,is_active')
            ->orderByDesc('activity_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function summary(): array
    {
        $row = $this->query()
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as done', [ActivityStatus::Done->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [ActivityStatus::Pending->value])
            ->selectRaw('COUNT(DISTINCT user_id) as personnel')
            ->selectRaw('COUNT(DISTINCT activity_id) as activities')
            ->first();

        $total = (int) $row->total;

        return [
            'total' => $total,
            'done' => (int) $row->done,
            'pending' => (int) $row->pending,
            'personnel' => (int) $row->personnel,
            'activities' => (int) $row->activities,
            'done_rate' => $total > 0 ? (int) round($row->done / $total * 100) : 0,
            'days' => (int) $this->from->diffInDays($this->to) + 1,
        ];
    }

    /** Done/pending update counts for each day in the range (gaps filled). */
    public function daily(): Collection
    {
        $counts = $this->query()
            ->toBase()
            ->select('activity_date', 'status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('activity_date', 'status')
            ->get()
            ->groupBy(fn ($r) => CarbonImmutable::parse($r->activity_date)->toDateString());

        return collect(CarbonPeriod::create($this->from, $this->to))
            ->map(function ($date) use ($counts) {
                $day = $counts->get($date->toDateString(), collect());

                return (object) [
                    'date' => CarbonImmutable::parse($date),
                    'done' => (int) $day->firstWhere('status', ActivityStatus::Done->value)?->aggregate,
                    'pending' => (int) $day->firstWhere('status', ActivityStatus::Pending->value)?->aggregate,
                ];
            });
    }

    /** Per-activity breakdown, including each activity's final state in the range. */
    public function byActivity(): Collection
    {
        $latestIds = $this->query()->selectRaw('MAX(id)')->groupBy('activity_id');

        $latest = ActivityUpdate::query()->with('activity:id,title,category,is_active')->whereIn('id', $latestIds)->get()->keyBy('activity_id');

        return $this->query()
            ->toBase()
            ->select('activity_id')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as done', [ActivityStatus::Done->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [ActivityStatus::Pending->value])
            ->selectRaw('COUNT(DISTINCT activity_date) as days_touched')
            ->groupBy('activity_id')
            ->get()
            ->map(function ($row) use ($latest) {
                $last = $latest->get($row->activity_id);
                $row->latest = $last;
                $row->activity = $last?->activity;

                return $row;
            })
            ->sortByDesc('total')
            ->values();
    }

    /** Cap on the reporting window to keep queries cheap. */
    public const MAX_RANGE_DAYS = 366;
}
