@props(['label', 'value', 'tone' => 'slate', 'sub' => null])
@php
    $tones = ['slate' => 'text-slate-900', 'emerald' => 'text-emerald-600', 'amber' => 'text-amber-600', 'sky' => 'text-sky-600'];
@endphp
<div {{ $attributes->class(['rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200']) }}>
    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
    <p class="mt-1 text-2xl font-semibold tabular-nums {{ $tones[$tone] }}">{{ $value }}</p>
    @if ($sub)<p class="mt-0.5 text-xs text-slate-500">{{ $sub }}</p>@endif
</div>
