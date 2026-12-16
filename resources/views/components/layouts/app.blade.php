<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full text-slate-800 antialiased">
@php
    $nav = [
        ['Daily board', 'dashboard', 'dashboard', 'M3 4h18M3 10h18M3 16h12'],
        ['Activities', 'activities.index', 'activities.*', 'M9 5h11M9 12h11M9 19h11M4 5h.01M4 12h.01M4 19h.01'],
        ['Reports', 'reports.index', 'reports.*', 'M4 20V10m6 10V4m6 16v-7m4 7H2'],
    ];
    if (auth()->user()->isAdmin()) {
        $nav[] = ['Team', 'admin.users.index', 'admin.users.*', 'M17 20v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2m18 0v-2a4 4 0 0 0-3-3.87M14 3.13a4 4 0 0 1 0 7.75M10 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0'];
    }
@endphp
<div class="min-h-full lg:flex">
    {{-- Sidebar --}}
    <aside class="hidden lg:fixed lg:inset-y-0 lg:flex lg:w-64 lg:flex-col bg-slate-900 text-slate-300">
        <div class="flex h-16 items-center gap-2 px-6 text-white">
            <span class="grid size-8 place-items-center rounded-lg bg-emerald-500 font-bold text-slate-900">DT</span>
            <span class="font-semibold tracking-tight">{{ config('app.name') }}</span>
        </div>
        <nav class="flex-1 space-y-1 px-3 py-4">
            @foreach ($nav as [$label, $route, $pattern, $icon])
                <a href="{{ route($route) }}" @class([
                    'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                    'bg-slate-800 text-white' => request()->routeIs($pattern),
                    'hover:bg-slate-800/60 hover:text-white' => ! request()->routeIs($pattern),
                ])>
                    <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                    {{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="border-t border-slate-800 p-4">
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-lg p-2 hover:bg-slate-800/60">
                <x-avatar :name="auth()->user()->name" class="size-9" />
                <span class="min-w-0">
                    <span class="block truncate text-sm font-medium text-white">{{ auth()->user()->name }}</span>
                    <span class="block truncate text-xs text-slate-400">{{ auth()->user()->staff_id }} · {{ auth()->user()->role->label() }}</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button class="w-full rounded-lg px-3 py-2 text-left text-sm text-slate-400 hover:bg-slate-800/60 hover:text-white">Sign out</button>
            </form>
        </div>
    </aside>

    {{-- Mobile top bar --}}
    <header class="sticky top-0 z-30 flex items-center justify-between gap-2 bg-slate-900 px-4 py-3 text-white lg:hidden">
        <span class="flex items-center gap-2 font-semibold"><span class="grid size-7 place-items-center rounded-md bg-emerald-500 text-xs font-bold text-slate-900">DT</span>{{ config('app.name') }}</span>
        <details class="relative">
            <summary class="cursor-pointer list-none rounded-md px-3 py-1.5 text-sm ring-1 ring-slate-700">Menu</summary>
            <div class="absolute right-0 mt-2 w-48 rounded-lg bg-white p-1 text-slate-700 shadow-lg ring-1 ring-slate-200">
                @foreach ($nav as [$label, $route])
                    <a href="{{ route($route) }}" class="block rounded-md px-3 py-2 text-sm hover:bg-slate-100">{{ $label }}</a>
                @endforeach
                <a href="{{ route('profile.edit') }}" class="block rounded-md px-3 py-2 text-sm hover:bg-slate-100">My profile</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="block w-full rounded-md px-3 py-2 text-left text-sm hover:bg-slate-100">Sign out</button></form>
            </div>
        </details>
    </header>

    <main class="flex-1 lg:pl-64">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <x-flash />
            {{ $slot }}
        </div>
    </main>
</div>
</body>
</html>
