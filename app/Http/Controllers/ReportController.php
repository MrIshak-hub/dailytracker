<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Http\Requests\ReportRequest;
use App\Models\Activity;
use App\Models\User;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportRequest $request): View
    {
        $report = $request->report();

        return view('reports.index', [
            'report' => $report,
            'filters' => $request->validated(),
            'summary' => $report->summary(),
            'daily' => $report->daily(),
            'byActivity' => $report->byActivity(),
            'entries' => $report->entries(),
            'activities' => Activity::query()->orderBy('title')->get(['id', 'title']),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'staff_id']),
            'statuses' => ActivityStatus::cases(),
        ]);
    }

    /** Streams the filtered history as CSV, chunked so large ranges stay light on memory. */
    public function export(ReportRequest $request): StreamedResponse
    {
        $report = $request->report();
        $filename = sprintf('activity-report_%s_to_%s.csv', $report->from->toDateString(), $report->to->toDateString());

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Time', 'Activity', 'Category', 'Status', 'Remark',
                'Updated by', 'Staff ID', 'Email', 'Phone', 'Department', 'Job title']);

            $report->query()->with('activity:id,title,category')
                ->orderBy('activity_date')->orderBy('created_at')->orderBy('id')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $u) {
                        fputcsv($out, array_map([self::class, 'csvSafe'], [
                            $u->activity_date->toDateString(), $u->created_at->format('H:i:s'),
                            $u->activity->title, $u->activity->category, $u->status->label(), $u->remark,
                            $u->updater_name, $u->updater_staff_id, $u->updater_email, $u->updater_phone,
                            $u->updater_department, $u->updater_job_title,
                        ]));
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @ prefixes). */
    private static function csvSafe(?string $value): string
    {
        $value ??= '';

        $isPhoneOrNumber = preg_match('/^[+\-]?[\d\s().-]+$/', $value);

        return ! $isPhoneOrNumber && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
