<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Models\Locality;
use App\Models\Report;
use App\Models\Syndrome;
use App\Services\AlertDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function create(): View
    {
        $localities = Locality::where('is_active', true)->orderBy('name')->get();
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();

        return view('citizen.report-form', compact('localities', 'syndromes'));
    }

    public function store(StoreReportRequest $request, AlertDetector $detector): RedirectResponse
    {
        $data = $request->validated();
        $syndromeIds = $request->syndromeIds();
        $today = now()->toDateString();

        $report = Report::create([
            'public_token'     => (string) Str::uuid(),
            'locality_id'      => (int) $data['locality_id'],
            // Syndrome principal historique : premier syndrome sélectionné.
            'syndrome_id'      => $syndromeIds[0],
            'onset_date'       => $data['onset_date'],
            'reported_on'      => $today,
            'age_group'        => $data['age_group'],
            'sex'              => $data['sex'],
            'household_count'  => (int) $data['household_count'],
            'source'           => 'citoyen',
            'reporter_user_id' => null,
            'is_demo'          => 0,
            'created_at'       => now(),
        ]);

        $report->syndromes()->sync($syndromeIds);

        foreach ($syndromeIds as $syndromeId) {
            $detector->evaluate((int) $report->locality_id, (int) $syndromeId);
        }

        return redirect()->route('citizen.orientation.show', ['token' => $report->public_token]);
    }
}