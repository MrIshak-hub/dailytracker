@php $editing = $user->exists; @endphp
<x-layouts.app :title="$editing ? 'Edit member' : 'Add member'">
    <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← Team</a>
    <h1 class="page-title mt-2">{{ $editing ? 'Edit '.$user->name : 'Add a team member' }}</h1>

    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card mt-6 max-w-3xl space-y-5 p-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Full name" name="name"><input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input"></x-field>
            <x-field label="Staff ID" name="staff_id"><input id="staff_id" name="staff_id" value="{{ old('staff_id', $user->staff_id) }}" required class="input" placeholder="NPT-0005"></x-field>
            <x-field label="Email" name="email"><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input"></x-field>
            <x-field label="Phone" name="phone"><input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" class="input"></x-field>
            <x-field label="Department" name="department"><input id="department" name="department" value="{{ old('department', $user->department ?? 'Applications Support') }}" class="input"></x-field>
            <x-field label="Job title" name="job_title"><input id="job_title" name="job_title" value="{{ old('job_title', $user->job_title) }}" class="input"></x-field>
            <x-field label="Access level" name="role">
                <select id="role" name="role" class="input">
                    @foreach ($roles as $r)<option value="{{ $r->value }}" @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>@endforeach
                </select>
            </x-field>
        </div>
        <div class="grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2">
            <x-field label="{{ $editing ? 'New password (optional)' : 'Password' }}" name="password"><input id="password" name="password" type="password" autocomplete="new-password" @required(! $editing) class="input"></x-field>
            <x-field label="Confirm password" name="password_confirmation"><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="input"></x-field>
        </div>
        <div class="flex justify-end gap-2"><a href="{{ route('admin.users.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary">{{ $editing ? 'Save' : 'Add member' }}</button></div>
    </form>
</x-layouts.app>
