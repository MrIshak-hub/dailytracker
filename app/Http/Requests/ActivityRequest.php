<?php

namespace App\Http\Requests;

use App\Enums\ActivityPriority;
use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity
            ? $this->user()->can('update', $activity)
            : $this->user()->can('create', Activity::class);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160',
                Rule::unique('activities', 'title')->ignore($this->route('activity'))],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:64'],
            'priority' => ['required', Rule::enum(ActivityPriority::class)],
        ];
    }
}
