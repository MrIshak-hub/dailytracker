@props(['name'])
@php
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $palette = ['bg-emerald-100 text-emerald-800', 'bg-sky-100 text-sky-800', 'bg-violet-100 text-violet-800', 'bg-amber-100 text-amber-800', 'bg-rose-100 text-rose-800', 'bg-teal-100 text-teal-800'];
    $colour = $palette[crc32($name) % count($palette)];
@endphp
<span {{ $attributes->class(['inline-grid shrink-0 place-items-center rounded-full text-xs font-semibold', $colour]) }} aria-hidden="true">{{ $initials }}</span>
