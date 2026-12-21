<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $holidays = Holiday::whereYear('holiday_date', $year)
            ->orderBy('holiday_date')
            ->get();

        return view('admin.hr.holidays', compact('holidays', 'year'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'holiday_date' => 'required|date|unique:holidays,holiday_date',
            'paid_hours' => 'required|numeric|min:0|max:24',
            'worked_multiplier' => 'required|numeric|min:1|max:5',
            'notes' => 'nullable|string|max:255',
        ]);

        Holiday::create([
            'name' => $data['name'],
            'holiday_date' => $data['holiday_date'],
            'is_paid' => $request->boolean('is_paid', true),
            'paid_hours' => $data['paid_hours'],
            'worked_multiplier' => $data['worked_multiplier'],
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', "Holiday '{$data['name']}' added.");
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();

        return back()->with('success', 'Holiday removed.');
    }

    public function seedUs(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $presets = [
            ["New Year's Day", "{$year}-01-01"],
            ['Memorial Day', Carbon::parse("last monday of May {$year}")->toDateString()],
            ['Independence Day', "{$year}-07-04"],
            ['Labor Day', Carbon::parse("first monday of September {$year}")->toDateString()],
            ['Thanksgiving Day', Carbon::parse("fourth thursday of November {$year}")->toDateString()],
            ['Christmas Day', "{$year}-12-25"],
        ];

        $added = 0;
        foreach ($presets as [$name, $date]) {
            $created = Holiday::firstOrCreate(
                ['holiday_date' => $date],
                [
                    'name' => $name,
                    'is_paid' => true,
                    'paid_hours' => 8.00,
                    'worked_multiplier' => 1.50,
                    'notes' => 'US Federal Holiday',
                ]
            );
            if ($created->wasRecentlyCreated) {
                $added++;
            }
        }

        return back()->with('success', "{$added} US federal holiday(s) added for {$year}.");
    }
}
