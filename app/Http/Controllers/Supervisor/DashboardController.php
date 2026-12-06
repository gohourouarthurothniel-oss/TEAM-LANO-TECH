<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Locality;
use App\Models\Report;
use App\Models\Syndrome;
use App\Services\DistrictReportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DistrictReportService $reportService): View
    {
        $localities = Locality::where('is_active', true)->orderBy('name')->get();
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();
        $pendingAlertsCount = Alert::where('status', 'detectee')->count();
        $mapData = $reportService->map();
        $reportPeriod = $reportService->period();

        return view('supervisor.dashboard', compact(
            'localities',
            'syndromes',
            'pendingAlertsCount',
            'mapData',
            'reportPeriod'
        ));
    }

    public function map(Request $request, DistrictReportService $reportService): JsonResponse
    {
        $syndromeId = $request->filled('syndrome') ? (int) $request->query('syndrome') : null;
        $localityId = $request->filled('locality_id') ? (int) $request->query('locality_id') : null;

        return response()->json($reportService->map($syndromeId, $localityId));
    }

    public function summary(Request $request, DistrictReportService $reportService): JsonResponse
    {
        [$from, $to] = $this->periodFromRequest($request);
        $syndromeId = $request->filled('syndrome') ? (int) $request->query('syndrome') : null;
        $localityId = $request->filled('locality') ? (int) $request->query('locality') : null;

        return response()->json($reportService->localitySummary($syndromeId, $localityId, $from, $to));
    }

    public function series(Request $request, DistrictReportService $reportService): JsonResponse
    {
        [$from, $to] = $this->periodFromRequest($request);
        $syndromeId = $request->filled('syndrome') ? (int) $request->query('syndrome') : null;
        $localityId = $request->filled('locality') ? (int) $request->query('locality') : null;

        return response()->json($reportService->dailySeries($syndromeId, $localityId, $from, $to));
    }

    public function latest(Request $request): JsonResponse
    {
        return response()->json(['reports' => $this->latestReports($request)]);
    }

    /**
     * Endpoint léger consommé par le polling temps réel (5 secondes).
     * Toutes les fenêtres incluent le jour en cours (J0).
     * Aucun cache de payload : chaque poll doit refléter immédiatement une
     * nouvelle alerte ou une décision prise par un autre superviseur.
     */
    public function liveData(Request $request, DistrictReportService $reportService): JsonResponse
    {
        $syndromeId = $request->filled('syndrome') ? (int) $request->query('syndrome') : null;
        $localityId = $request->filled('locality_id') ? (int) $request->query('locality_id') : null;

        $period = (int) $request->query('period', 30);
        $period = in_array($period, [7, 30, 90], true) ? $period : 30;

        $from = now()->subDays($period - 1)->startOfDay();
        $to = now();

        $summary = $reportService->localitySummary($syndromeId, $localityId, $from, $to);
        $series = $reportService->dailySeries($syndromeId, $localityId, $from, $to);
        $mapData = $reportService->map($syndromeId, $localityId);

        $pendingAlerts = Alert::query()
            ->where('status', 'detectee')
            ->when($syndromeId, fn ($query) => $query->where('syndrome_id', $syndromeId))
            ->when($localityId, fn ($query) => $query->where('locality_id', $localityId))
            ->count();

        return response()->json([
            'kpis' => [
                'top' => $summary['top'],
                'total' => $summary['total'],
                'pending_alerts' => $pendingAlerts,
                'period_days' => $period,
            ],
            'badge' => Alert::where('status', 'detectee')->count(),
            'map' => $mapData,
            'charts' => [
                'by_locality' => $summary['by_locality'],
                'by_day' => $series,
            ],
            'latest' => $this->latestReports($request),
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function periodFromRequest(Request $request): array
    {
        $from = Carbon::parse($request->query('from') ?: now()->subDays(29)->toDateString())->startOfDay();
        $to = Carbon::parse($request->query('to') ?: now()->toDateString())->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function latestReports(Request $request): array
    {
        return Report::with(['locality:id,name', 'syndrome:id,label', 'syndromes:id,label'])
            ->when($request->filled('syndrome'), fn ($query) => $query->whereHas(
                'syndromes',
                fn ($syndromeQuery) => $syndromeQuery->where('syndromes.id', (int) $request->query('syndrome'))
            ))
            ->when(
                $request->filled('locality') || $request->filled('locality_id'),
                function ($query) use ($request) {
                    $localityId = (int) ($request->query('locality_id') ?: $request->query('locality'));
                    $query->where('locality_id', $localityId);
                }
            )
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (Report $report) => [
                'id' => $report->id,
                'reported_on' => optional($report->reported_on)->toDateString(),
                'onset_date' => optional($report->onset_date)->toDateString(),
                'locality' => $report->locality?->name,
                'syndrome' => $report->syndromes->isNotEmpty()
                    ? $report->syndromes->pluck('label')->join(', ')
                    : $report->syndrome?->label,
                'age_group' => $report->age_group,
                'sex' => $report->sex,
                'household_count' => $report->household_count,
                'vigilance_level' => $report->vigilance_level,
                'source' => $report->source,
            ])
            ->values()
            ->all();
    }
}
