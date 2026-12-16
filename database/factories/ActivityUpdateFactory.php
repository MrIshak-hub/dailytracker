<?php

namespace Database\Factories;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityUpdate>
 */
class ActivityUpdateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'activity_id' => Activity::factory(),
            'user_id' => User::factory(),
            'activity_date' => today()->toDateString(),
            'status' => ActivityStatus::Done,
            'remark' => fake()->sentence(),
            'updater_name' => fn (array $a) => User::find($a['user_id'])->name,
            'updater_staff_id' => fn (array $a) => User::find($a['user_id'])->staff_id,
            'updater_email' => fn (array $a) => User::find($a['user_id'])->email,
            'updater_phone' => fn (array $a) => User::find($a['user_id'])->phone,
            'updater_department' => fn (array $a) => User::find($a['user_id'])->department,
            'updater_job_title' => fn (array $a) => User::find($a['user_id'])->job_title,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => ActivityStatus::Pending]);
    }
}
