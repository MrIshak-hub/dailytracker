{{-- Who made an update: the bio snapshot captured at the time. --}}
@props(['update', 'size' => 'size-8'])
<span {{ $attributes->class(['group relative inline-flex items-center gap-2']) }}>
    <x-avatar :name="$update->updater_name" :class="$size" />
    <span class="min-w-0 leading-tight">
        <span class="block truncate text-sm font-medium text-slate-900">{{ $update->updater_name }}</span>
        <span class="block truncate text-xs text-slate-500">{{ $update->updater_staff_id }}@if($update->updater_job_title) · {{ $update->updater_job_title }}@endif</span>
    </span>
    <span role="tooltip" class="pointer-events-none absolute bottom-full left-0 z-20 mb-2 hidden w-64 rounded-lg bg-slate-900 p-3 text-xs text-slate-200 shadow-xl group-hover:block group-focus-within:block">
        <span class="block font-semibold text-white">{{ $update->updater_name }}</span>
        <span class="mt-1 grid grid-cols-[5rem_1fr] gap-y-0.5">
            <span class="text-slate-400">Staff ID</span><span>{{ $update->updater_staff_id }}</span>
            <span class="text-slate-400">Role</span><span>{{ $update->updater_job_title ?? '—' }}</span>
            <span class="text-slate-400">Department</span><span>{{ $update->updater_department ?? '—' }}</span>
            <span class="text-slate-400">Email</span><span class="truncate">{{ $update->updater_email }}</span>
            <span class="text-slate-400">Phone</span><span>{{ $update->updater_phone ?? '—' }}</span>
            <span class="text-slate-400">Updated</span><span>{{ $update->created_at->format('D j M Y, H:i:s') }}</span>
        </span>
    </span>
</span>
