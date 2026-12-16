<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_report_filters_by_custom_date_range(): void
    {
        $activity = Activity::factory()->create();
        ActivityUpdate::factory()->for($activity)->for($this->user)->create(['activity_date' => '2026-11-01', 'remark' => 'Inside range']);
        ActivityUpdate::factory()->for($activity)->for($this->user)->create(['activity_date' => '2026-11-30', 'remark' => 'Last day inside']);
        ActivityUpdate::factory()->for($activity)->for($this->user)->create(['activity_date' => '2026-12-01', 'remark' => 'Outside range']);

        $this->actingAs($this->user)->get('/reports?from=2026-11-01&to=2026-11-30')
            ->assertOk()
            ->assertSee('Inside range')->assertSee('Last day inside')->assertDontSee('Outside range')
            ->assertViewHas('summary', fn ($s) => $s['total'] === 2 && $s['days'] === 30);
    }

    public function test_report_filters_by_status_person_activity_and_text(): void
    {
        $other = User::factory()->create();
        [$a, $b] = Activity::factory()->count(2)->create();
        ActivityUpdate::factory()->for($a)->for($this->user)->pending()->create(['remark' => 'vendor delay']);
        ActivityUpdate::factory()->for($a)->for($other)->create(['remark' => 'fixed']);
        ActivityUpdate::factory()->for($b)->for($this->user)->create(['remark' => 'fine']);

        $count = fn (array $q) => $this->actingAs($this->user)->get('/reports?'.http_build_query($q))->viewData('entries')->total();

        $this->assertSame(1, $count(['status' => 'pending']));
        $this->assertSame(2, $count(['user_id' => $this->user->id]));
        $this->assertSame(2, $count(['activity_id' => $a->id]));
        $this->assertSame(1, $count(['q' => 'vendor']));
        $this->assertSame(3, $count([]));
    }

    public function test_invalid_ranges_are_rejected(): void
    {
        $this->actingAs($this->user)->get('/reports?from=2026-12-10&to=2026-12-01')->assertSessionHasErrors('to');
        $this->actingAs($this->user)->get('/reports?from=2024-01-01&to=2026-01-01')->assertSessionHasErrors('to');
    }

    public function test_csv_export_contains_bio_details_and_neutralises_formulas(): void
    {
        $user = User::factory()->create(['name' => 'Ama Mensah', 'staff_id' => 'NPT-0001', 'phone' => '+233 24 000 0001']);
        ActivityUpdate::factory()->for(Activity::factory())->for($user)->create(['remark' => '=HYPERLINK("x")']);

        $csv = $this->actingAs($this->user)->get('/reports/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('"Ama Mensah",NPT-0001', $csv);
        $this->assertStringContainsString('"\'=HYPERLINK(""x"")"', $csv);
        $this->assertStringContainsString(',"+233 24 000 0001",', $csv);
    }
}
