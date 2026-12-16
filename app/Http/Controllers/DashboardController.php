<?php

namespace App\Http\Controllers;

use App\Services\DailyBoard;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DailyBoard $board): View|RedirectResponse
    {
        $validated = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $today = CarbonImmutable::today();
        $day = isset($validated['date']) ? CarbonImmutable::parse($validated['date']) : $today;

        // No looking into the future: there is nothing to see there yet.
        if ($day->greaterThan($today)) {
            return redirect()->route('dashboard');
        }

        return view('dashboard', [
            'day' => $day,
            'isToday' => $day->isSameDay($today),
            'board' => $board->for($day),
        ]);
    }
}
