<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ActivityUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_records_status_with_remark_and_bio_snapshot(): void
    {
        $this->travelTo(now()->setTime(9, 41, 5));
        $user = User::factory()->create([
            'name' => 'Kwame Asante', 'staff_id' => 'NPT-0002', 'phone' => '+233 24 000 0002',
            'department' => 'Applications Support', 'job_title' => 'Senior Support Engineer',
        ]);
        $activity = Activity::factory()->create();

        $this->actingAs($user)
            ->post(route('activities.updates.store', $activity), ['status' => 'pending', 'remark' => 'Waiting on vendor logs'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $update = ActivityUpdate::sole();
        $this->assertSame(ActivityStatus::Pending, $update->status);
        $this->assertSame('Waiting on vendor logs', $update->remark);
        $this->assertSame(today()->toDateString(), $update->activity_date->toDateString());
        $this->assertSame('09:41:05', $update->created_at->format('H:i:s'));
        $this->assertSame(['Kwame Asante', 'NPT-0002', '+233 24 000 0002', 'Applications Support', 'Senior Support Engineer'], [
            $update->updater_name, $update->updater_staff_id, $update->updater_phone,
            $update->updater_department, $update->updater_job_title,
        ]);
        $this->assertNotNull($update->ip_address);
    }

    public function test_bio_snapshot_survives_profile_changes(): void
    {
        $user = User::factory()->create(['job_title' => 'Support Engineer']);
        $activity = Activity::factory()->create();
        $this->actingAs($user)->post(route('activities.updates.store', $activity), ['status' => 'done', 'remark' => 'All good']);

        $user->update(['job_title' => 'Team Lead']);

        $this->assertSame('Support Engineer', ActivityUpdate::sole()->updater_job_title);
    }

    public function test_status_and_remark_are_validated(): void
    {
        $activity = Activity::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('activities.updates.store', $activity), ['status' => 'maybe', 'remark' => ''])
            ->assertSessionHasErrors(['status', 'remark']);

        $this->assertDatabaseCount('activity_updates', 0);
    }

    public function test_archived_activity_cannot_be_updated(): void
    {
        $activity = Activity::factory()->archived()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('activities.updates.store', $activity), ['status' => 'done', 'remark' => 'Done'])
            ->assertForbidden();
    }

    public function test_updates_are_immutable(): void
    {
        $update = ActivityUpdate::factory()->create();

        $this->expectException(LogicException::class);
        $update->update(['remark' => 'rewritten']);
    }
}
