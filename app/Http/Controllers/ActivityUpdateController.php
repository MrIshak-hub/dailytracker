<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Http\Requests\StoreActivityUpdateRequest;
use App\Models\Activity;
use App\Services\ActivityUpdateRecorder;
use Illuminate\Http\RedirectResponse;

class ActivityUpdateController extends Controller
{
    /**
     * Record a status change for today. Past days are read-only so the
     * handover record cannot be rewritten after the fact.
     */
    public function store(StoreActivityUpdateRequest $request, Activity $activity, ActivityUpdateRecorder $recorder): RedirectResponse
    {
        $update = $recorder->record(
            activity: $activity,
            user: $request->user(),
            status: ActivityStatus::from($request->validated('status')),
            remark: $request->validated('remark'),
            request: $request,
        );

        return back()
            ->with('status', "\"{$activity->title}\" marked {$update->status->label()} at {$update->created_at->format('H:i')}.")
            ->withFragment('activity-'.$activity->id);
    }
}
