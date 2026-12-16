<x-layouts.app title="My profile">
    <h1 class="page-title">My profile</h1>
    <p class="mt-1 text-sm text-slate-500">These bio details are stamped on every status update you make.</p>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('profile.update') }}" class="card space-y-5 p-6 lg:col-span-2">
            @csrf @method('PUT')
            <h2 class="font-semibold text-slate-900">Bio details</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field label="Full name" name="name"><input id="name" name="name" value="{{ old('name', $user->name) }}" required class="input"></x-field>
                <x-field label="Staff ID" name="staff_id" hint="Managed by your team lead."><input id="staff_id" value="{{ $user->staff_id }}" disabled class="input bg-slate-50 text-slate-500"></x-field>
                <x-field label="Email" name="email"><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="input"></x-field>
                <x-field label="Phone" name="phone"><input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" class="input"></x-field>
                <x-field label="Department" name="department"><input id="department" name="department" value="{{ old('department', $user->department) }}" class="input"></x-field>
                <x-field label="Job title" name="job_title"><input id="job_title" name="job_title" value="{{ old('job_title', $user->job_title) }}" class="input"></x-field>
            </div>
            <div class="flex justify-end"><button class="btn-primary">Save details</button></div>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="card space-y-5 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold text-slate-900">Change password</h2>
            @foreach (['current_password' => 'Current password', 'password' => 'New password', 'password_confirmation' => 'Confirm new password'] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="password" required autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" class="input mt-1.5">
                    @error($field, 'password')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <button class="btn-dark w-full">Update password</button>
        </form>
    </div>
</x-layouts.app>
