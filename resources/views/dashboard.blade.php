@php
    use App\Enums\ActivityStatus;
    $stats = $board['stats'];
    $prev = $day->subDay()->toDateString();
    $next = $isToday ? null : $day->addDay()->toDateString();
    $titles = $board['rows']->mapWithKeys(fn ($r) => [$r->activity->id => $r->activity->title]);
@endphp
<x-layouts.app title="Daily board">
    {{-- Header & day navigation --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-medium text-emerald-700">{{ $isToday ? 'Today' : ($day->isYesterday() ? 'Yesterday' : $day->diffForHumans()) }}</p>
            <h1 class="page-title">{{ $day->format('l, j F Y') }}</h1>
        </div>
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2" data-day-nav>
            <a href="{{ route('dashboard', ['date' => $prev]) }}" class="btn-ghost px-2.5" title="Previous day ( [ )" data-prev>
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7"/></svg>
            </a>
            <input type="date" name="date" value="{{ $day->toDateString() }}" max="{{ today()->toDateString() }}" class="input w-auto" onchange="this.form.submit()" aria-label="Pick a day">
            @if ($next)
                <a href="{{ route('dashboard', ['date' => $next]) }}" class="btn-ghost px-2.5" title="Next day ( ] )" data-next>
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                </a>
                <a href="{{ route('dashboard') }}" class="btn-dark">Today</a>
            @endif
        </form>
    </div>

    @unless ($isToday)
        <div class="mt-4 rounded-xl bg-sky-50 px-4 py-2.5 text-sm text-sky-900 ring-1 ring-sky-200">
            You are viewing a past day. It is read-only so the handover record stays accurate.
        </div>
    @endunless

    {{-- Day summary --}}
    <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-5">
        <div class="card col-span-2 flex items-center gap-4 p-4 md:col-span-1">
            <div class="relative size-16 shrink-0">
                <svg viewBox="0 0 36 36" class="size-16 -rotate-90">
                    <circle cx="18" cy="18" r="15.9" fill="none" class="stroke-slate-100" stroke-width="3.5"/>
                    <circle cx="18" cy="18" r="15.9" fill="none" class="stroke-emerald-500" stroke-width="3.5" stroke-linecap="round"
                            stroke-dasharray="{{ $stats['completion'] }} 100" pathLength="100"/>
                </svg>
                <span class="absolute inset-0 grid place-items-center text-sm font-semibold tabular-nums">{{ $stats['completion'] }}%</span>
            </div>
            <div><p class="text-xs font-medium uppercase tracking-wide text-slate-500">Completed</p><p class="text-sm text-slate-600">{{ $stats['done'] }} of {{ $stats['total'] }} activities</p></div>
        </div>
        <x-stat label="Done" :value="$stats['done']" tone="emerald" />
        <x-stat label="Pending" :value="$stats['pending']" tone="amber" />
        <x-stat label="Not updated" :value="$stats['untouched']" />
        <x-stat label="Updates logged" :value="$stats['updates']" tone="sky" :sub="$stats['personnel'].' '.\Illuminate\Support\Str::plural('person', $stats['personnel'])" />
    </div>

    {{-- Handover --}}
    @if ($board['handover']->isNotEmpty())
        <section class="mt-6 rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 to-white p-5" aria-labelledby="handover-title">
            <div class="flex items-center gap-2">
                <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-amber-400 opacity-75"></span><span class="relative inline-flex size-2.5 rounded-full bg-amber-500"></span></span>
                <h2 id="handover-title" class="font-semibold text-amber-900">Handed over: {{ $board['handover']->count() }} pending {{ \Illuminate\Support\Str::plural('item', $board['handover']->count()) }} from earlier</h2>
            </div>
            <ul class="mt-3 grid gap-3 md:grid-cols-2">
                @foreach ($board['handover'] as $row)
                    <li class="rounded-xl bg-white p-3 ring-1 ring-amber-100">
                        <a href="#activity-{{ $row->activity->id }}" class="text-sm font-medium text-slate-900 hover:underline">{{ $row->activity->title }}</a>
                        <p class="mt-1 text-sm text-slate-600">“{{ $row->carried_over->remark }}”</p>
                        <p class="mt-2 text-xs text-slate-500">
                            Left pending by <span class="font-medium text-slate-700">{{ $row->carried_over->updater_name }}</span>
                            ({{ $row->carried_over->updater_staff_id }}) on {{ $row->carried_over->activity_date->format('D j M') }} at {{ $row->carried_over->created_at->format('H:i') }}
                            @if ($row->status === ActivityStatus::Pending) · <span class="text-amber-700">still pending today</span>@endif
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Activity list --}}
        <section class="xl:col-span-2" aria-labelledby="activities-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="activities-title" class="text-lg font-semibold text-slate-900">Activities</h2>
                <div class="flex flex-wrap gap-1 rounded-lg bg-slate-100 p-1 text-sm" role="tablist" data-filter-group>
                    @foreach (['all' => 'All', 'pending' => 'Pending', 'none' => 'Not updated', 'done' => 'Done'] as $key => $label)
                        <button type="button" data-filter="{{ $key }}" @class(['rounded-md px-3 py-1 font-medium', 'bg-white shadow-sm text-slate-900' => $key === 'all', 'text-slate-600' => $key !== 'all'])>{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div class="mt-3 space-y-3">
                @forelse ($board['rows'] as $row)
                    @php $a = $row->activity; @endphp
                    <article id="activity-{{ $a->id }}" data-state="{{ $row->status?->value ?? 'none' }}"
                             class="card scroll-mt-20 overflow-hidden target:ring-2 target:ring-emerald-500">
                        <div @class(['h-1', 'bg-emerald-500' => $row->status === ActivityStatus::Done, 'bg-amber-400' => $row->status === ActivityStatus::Pending, 'bg-slate-200' => ! $row->status])></div>
                        <div class="p-4 sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="font-medium text-slate-500">{{ $a->category }}</span>
                                        <span class="rounded px-1.5 py-0.5 font-medium {{ $a->priority->badgeClasses() }}">{{ $a->priority->label() }}</span>
                                        @if ($row->carried_over)<span class="rounded bg-amber-100 px-1.5 py-0.5 font-medium text-amber-800">Carried over</span>@endif
                                        @unless ($a->is_active)<span class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-500">Archived</span>@endunless
                                    </div>
                                    <h3 class="mt-1 font-semibold text-slate-900"><a href="{{ route('activities.show', $a) }}" class="hover:underline">{{ $a->title }}</a></h3>
                                </div>
                                <x-status-badge :status="$row->status" />
                            </div>

                            @if ($row->latest)
                                <div class="mt-3 rounded-xl bg-slate-50 p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <x-updater :update="$row->latest" />
                                        <time class="text-xs tabular-nums text-slate-500" datetime="{{ $row->latest->created_at->toIso8601String() }}">{{ $row->latest->created_at->format('H:i') }}</time>
                                    </div>
                                    <p class="mt-2 text-sm text-slate-700">{{ $row->latest->remark }}</p>
                                </div>
                            @elseif ($a->description)
                                <p class="mt-2 text-sm text-slate-500">{{ $a->description }}</p>
                            @endif

                            @if ($row->history->count() > 1)
                                <details class="group mt-3">
                                    <summary class="cursor-pointer list-none text-xs font-medium text-slate-500 hover:text-slate-800">
                                        <span class="group-open:hidden">Show all {{ $row->history->count() }} updates today</span><span class="hidden group-open:inline">Hide earlier updates</span>
                                    </summary>
                                    <ol class="mt-3 space-y-3 border-l-2 border-slate-100 pl-4">
                                        @foreach ($row->history->skip(1) as $u)
                                            <li class="text-sm">
                                                <div class="flex items-center gap-2"><x-status-badge :status="$u->status" /><span class="text-xs tabular-nums text-slate-500">{{ $u->created_at->format('H:i') }}</span><span class="text-xs text-slate-600">by {{ $u->updater_name }} ({{ $u->updater_staff_id }})</span></div>
                                                <p class="mt-1 text-slate-600">{{ $u->remark }}</p>
                                            </li>
                                        @endforeach
                                    </ol>
                                </details>
                            @endif

                            @if ($isToday && $a->is_active)
                                @php $openForm = $row->status !== ActivityStatus::Done || old('_activity') == $a->id; @endphp
                                <details class="group/upd mt-4 border-t border-slate-100 pt-3" @if ($openForm) open @endif>
                                    <summary class="cursor-pointer list-none text-sm font-medium text-emerald-700 hover:text-emerald-900 group-open/upd:hidden">Update status…</summary>
                                <form method="POST" action="{{ route('activities.updates.store', $a) }}" class="pt-1">
                                    @csrf
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                                        <fieldset class="flex shrink-0 rounded-lg bg-slate-100 p-1 text-sm">
                                            <legend class="sr-only">Status</legend>
                                            @foreach (ActivityStatus::cases() as $s)
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="status" value="{{ $s->value }}" class="peer sr-only" required @checked(old('status') === $s->value && old('_activity') == $a->id)>
                                                    <span @class(['block rounded-md px-3 py-1.5 font-medium text-slate-600 peer-checked:bg-white peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-500',
                                                        'peer-checked:text-emerald-700' => $s === ActivityStatus::Done, 'peer-checked:text-amber-700' => $s === ActivityStatus::Pending])>{{ $s->label() }}</span>
                                                </label>
                                            @endforeach
                                        </fieldset>
                                        <input type="hidden" name="_activity" value="{{ $a->id }}">
                                        <textarea name="remark" rows="1" required minlength="3" maxlength="2000" placeholder="Remark, e.g. counts match / waiting on vendor…"
                                                  class="input min-h-9 flex-1 resize-y" data-autogrow>{{ old('_activity') == $a->id ? old('remark') : '' }}</textarea>
                                        <button class="btn-dark shrink-0">Update</button>
                                    </div>
                                    @if (old('_activity') == $a->id)
                                        @foreach (array_merge($errors->get('status'), $errors->get('remark')) as $msg)<p class="mt-2 text-sm text-rose-600">{{ $msg }}</p>@endforeach
                                    @endif
                                </form>
                                </details>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="card p-10 text-center">
                        <p class="font-medium text-slate-900">No activities yet</p>
                        <p class="mt-1 text-sm text-slate-500">Add the routine checks your team runs every day.</p>
                        <a href="{{ route('activities.create') }}" class="btn-primary mt-4">Add an activity</a>
                    </div>
                @endforelse
                <p class="hidden card p-6 text-center text-sm text-slate-500" data-filter-empty>Nothing in this view.</p>
            </div>
        </section>

        {{-- Day timeline --}}
        <aside aria-labelledby="timeline-title">
            <div class="card sticky top-6 p-5">
                <h2 id="timeline-title" class="font-semibold text-slate-900">Timeline</h2>
                <p class="text-xs text-slate-500">Every update logged on this day, newest first.</p>
                <ol class="mt-4 max-h-[70vh] space-y-4 overflow-y-auto pr-1">
                    @forelse ($board['timeline'] as $u)
                        <li class="relative flex gap-3">
                            <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $u->status->dotClasses() }}"></span>
                            <div class="min-w-0 text-sm">
                                <p class="text-xs tabular-nums text-slate-500">{{ $u->created_at->format('H:i') }} · {{ $u->updater_name }}</p>
                                <p class="text-slate-800">
                                    <span class="font-medium">{{ $u->status->label() }}</span>:
                                    <a href="#activity-{{ $u->activity_id }}" class="hover:underline">{{ $titles[$u->activity_id] ?? 'Activity' }}</a>
                                </p>
                                <p class="truncate text-xs text-slate-500" title="{{ $u->remark }}">{{ $u->remark }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-500">No updates logged yet.</li>
                    @endforelse
                </ol>
            </div>
        </aside>
    </div>
</x-layouts.app>
