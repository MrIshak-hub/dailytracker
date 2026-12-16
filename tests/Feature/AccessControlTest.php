<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_member_can_add_an_activity(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->post('/activities', [
            'title' => 'Daily SMS count in comparison to SMS count from logs',
            'category' => 'SMS & Messaging', 'priority' => 'critical',
        ])->assertRedirect();

        $this->assertDatabaseHas('activities', ['created_by' => $member->id, 'priority' => 'critical']);
    }

    public function test_members_cannot_edit_others_activities_or_archive(): void
    {
        $member = User::factory()->create();
        $activity = Activity::factory()->create();

        $this->actingAs($member)->get(route('activities.edit', $activity))->assertForbidden();
        $this->actingAs($member)->patch(route('activities.archive', $activity))->assertForbidden();
    }

    public function test_admin_can_archive_and_restore(): void
    {
        $activity = Activity::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('activities.archive', $activity));
        $this->assertFalse($activity->fresh()->is_active);

        $this->actingAs($admin)->patch(route('activities.archive', $activity));
        $this->assertTrue($activity->fresh()->is_active);
    }

    public function test_only_admins_manage_users(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/users')->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Engineer', 'staff_id' => 'NPT-0100', 'email' => 'new@example.com',
            'role' => 'member', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect('/admin/users');

        $this->post('/logout');
        $this->post('/login', ['login' => 'NPT-0100', 'password' => 'secret123'])->assertRedirect('/');
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('admin.users.active', $admin))->assertSessionHasErrors('user');
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_user_can_update_own_bio_but_not_staff_id(): void
    {
        $user = User::factory()->create(['staff_id' => 'NPT-0042']);

        $this->actingAs($user)->put('/profile', [
            'name' => 'Renamed', 'email' => $user->email, 'staff_id' => 'HACKED',
            'phone' => '+233 20 123 4567', 'department' => 'NOC', 'job_title' => 'Analyst',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame('NPT-0042', $user->staff_id);
    }
}
