<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Locality;
use App\Models\Report;
use App\Models\Syndrome;
use App\Services\DistrictReportService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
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

        return response()->json($reportService->map($syndromeId));
    }

    public function summary(Request $request): JsonResponse
    {
        $from = $request->query('from') ?: now()->subDays(29)->toDateString();
        $to = $request->query('to') ?: now()->toDateString();

        $baseQuery = Report::query()
            ->when($request->filled('syndrome'), fn ($q) => $q->where('syndrome_id', (int) $request->query('syndrome')))
            ->when($request->filled('locality'), fn ($q) => $q->where('locality_id', (int) $request->query('locality')))
            ->whereBetween('reported_on', [$from, $to]);

        $rows = (clone $baseQuery)
            ->join('localities', 'localities.id', '=', 'reports.locality_id')
            ->selectRaw('localities.id, localities.name, COUNT(*) as total')
            ->groupBy('localities.id', 'localities.name')
            ->orderByDesc('total')
            ->get();

        $byLocality = $rows->map(fn ($r) => [
            'locality_id' => (int) $r->id,
            'locality'    => $r->name,
            'total'       => (int) $r->total,
        ])->values();

        return response()->json([
            'total'       => (int) $byLocality->sum('total'),
            'top'         => $byLocality->first(),
            'by_locality' => $byLocality,
        ]);
    }

    public function series(Request $request): JsonResponse
    {
        $from = Carbon::parse($request->query('from') ?: now()->subDays(29)->toDateString())->startOfDay();
        $to = Carbon::parse($request->query('to') ?: now()->toDateString())->startOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $countsByDate = Report::query()
            ->when($request->filled('syndrome'), fn ($q) => $q->where('syndrome_id', (int) $request->query('syndrome')))
            ->when($request->filled('locality'), fn ($q) => $q->where('locality_id', (int) $request->query('locality')))
            ->whereBetween('reported_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('DATE(reported_on) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $values = [];

        foreach (CarbonPeriod::create($from, $to) as $date) {
            $key = $date->toDateString();
            $labels[] = $key;
            $values[] = (int) ($countsByDate[$key] ?? 0);
        }

        return response()->json([
            'labels' => $labels,
            'values' => $values,
        ]);
    }

    public function latest(Request $request): JsonResponse
    {
        $reports = Report::with(['locality:id,name', 'syndrome:id,label'])
            ->when($request->filled('syndrome'), fn ($q) => $q->where('syndrome_id', (int) $request->query('syndrome')))
            ->when($request->filled('locality'), fn ($q) => $q->where('locality_id', (int) $request->query('locality')))
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (Report $r) => [
                'id'              => $r->id,
                'reported_on'     => optional($r->reported_on)->toDateString(),
                'onset_date'      => optional($r->onset_date)->toDateString(),
                'locality'        => $r->locality?->name,
                'syndrome'        => $r->syndrome?->label,
                'age_group'       => $r->age_group,
                'sex'             => $r->sex,
                'household_count' => $r->household_count,
                'vigilance_level' => $r->vigilance_level,
                'source'          => $r->source,
            ]);

        return response()->json(['reports' => $reports]);
    }
}