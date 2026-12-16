<?php

namespace Database\Seeders;

use App\Enums\ActivityPriority;
use App\Enums\ActivityStatus;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\User;
use App\Services\ActivityUpdateRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo data: a small support team, their routine checks and two weeks
     * of realistic status history (including items handed over as pending).
     */
    public function run(ActivityUpdateRecorder $recorder): void
    {
        $lead = User::create([
            'name' => 'Ama Mensah', 'staff_id' => 'NPT-0001', 'email' => 'admin@dailytracker.test',
            'phone' => '+233 24 000 0001', 'department' => 'Applications Support',
            'job_title' => 'Team Lead', 'role' => UserRole::Admin, 'password' => 'password',
        ]);

        $team = collect([
            ['Kwame Asante', 'NPT-0002', 'kwame@dailytracker.test', 'Senior Support Engineer'],
            ['Efua Owusu', 'NPT-0003', 'efua@dailytracker.test', 'Support Engineer'],
            ['Yaw Boateng', 'NPT-0004', 'yaw@dailytracker.test', 'NOC Analyst'],
        ])->map(fn ($p, $i) => User::create([
            'name' => $p[0], 'staff_id' => $p[1], 'email' => $p[2], 'job_title' => $p[3],
            'phone' => '+233 24 000 000'.($i + 2), 'department' => 'Applications Support',
            'role' => UserRole::Member, 'password' => 'password',
        ]))->push($lead);

        $activities = collect([
            ['Daily SMS count in comparison to SMS count from logs', 'SMS & Messaging', ActivityPriority::Critical,
                'Compare the SMS count on the dashboard against the gateway logs and flag any variance above 1%.'],
            ['Check SMSC bind status on all gateways', 'SMS & Messaging', ActivityPriority::High,
                'Confirm every SMPP bind is up and throughput is normal.'],
            ['Verify overnight database backups', 'Backups', ActivityPriority::High,
                'Check backup job logs and test-restore the smallest dump.'],
            ['Review server disk, CPU and memory alerts', 'Monitoring', ActivityPriority::Normal,
                'Clear or escalate every open Grafana alert.'],
            ['Reconcile USSD session logs', 'Reporting', ActivityPriority::Normal,
                'Match USSD session totals with the billing report.'],
            ['Check SSL certificate expiry dates', 'Security', ActivityPriority::Low,
                'Renew anything that expires within 21 days.'],
            ['Respond to overnight customer tickets', 'Customer Support', ActivityPriority::High,
                'Acknowledge all tickets raised after 18:00.'],
        ])->map(fn ($a) => Activity::forceCreate([
            'title' => $a[0], 'category' => $a[1], 'priority' => $a[2], 'description' => $a[3],
            'created_by' => $lead->id, 'is_active' => true,
            'created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30),
        ]));

        $remarks = [
            ActivityStatus::Done->value => ['Checked, all figures match.', 'Completed with no issues.',
                'Variance within tolerance (0.2%).', 'Done and verified.'],
            ActivityStatus::Pending->value => ['Waiting on vendor response, handing over.',
                'Logs not yet available from the gateway. Please re-check after 14:00.',
                'Started but blocked on DB access.', 'Escalated to infrastructure team.'],
        ];

        mt_srand(42);
        foreach (range(13, 0) as $daysAgo) {
            $day = CarbonImmutable::today()->subDays($daysAgo);

            foreach ($activities as $activity) {
                // Today is still in progress: leave some items untouched.
                if ($daysAgo === 0 && (mt_rand(0, 2) === 0 || $activity->is($activities[2]))) {
                    continue;
                }

                $time = $day->setTime(8, 0)->addMinutes(mt_rand(0, 240));
                $status = mt_rand(0, 3) === 0 ? ActivityStatus::Pending : ActivityStatus::Done;

                // Make sure yesterday ends with open items, so the handover panel has something to show.
                $handOver = $daysAgo === 1 && $activity->is($activities[0]) || $daysAgo === 1 && $activity->is($activities[2]);
                if ($handOver) {
                    $this->at($time, fn () => $recorder->record($activity, $team[0], ActivityStatus::Pending,
                        'SMS gateway logs incomplete for 22:00-23:59. Vendor ticket raised, please re-check on handover.', $day));

                    continue;
                }
                $this->at($time, fn () => $recorder->record($activity, $team->random(), $status,
                    $remarks[$status->value][array_rand($remarks[$status->value])], $day));

                // Most pending items get picked up and finished by a colleague later on.
                if ($status === ActivityStatus::Pending && mt_rand(0, 2) > 0 && $daysAgo > 0) {
                    $this->at($time->addHours(mt_rand(2, 6)), fn () => $recorder->record($activity, $team->random(),
                        ActivityStatus::Done, 'Picked up from handover and completed.', $day));
                }
            }
        }
    }

    private function at(CarbonImmutable $time, callable $callback): void
    {
        Date::setTestNow($time);
        $callback();
        Date::setTestNow();
    }
}
