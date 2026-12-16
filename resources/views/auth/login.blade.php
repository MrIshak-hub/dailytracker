<x-layouts.guest title="Sign in">
    <h2 class="text-2xl font-semibold tracking-tight text-slate-900">Sign in</h2>
    <p class="mt-1 text-sm text-slate-500">Use your work email or staff ID.</p>

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <x-field label="Email or staff ID" name="login">
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username" class="input" placeholder="you@company.com or NPT-0001">
        </x-field>
        <x-field label="Password" name="password">
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
        </x-field>
        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 text-emerald-600"> Keep me signed in on this device
        </label>
        <button class="btn-primary w-full">Sign in</button>
    </form>

    @if (app()->environment('local'))
        <div class="mt-8 rounded-lg bg-slate-50 p-3 text-xs text-slate-600 ring-1 ring-slate-200">
            <p class="font-semibold">Demo accounts (password: <code>password</code>)</p>
            <p class="mt-1">Team lead: admin@dailytracker.test<br>Engineer: kwame@dailytracker.test</p>
        </div>
    @endif
</x-layouts.guest>
