<?php

namespace Tests\Feature;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use App\Services\DailyBoard;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_shows_latest_status_who_and_when(): void
    {
        $user = User::factory()->create(['name' => 'Efua Owusu']);
        $activity = Activity::factory()->create(['title' => 'Daily SMS count in comparison to SMS count from logs']);
        ActivityUpdate::factory()->for($activity)->for($user)->pending()->create(['remark' => 'Gateway logs late', 'created_at' => today()->setTime(8, 5)]);
        ActivityUpdate::factory()->for($activity)->for($user)->create(['remark' => 'Counts match', 'created_at' => today()->setTime(10, 30)]);

        $board = app(DailyBoard::class)->for(CarbonImmutable::today());
        $row = $board['rows']->sole();
        $this->assertSame(ActivityStatus::Done, $row->status);
        $this->assertSame('Counts match', $row->latest->remark);
        $this->assertCount(2, $row->history);
        $this->assertSame(1, $board['stats']['done']);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Daily SMS count in comparison to SMS count from logs')
            ->assertSee('Efua Owusu')
            ->assertSee('10:30')
            ->assertSee('Gateway logs late');
    }

    public function test_pending_work_is_handed_over_to_the_next_day(): void
    {
        $user = User::factory()->create(['name' => 'Yaw Boateng']);
        $carried = Activity::factory()->create(['title' => 'Verify backups']);
        $finished = Activity::factory()->create(['title' => 'Check SSL']);

        // Left pending three days ago, nobody touched it since.
        ActivityUpdate::factory()->for($carried)->for($user)->pending()->create([
            'activity_date' => today()->subDays(3), 'remark' => 'Restore test failed',
        ]);
        // Pending then done the same day: not handed over.
        ActivityUpdate::factory()->for($finished)->for($user)->pending()->create(['activity_date' => today()->subDay()]);
        ActivityUpdate::factory()->for($finished)->for($user)->create(['activity_date' => today()->subDay()]);

        $board = app(DailyBoard::class)->for(CarbonImmutable::today());

        $this->assertSame([$carried->id], $board['handover']->pluck('activity.id')->all());

        $this->actingAs($user)->get('/')->assertSee('Handed over')->assertSee('Restore test failed');
    }

    public function test_handover_clears_once_done_today(): void
    {
        $user = User::factory()->create();
        $activity = Activity::factory()->create();
        ActivityUpdate::factory()->for($activity)->for($user)->pending()->create(['activity_date' => today()->subDay()]);
        ActivityUpdate::factory()->for($activity)->for($user)->create();

        $this->assertEmpty(app(DailyBoard::class)->for(CarbonImmutable::today())['handover']);
    }

    public function test_past_days_are_read_only_and_future_days_redirect(): void
    {
        $user = User::factory()->create();
        Activity::factory()->create();

        $this->actingAs($user)->get('/?date='.today()->subDay()->toDateString())
            ->assertOk()->assertSee('read-only')->assertDontSee('Remark, e.g.');

        $this->get('/?date='.today()->addDay()->toDateString())->assertRedirect(route('dashboard'));
        $this->get('/?date=not-a-date')->assertSessionHasErrors('date');
    }
}
