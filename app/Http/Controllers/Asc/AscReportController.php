<?php

namespace App\Http\Controllers\Asc;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Models\Report;
use App\Models\Syndrome;
use App\Services\AlertDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AscReportController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->locality_id, 403, 'Aucune localité assignée à ce compte ASC.');

        $user->load('locality');
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();

        return view('asc.report-form', compact('user', 'syndromes'));
    }

    public function store(StoreReportRequest $request, AlertDetector $detector): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->locality_id, 403, 'Aucune localité assignée à ce compte ASC.');

        $data = $request->validated();
        $syndromeIds = $request->syndromeIds();

        $report = Report::create([
            'public_token'     => (string) Str::uuid(),
            'locality_id'      => (int) $user->locality_id, // Forcé côté serveur : jamais modifiable par le client
            // Syndrome principal historique : premier syndrome sélectionné.
            'syndrome_id'      => $syndromeIds[0],
            'onset_date'       => $data['onset_date'],
            'reported_on'      => now()->toDateString(),
            'age_group'        => $data['age_group'],
            'sex'              => $data['sex'],
            'household_count'  => (int) $data['household_count'],
            'source'           => 'asc',
            'reporter_user_id' => $user->id,
            'is_demo'          => 0,
            'created_at'       => now(),
        ]);

        $report->syndromes()->sync($syndromeIds);

        foreach ($syndromeIds as $syndromeId) {
            $detector->evaluate((int) $report->locality_id, (int) $syndromeId);
        }

        return redirect()
            ->route('citizen.orientation.show', ['token' => $report->public_token])
            ->with('status', 'Signalement terrain enregistré pour votre zone.');
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->locality_id, 403);

        $user->load('locality');

        $period = in_array($request->query('period'), ['today', 'week', 'month'], true)
            ? $request->query('period')
            : 'week';

        $today = now()->toDateString();
        $weekStart = now()->subDays(6)->toDateString();
        $monthStart = now()->subDays(29)->toDateString();

        $base = Report::where('locality_id', $user->locality_id);

        $counts = [
            'today' => (clone $base)->whereDate('reported_on', $today)->count(),
            'week' => (clone $base)->where('reported_on', '>=', $weekStart)->count(),
            'month' => (clone $base)->where('reported_on', '>=', $monthStart)->count(),
        ];

        $from = match ($period) {
            'today' => $today,
            'month' => $monthStart,
            default => $weekStart,
        };

        $reports = (clone $base)
            ->with(['syndrome', 'syndromes', 'locality'])
            ->where('reported_on', '>=', $from)
            ->orderByDesc('reported_on')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('asc.reports', compact('user', 'reports', 'period', 'counts'));
    }
}