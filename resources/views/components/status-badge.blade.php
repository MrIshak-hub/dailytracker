@props(['status' => null])
@if ($status)
    <span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset', $status->badgeClasses()]) }}>
        <span class="size-1.5 rounded-full {{ $status->dotClasses() }}"></span>{{ $status->label() }}
    </span>
@else
    <span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-slate-500/10']) }}>
        <span class="size-1.5 rounded-full bg-slate-400"></span>Not updated
    </span>
@endif
