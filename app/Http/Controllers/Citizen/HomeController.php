<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Locality;
use App\Models\Message;
use App\Models\Report;
use App\Models\Syndrome;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $localities = Locality::where('is_active', true)->orderBy('name')->get();
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();

        $selectedLocalityId = (int) $request->query('locality', 0);
        if ($selectedLocalityId <= 0 || !$localities->contains('id', $selectedLocalityId)) {
            $selectedLocalityId = (int) (
                $localities->firstWhere('name', 'Yamoussoukro')?->id
                ?? $localities->first()?->id
                ?? 0
            );
        }

        $selectedLocality = $localities->firstWhere('id', $selectedLocalityId);

        $messages = $selectedLocalityId > 0
            ? Message::with('syndrome')
                ->where('is_published', true)
                ->whereHas('localities', fn ($query) => $query->where('localities.id', $selectedLocalityId))
                ->orderByDesc('published_at')
                ->limit(3)
                ->get()
            : collect();

        $activeAlert = $selectedLocalityId > 0
            ? Alert::with('syndrome')
                ->where('locality_id', $selectedLocalityId)
                ->where('status', 'validee')
                ->latest('detected_at')
                ->first()
            : null;

        $weekReports = $selectedLocalityId > 0
            ? Report::where('locality_id', $selectedLocalityId)
                ->where('reported_on', '>=', now()->subDays(6)->toDateString())
                ->get()
            : collect();

        $weekCount = $weekReports->count();
        $levelCounts = $weekReports
            ->groupBy(fn (Report $report) => $report->vigilance_level ?? 'faible')
            ->map->count()
            ->sortDesc();
        $dominantLevel = $levelCounts->keys()->first() ?? 'faible';

        return view('citizen.home', compact(
            'localities',
            'syndromes',
            'selectedLocalityId',
            'selectedLocality',
            'messages',
            'activeAlert',
            'weekCount',
            'dominantLevel'
        ));
    }

    public function landing(Request $request): View
    {
        $localities = Locality::where('is_active', true)->orderBy('name')->get();
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();

        $selectedLocalityId = (int) $request->query('locality', 0);
        if ($selectedLocalityId <= 0 || !$localities->contains('id', $selectedLocalityId)) {
            $selectedLocalityId = (int) (
                $localities->firstWhere('name', 'Yamoussoukro')?->id
                ?? $localities->first()?->id
                ?? 0
            );
        }

        $selectedLocality = $localities->firstWhere('id', $selectedLocalityId);

        $messages = $selectedLocalityId > 0
            ? Message::with('syndrome')
                ->where('is_published', true)
                ->whereHas('localities', fn ($query) => $query->where('localities.id', $selectedLocalityId))
                ->orderByDesc('published_at')
                ->limit(3)
                ->get()
            : collect();

        $activeAlert = $selectedLocalityId > 0
            ? Alert::with('syndrome')
                ->where('locality_id', $selectedLocalityId)
                ->where('status', 'validee')
                ->latest('detected_at')
                ->first()
            : null;

        $messages->each(function (Message $message) use ($activeAlert) {
            $message->in_alert = $activeAlert !== null && (
                (int) $message->alert_id === (int) $activeAlert->id
                || ($message->syndrome_id === null || (int) $message->syndrome_id === (int) $activeAlert->syndrome_id)
            );
        });

        $messages = $messages
            ->sortBy([
                ['in_alert', 'desc'],
                ['published_at', 'desc'],
            ])
            ->values();

        return view('landing', [
            'localities' => $localities,
            'selectedLocalityId' => $selectedLocalityId,
            'selectedLocality' => $selectedLocality,
            'messages' => $messages,
            'activeAlert' => $activeAlert,
            'localityCount' => $localities->count(),
            'syndromeCount' => $syndromes->count(),
        ]);
    }

    public function localitiesApi(): JsonResponse
    {
        return response()->json(
            Locality::where('is_active', true)->orderBy('name')->get(['id', 'name', 'district', 'latitude', 'longitude'])
        );
    }

    public function syndromesApi(): JsonResponse
    {
        return response()->json(
            Syndrome::where('is_active', true)->orderBy('label')->get(['id', 'code', 'label'])
        );
    }
}