<x-layouts.app title="Activities">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Activities</h1>
            <p class="mt-1 text-sm text-slate-500">The routine checks the team tracks every day.</p>
        </div>
        <a href="{{ route('activities.create') }}" class="btn-primary">+ New activity</a>
    </div>

    <form method="GET" class="mt-6 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search activities…" class="input w-full sm:w-64">
        <select name="category" class="input w-auto">
            <option value="">All categories</option>
            @foreach ($categories as $c)<option @selected(($filters['category'] ?? '') === $c)>{{ $c }}</option>@endforeach
        </select>
        <select name="state" class="input w-auto">
            @foreach (['active' => 'Active', 'archived' => 'Archived', 'all' => 'All'] as $k => $l)<option value="{{ $k }}" @selected($filters['state'] === $k)>{{ $l }}</option>@endforeach
        </select>
        <button class="btn-ghost">Filter</button>
    </form>

    <div class="card mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr>
                <th class="th">Activity</th><th class="th">Category</th><th class="th">Priority</th>
                <th class="th">Updates</th><th class="th">Last update</th><th class="th"></th>
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($activities as $a)
                    <tr @class(['opacity-60' => ! $a->is_active])>
                        <td class="td">
                            <a href="{{ route('activities.show', $a) }}" class="font-medium text-slate-900 hover:underline">{{ $a->title }}</a>
                            <p class="text-xs text-slate-500">Added by {{ $a->creator->name }}@unless($a->is_active) · Archived @endunless</p>
                        </td>
                        <td class="td text-slate-600">{{ $a->category }}</td>
                        <td class="td"><span class="rounded px-1.5 py-0.5 text-xs font-medium {{ $a->priority->badgeClasses() }}">{{ $a->priority->label() }}</span></td>
                        <td class="td tabular-nums">{{ $a->updates_count }}</td>
                        <td class="td text-slate-600">{{ $a->updates_max_created_at ? \Carbon\CarbonImmutable::parse($a->updates_max_created_at)->diffForHumans() : 'Never' }}</td>
                        <td class="td text-right whitespace-nowrap">
                            @can('update', $a)<a href="{{ route('activities.edit', $a) }}" class="text-sm font-medium text-emerald-700 hover:underline">Edit</a>@endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td py-10 text-center text-slate-500">No activities match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $activities->links() }}</div>
</x-layouts.app>
