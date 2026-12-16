<?php

namespace App\Http\Requests;

use App\Enums\ActivityStatus;
use App\Services\ActivityReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReportRequest extends FormRequest
{
    /** Default to the last 7 days when no range is given. */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing([
            'from' => CarbonImmutable::today()->subDays(6)->toDateString(),
            'to' => CarbonImmutable::today()->toDateString(),
        ]);

        // Empty selects should mean "any".
        $this->merge(collect($this->only(['activity_id', 'user_id', 'status', 'q']))
            ->map(fn ($v) => $v === '' ? null : $v)->all());
    }

    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::enum(ActivityStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $days = CarbonImmutable::parse($this->input('from'))->diffInDays(CarbonImmutable::parse($this->input('to')));
            if ($days >= ActivityReport::MAX_RANGE_DAYS) {
                $validator->errors()->add('to', 'Please choose a range of at most '.ActivityReport::MAX_RANGE_DAYS.' days.');
            }
        }];
    }

    public function report(): ActivityReport
    {
        return ActivityReport::fromFilters(array_filter($this->validated(), fn ($v) => $v !== null));
    }
}
