@php
    $max = max(1, $daily->max(fn ($d) => $d->done + $d->pending));
    $presets = [
        'Today' => [today(), today()],
        'Last 7 days' => [today()->subDays(6), today()],
        'Last 30 days' => [today()->subDays(29), today()],
        'This month' => [today()->startOfMonth(), today()],
        'Last month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
    ];
    $base = collect($filters)->except(['from', 'to'])->filter()->all();
@endphp
<x-layouts.app title="Reports">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Reports</h1>
            <p class="mt-1 text-sm text-slate-500">Activity history from {{ $report->from->format('j M Y') }} to {{ $report->to->format('j M Y') }}.</p>
        </div>
        <a href="{{ route('reports.export', request()->query()) }}" class="btn-ghost">
            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0-4-4m4 4 4-4M4 20h16"/></svg>
            Export CSV
        </a>
    </div>

    {{-- Filters --}}
    <form method="GET" class="card mt-6 p-4">
        <div class="flex flex-wrap gap-2 text-sm">
            @foreach ($presets as $label => [$f, $t])
                @php $isOn = $report->from->isSameDay($f) && $report->to->isSameDay($t); @endphp
                <a href="{{ route('reports.index', $base + ['from' => $f->toDateString(), 'to' => $t->toDateString()]) }}"
                   @class(['rounded-full px-3 py-1 font-medium ring-1', 'bg-emerald-600 text-white ring-emerald-600' => $isOn, 'text-slate-600 ring-slate-200 hover:bg-slate-50' => ! $isOn])>{{ $label }}</a>
            @endforeach
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <x-field label="From" name="from"><input type="date" id="from" name="from" value="{{ $filters['from'] }}" max="{{ today()->toDateString() }}" class="input"></x-field>
            <x-field label="To" name="to"><input type="date" id="to" name="to" value="{{ $filters['to'] }}" max="{{ today()->toDateString() }}" class="input"></x-field>
            <x-field label="Activity" name="activity_id">
                <select id="activity_id" name="activity_id" class="input"><option value="">All activities</option>
                    @foreach ($activities as $a)<option value="{{ $a->id }}" @selected(($filters['activity_id'] ?? null) == $a->id)>{{ $a->title }}</option>@endforeach
                </select>
            </x-field>
            <x-field label="Personnel" name="user_id">
                <select id="user_id" name="user_id" class="input"><option value="">Everyone</option>
                    @foreach ($users as $u)<option value="{{ $u->id }}" @selected(($filters['user_id'] ?? null) == $u->id)>{{ $u->name }} ({{ $u->staff_id }})</option>@endforeach
                </select>
            </x-field>
            <x-field label="Status" name="status">
                <select id="status" name="status" class="input"><option value="">Any status</option>
                    @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected(($filters['status'] ?? null) === $s->value)>{{ $s->label() }}</option>@endforeach
                </select>
            </x-field>
            <x-field label="Search remarks" name="q"><input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="e.g. vendor" class="input"></x-field>
        </div>
        <div class="mt-4 flex justify-end gap-2">
            <a href="{{ route('reports.index') }}" class="btn-ghost">Reset</a>
            <button class="btn-dark">Run report</button>
        </div>
    </form>

    {{-- Summary --}}
    <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-5">
        <x-stat label="Updates" :value="number_format($summary['total'])" :sub="$summary['days'].' '.\Illuminate\Support\Str::plural('day', $summary['days'])" />
        <x-stat label="Marked done" :value="number_format($summary['done'])" tone="emerald" :sub="$summary['done_rate'].'% of updates'" />
        <x-stat label="Marked pending" :value="number_format($summary['pending'])" tone="amber" />
        <x-stat label="Activities touched" :value="$summary['activities']" tone="sky" />
        <x-stat label="Personnel involved" :value="$summary['personnel']" />
    </div>

    {{-- Daily chart --}}
    <section class="card mt-6 p-5">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-slate-900">Updates per day</h2>
            <div class="flex gap-4 text-xs text-slate-500">
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-emerald-500"></span>Done</span>
                <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-amber-400"></span>Pending</span>
            </div>
        </div>
        <div class="mt-4 flex h-44 items-end gap-1 overflow-x-auto" role="img" aria-label="Bar chart of done and pending updates per day">
            @foreach ($daily as $d)
                @php $total = $d->done + $d->pending; @endphp
                <a href="{{ route('dashboard', ['date' => $d->date->toDateString()]) }}" title="{{ $d->date->format('D j M') }}: {{ $d->done }} done, {{ $d->pending }} pending"
                   class="group flex h-full min-w-3 flex-1 flex-col justify-end">
                    <span class="flex w-full flex-col justify-end overflow-hidden rounded-t transition group-hover:opacity-80" style="height: {{ $total / $max * 100 }}%">
                        <span class="w-full bg-amber-400" style="height: {{ $total ? $d->pending / $total * 100 : 0 }}%"></span>
                        <span class="w-full bg-emerald-500" style="height: {{ $total ? $d->done / $total * 100 : 0 }}%"></span>
                    </span>
                </a>
            @endforeach
        </div>
        <div class="mt-1 flex justify-between text-xs text-slate-400">
            <span>{{ $report->from->format('j M') }}</span><span>{{ $report->to->format('j M') }}</span>
        </div>
    </section>

    {{-- Per activity --}}
    <section class="card mt-6 overflow-x-auto">
        <h2 class="px-5 pt-5 font-semibold text-slate-900">By activity</h2>
        <table class="mt-3 min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Activity</th><th class="th">Updates</th><th class="th">Done</th><th class="th">Pending</th><th class="th">Days touched</th><th class="th">Latest state</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($byActivity as $row)
                    <tr>
                        <td class="td"><a href="{{ route('activities.show', $row->activity_id) }}" class="font-medium text-slate-900 hover:underline">{{ $row->activity?->title }}</a></td>
                        <td class="td tabular-nums">{{ $row->total }}</td>
                        <td class="td tabular-nums text-emerald-700">{{ $row->done }}</td>
                        <td class="td tabular-nums text-amber-700">{{ $row->pending }}</td>
                        <td class="td tabular-nums">{{ $row->days_touched }} / {{ $summary['days'] }}</td>
                        <td class="td"><x-status-badge :status="$row->latest?->status" /> <span class="ml-1 text-xs text-slate-500">{{ $row->latest?->activity_date->format('j M') }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="td py-8 text-center text-slate-500">No updates in this range.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- Detailed log --}}
    <section class="card mt-6 overflow-x-auto">
        <h2 class="px-5 pt-5 font-semibold text-slate-900">Detailed history <span class="font-normal text-slate-500">({{ number_format($entries->total()) }})</span></h2>
        <table class="mt-3 min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">When</th><th class="th">Activity</th><th class="th">Status</th><th class="th">Remark</th><th class="th">Updated by</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($entries as $u)
                    <tr>
                        <td class="td whitespace-nowrap tabular-nums text-slate-600">{{ $u->activity_date->format('D j M') }}<br><span class="text-xs">{{ $u->created_at->format('H:i:s') }}</span></td>
                        <td class="td"><a href="{{ route('activities.show', $u->activity_id) }}" class="font-medium text-slate-900 hover:underline">{{ $u->activity->title }}</a><p class="text-xs text-slate-500">{{ $u->activity->category }}</p></td>
                        <td class="td"><x-status-badge :status="$u->status" /></td>
                        <td class="td max-w-md text-slate-700">{{ $u->remark }}</td>
                        <td class="td"><x-updater :update="$u" size="size-7" /></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="td py-8 text-center text-slate-500">No updates match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $entries->links() }}</div>
    </section>
</x-layouts.app>
