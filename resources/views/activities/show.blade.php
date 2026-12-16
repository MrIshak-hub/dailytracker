<x-layouts.app :title="$activity->title">
    <a href="{{ route('activities.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← All activities</a>
    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-medium text-slate-500">{{ $activity->category }}</span>
                <span class="rounded px-1.5 py-0.5 font-medium {{ $activity->priority->badgeClasses() }}">{{ $activity->priority->label() }}</span>
                @unless ($activity->is_active)<span class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-600">Archived</span>@endunless
            </div>
            <h1 class="page-title mt-1">{{ $activity->title }}</h1>
            @if ($activity->description)<p class="mt-2 max-w-3xl text-slate-600">{{ $activity->description }}</p>@endif
            <p class="mt-2 text-xs text-slate-500">Added by {{ $activity->creator->name }} on {{ $activity->created_at->format('j M Y') }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('reports.index', ['activity_id' => $activity->id, 'from' => today()->subDays(29)->toDateString(), 'to' => today()->toDateString()]) }}" class="btn-ghost">30-day report</a>
            @can('update', $activity)<a href="{{ route('activities.edit', $activity) }}" class="btn-ghost">Edit</a>@endcan
            @can('archive', $activity)
                <form method="POST" action="{{ route('activities.archive', $activity) }}">
                    @csrf @method('PATCH')
                    <button class="{{ $activity->is_active ? 'btn-danger' : 'btn-primary' }}">{{ $activity->is_active ? 'Archive' : 'Restore' }}</button>
                </form>
            @endcan
        </div>
    </div>

    <section class="mt-8">
        <h2 class="text-lg font-semibold text-slate-900">Update history</h2>
        @forelse ($groupedUpdates as $date => $dayUpdates)
            <div class="mt-5">
                <a href="{{ route('dashboard', ['date' => $date]) }}" class="text-sm font-semibold text-slate-700 hover:underline">{{ \Carbon\CarbonImmutable::parse($date)->format('l, j F Y') }}</a>
                <ol class="card mt-2 divide-y divide-slate-100">
                    @foreach ($dayUpdates as $u)
                        <li class="flex flex-col gap-2 p-4 sm:flex-row sm:items-start sm:gap-4">
                            <time class="w-14 shrink-0 text-sm tabular-nums text-slate-500">{{ $u->created_at->format('H:i') }}</time>
                            <x-status-badge :status="$u->status" class="self-start" />
                            <p class="flex-1 text-sm text-slate-700">{{ $u->remark }}</p>
                            <x-updater :update="$u" size="size-7" />
                        </li>
                    @endforeach
                </ol>
            </div>
        @empty
            <p class="card mt-4 p-8 text-center text-sm text-slate-500">No updates have been logged for this activity yet.</p>
        @endforelse
        <div class="mt-4">{{ $updates->links() }}</div>
    </section>
</x-layouts.app>
