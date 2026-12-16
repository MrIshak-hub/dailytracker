<x-layouts.app title="Team">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="page-title">Team</h1>
            <p class="mt-1 text-sm text-slate-500">Only people listed here, and active, can sign in.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn-primary">+ Add member</a>
    </div>
    <form method="GET" class="mt-6"><input type="search" name="q" value="{{ $term }}" placeholder="Search name, staff ID or email…" class="input w-full sm:w-80"></form>

    <div class="card mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200">
            <thead class="bg-slate-50"><tr><th class="th">Member</th><th class="th">Staff ID</th><th class="th">Role</th><th class="th">Updates</th><th class="th">Last sign-in</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $u)
                    <tr @class(['opacity-60' => ! $u->is_active])>
                        <td class="td">
                            <div class="flex items-center gap-3">
                                <x-avatar :name="$u->name" class="size-9" />
                                <div><p class="font-medium text-slate-900">{{ $u->name }} @unless($u->is_active)<span class="ml-1 rounded bg-slate-100 px-1.5 text-xs text-slate-600">Deactivated</span>@endunless</p>
                                    <p class="text-xs text-slate-500">{{ $u->email }} · {{ $u->job_title ?? 'No title' }}</p></div>
                            </div>
                        </td>
                        <td class="td font-mono text-xs">{{ $u->staff_id }}</td>
                        <td class="td text-slate-600">{{ $u->role->label() }}</td>
                        <td class="td tabular-nums">{{ $u->activity_updates_count }}</td>
                        <td class="td text-slate-600">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="td whitespace-nowrap text-right">
                            <a href="{{ route('admin.users.edit', $u) }}" class="text-sm font-medium text-emerald-700 hover:underline">Edit</a>
                            @unless ($u->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.active', $u) }}" class="ml-3 inline">
                                    @csrf @method('PATCH')
                                    <button class="text-sm font-medium {{ $u->is_active ? 'text-rose-700' : 'text-emerald-700' }} hover:underline">{{ $u->is_active ? 'Deactivate' : 'Reactivate' }}</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.app>
