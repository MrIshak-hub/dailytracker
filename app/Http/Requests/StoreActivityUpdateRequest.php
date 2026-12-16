<?php

namespace App\Http\Requests;

use App\Enums\ActivityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordUpdate', $this->route('activity'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ActivityStatus::class)],
            'remark' => ['required', 'string', 'min:3', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'remark.required' => 'Add a remark so the next person knows what happened.',
        ];
    }
}
