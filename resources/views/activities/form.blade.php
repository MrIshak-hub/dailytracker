@php $editing = $activity->exists; @endphp
<x-layouts.app :title="$editing ? 'Edit activity' : 'New activity'">
    <a href="{{ $editing ? route('activities.show', $activity) : route('activities.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← Back</a>
    <h1 class="page-title mt-2">{{ $editing ? 'Edit activity' : 'New activity' }}</h1>

    <form method="POST" action="{{ $editing ? route('activities.update', $activity) : route('activities.store') }}" class="card mt-6 max-w-2xl space-y-5 p-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        <x-field label="Title" name="title" hint='For example: "Daily SMS count in comparison to SMS count from logs".'>
            <input id="title" name="title" value="{{ old('title', $activity->title) }}" required maxlength="160" class="input">
        </x-field>
        <x-field label="What needs to be done" name="description" hint="Optional. Steps, thresholds or who to escalate to.">
            <textarea id="description" name="description" rows="3" maxlength="2000" class="input">{{ old('description', $activity->description) }}</textarea>
        </x-field>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-field label="Category" name="category">
                <input id="category" name="category" list="category-list" value="{{ old('category', $activity->category) }}" required maxlength="64" class="input">
                <datalist id="category-list">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
            </x-field>
            <x-field label="Priority" name="priority">
                <select id="priority" name="priority" class="input">
                    @foreach (\App\Enums\ActivityPriority::cases() as $p)
                        <option value="{{ $p->value }}" @selected(old('priority', $activity->priority?->value) === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 pt-5">
            <a href="{{ url()->previous() }}" class="btn-ghost">Cancel</a>
            <button class="btn-primary">{{ $editing ? 'Save changes' : 'Add activity' }}</button>
        </div>
    </form>
</x-layouts.app>
