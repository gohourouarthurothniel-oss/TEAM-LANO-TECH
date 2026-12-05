<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParamsRequest;
use App\Models\Locality;
use App\Models\Setting;
use App\Models\Syndrome;
use App\Services\AlertDetector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(AlertDetector $detector): View
    {
        $params = $detector->params();

        return view('supervisor.settings', compact('params'));
    }

    public function preview(ParamsRequest $request, AlertDetector $detector): JsonResponse
    {
        $params = $request->validated();
        $computed = $detector->compute($params);

        $localities = Locality::pluck('name', 'id');
        $syndromes = Syndrome::pluck('label', 'id');

        $triggered = collect($computed)
            ->filter(fn ($row) => $row['triggered'])
            ->map(fn ($row) => [
                'locality_id'  => $row['locality_id'],
                'locality'     => $localities[$row['locality_id']] ?? ('#' . $row['locality_id']),
                'syndrome_id'  => $row['syndrome_id'],
                'syndrome'     => $syndromes[$row['syndrome_id']] ?? ('#' . $row['syndrome_id']),
                'recent_cases' => $row['recent_cases'],
                'ref_mean'     => $row['ref_mean'],
                'threshold'    => $row['threshold'],
            ])
            ->values();

        return response()->json([
            'params'    => $params,
            'triggered' => $triggered,
            'count'     => $triggered->count(),
        ]);
    }

    public function update(ParamsRequest $request, AlertDetector $detector): RedirectResponse
    {
        $params = $request->validated();
        $userId = $request->user()->id;
        $now = now();

        DB::transaction(function () use ($params, $userId, $now) {
            foreach ($params as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    [
                        'value'      => (string) $value,
                        'updated_by' => $userId,
                        'updated_at' => $now,
                    ]
                );
            }
        });

        $detector->sync($params);

        return redirect()
            ->route('supervisor.settings.edit')
            ->with('status', 'Paramètres enregistrés et alertes recalculées.');
    }
}