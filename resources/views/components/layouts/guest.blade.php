<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Sign in' }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-900 text-slate-800 antialiased">
    <div class="grid min-h-full lg:grid-cols-2">
        <section class="relative hidden overflow-hidden p-12 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="absolute -left-24 -top-24 size-96 rounded-full bg-emerald-500/20 blur-3xl"></div>
            <div class="absolute bottom-0 right-0 size-80 rounded-full bg-sky-500/10 blur-3xl"></div>
            <div class="relative flex items-center gap-2 text-lg font-semibold">
                <span class="grid size-9 place-items-center rounded-lg bg-emerald-500 font-bold text-slate-900">DT</span>{{ config('app.name') }}
            </div>
            <div class="relative max-w-md">
                <h1 class="text-4xl font-semibold leading-tight tracking-tight">Every check, every shift, every handover. In one place.</h1>
                <p class="mt-4 text-slate-300">The applications support team's daily activity log. See what's done, what's pending, and who picked it up last.</p>
            </div>
            <p class="relative text-sm text-slate-500">Access is restricted to authorised team members.</p>
        </section>
        <section class="flex items-center justify-center bg-white p-6 lg:rounded-l-3xl">
            <div class="w-full max-w-sm">{{ $slot }}</div>
        </section>
    </div>
</body>
</html>
