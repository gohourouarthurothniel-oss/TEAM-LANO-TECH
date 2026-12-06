<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrientationRequest;
use App\Models\Report;
use App\Services\VigilanceClassifier;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrientationController extends Controller
{
    public function show(string $token): View
    {
        $report = Report::with(['locality', 'syndrome', 'syndromes'])
            ->where('public_token', $token)
            ->firstOrFail();

        $signsConfig = config('sentinelle.signs');

        return view('citizen.orientation', compact('report', 'signsConfig'));
    }

    public function store(OrientationRequest $request, string $token, VigilanceClassifier $classifier): RedirectResponse
    {
        $report = Report::where('public_token', $token)->firstOrFail();
        $selectedSigns = $request->input('signs', []);

        $onset = Carbon::parse($report->onset_date)->startOfDay();
        $reported = Carbon::parse($report->reported_on)->startOfDay();
        $daysSinceOnset = max(0, (int) $onset->diffInDays($reported));

        $result = $classifier->classify(
            is_array($selectedSigns) ? $selectedSigns : [],
            (int) $report->household_count,
            (string) $report->age_group,
            $daysSinceOnset
        );

        $validKeys = array_keys(config('sentinelle.signs', []));
        $cleanSigns = array_values(array_intersect(
            is_array($selectedSigns) ? $selectedSigns : [],
            $validKeys
        ));

        $report->update([
            'severity_signs'  => $cleanSigns,
            'vigilance_level' => $result['level'],
        ]);

        session()->flash('orientation_result', $result);

        return redirect()->route('citizen.result', ['token' => $report->public_token]);
    }

    public function result(string $token, VigilanceClassifier $classifier): View
    {
        $report = Report::with(['locality', 'syndrome', 'syndromes'])
            ->where('public_token', $token)
            ->firstOrFail();

        $result = session('orientation_result');

        if (!$result) {
            $onset = Carbon::parse($report->onset_date)->startOfDay();
            $reported = Carbon::parse($report->reported_on)->startOfDay();
            $daysSinceOnset = max(0, (int) $onset->diffInDays($reported));
            $result = $classifier->classify(
                $report->severity_signs ?? [],
                (int) $report->household_count,
                (string) $report->age_group,
                $daysSinceOnset
            );
        }

        return view('citizen.result', compact('report', 'result'));
    }

    public function rules(): View
    {
        $config = config('sentinelle');

        return view('citizen.rules', compact('config'));
    }
}