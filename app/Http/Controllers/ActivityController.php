<?php

namespace App\Http\Controllers;

use App\Enums\ActivityPriority;
use App\Http\Requests\ActivityRequest;
use App\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:64'],
            'state' => ['nullable', 'in:active,archived,all'],
        ]);
        $state = $filters['state'] ?? 'active';

        $activities = Activity::query()
            ->with('creator:id,name')
            ->withCount('updates')
            ->withMax('updates', 'created_at')
            ->when($state === 'active', fn ($q) => $q->where('is_active', true))
            ->when($state === 'archived', fn ($q) => $q->where('is_active', false))
            ->when($filters['category'] ?? null, fn ($q, $c) => $q->where('category', $c))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('description', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->orderBy('category')
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString();

        return view('activities.index', [
            'activities' => $activities,
            'categories' => $this->categories(),
            'filters' => $filters + ['state' => $state],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Activity::class);

        return view('activities.form', [
            'activity' => new Activity(['priority' => ActivityPriority::Normal]),
            'categories' => $this->categories(),
        ]);
    }

    public function store(ActivityRequest $request): RedirectResponse
    {
        $activity = Activity::create($request->validated() + ['created_by' => $request->user()->id]);

        return redirect()->route('activities.show', $activity)
            ->with('status', 'Activity added. It now appears on the daily board.');
    }

    public function show(Activity $activity): View
    {
        $updates = $activity->updates()
            ->orderByDesc('activity_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(30);

        return view('activities.show', [
            'activity' => $activity->load('creator'),
            'updates' => $updates,
            'groupedUpdates' => $updates->getCollection()->groupBy(fn ($u) => $u->activity_date->toDateString()),
        ]);
    }

    public function edit(Activity $activity): View
    {
        $this->authorize('update', $activity);

        return view('activities.form', ['activity' => $activity, 'categories' => $this->categories()]);
    }

    public function update(ActivityRequest $request, Activity $activity): RedirectResponse
    {
        $activity->update($request->validated());

        return redirect()->route('activities.show', $activity)->with('status', 'Activity saved.');
    }

    public function toggleArchive(Activity $activity): RedirectResponse
    {
        $this->authorize('archive', $activity);

        $activity->update(['is_active' => ! $activity->is_active]);

        return back()->with('status', $activity->is_active
            ? 'Activity restored to the daily board.'
            : 'Activity archived. Its history is kept for reporting.');
    }

    /** @return array<int, string> */
    private function categories(): array
    {
        return collect(Activity::CATEGORIES)
            ->merge(Activity::query()->distinct()->pluck('category'))
            ->unique()->sort()->values()->all();
    }
}
