<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    /** Any team member can log a new activity for the team to track. */
    public function create(User $user): bool
    {
        return true;
    }

    /** Team leads, or the person who created it, may edit an activity. */
    public function update(User $user, Activity $activity): bool
    {
        return $user->isAdmin() || $activity->created_by === $user->id;
    }

    /** Archiving hides an activity from future boards; its history is kept. */
    public function archive(User $user, Activity $activity): bool
    {
        return $user->isAdmin();
    }

    /** Status updates are only accepted on live activities. */
    public function recordUpdate(User $user, Activity $activity): bool
    {
        return $activity->is_active;
    }
}
