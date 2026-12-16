<?php

namespace App\Services;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Writes a status change to the audit log, capturing who did it (bio
 * snapshot), when, and from where.
 */
class ActivityUpdateRecorder
{
    public function record(
        Activity $activity,
        User $user,
        ActivityStatus $status,
        string $remark,
        ?CarbonImmutable $day = null,
        ?Request $request = null,
    ): ActivityUpdate {
        return $activity->updates()->create([
            'user_id' => $user->id,
            'activity_date' => ($day ?? CarbonImmutable::today())->toDateString(),
            'status' => $status,
            'remark' => trim($remark),
            'updater_name' => $user->name,
            'updater_staff_id' => $user->staff_id,
            'updater_email' => $user->email,
            'updater_phone' => $user->phone,
            'updater_department' => $user->department,
            'updater_job_title' => $user->job_title,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 512) : null,
        ]);
    }
}
