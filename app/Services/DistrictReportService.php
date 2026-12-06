<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Locality;
use App\Models\Message;
use App\Models\Report;
use App\Models\Syndrome;
use App\Support\DistrictMap;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Agrégations du district pour la carte P-B5 et le rapport P-B6.
 * La période de référence est toujours J-7 à J-1, avec 4 semaines de recul.
 * Aucune donnée nominative n'est exposée : uniquement des compteurs par localité.
 */
class DistrictReportService
{
    public function __construct(private AlertDetector $detector)
    {
    }

    public function period(): array
    {
        $to = now()->subDay()->startOfDay();
        $from = $to->copy()->subDays(6)->startOfDay();

        return [
            'from' => $from,
            'to' => $to,
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'label' => $from->format('d/m/Y') . ' au ' . $to->format('d/m/Y'),
        ];
    }

    /**
     * Paramètres forcés pour le rapport : fenêtre de 7 jours et 4 semaines de recul,
     * tout en conservant le minimum et le multiplicateur réglés par le superviseur.
     */
    public function reportParams(): array
    {
        return array_merge($this->detector->params(), [
            'window_days' => 7,
            'ref_weeks' => 4,
        ]);
    }

    public function reportPairs(): Collection
    {
        return collect($this->detector->compute($this->reportParams()));
    }

    /**
     * Alertes détectées ou décidées pendant la période (y compris la journée en cours
     * pour que l'alerte issue des cas de la semaine soit présente dans le rapport).
     */
    public function periodAlerts(): Collection
    {
        $from = $this->period()['from'];
        $now = now();

        return Alert::with(['locality', 'syndrome', 'events.user', 'decider'])
            ->where(function ($query) use ($from, $now) {
                $query->whereBetween('detected_at', [$from, $now])
                    ->orWhereBetween('decided_at', [$from, $now]);
            })
            ->orderByDesc('detected_at')
            ->get();
    }

    public function periodMessages(): Collection
    {
        $from = $this->period()['from'];

        return Message::with(['syndrome', 'localities', 'author'])
            ->where('is_published', true)
            ->whereBetween('published_at', [$from, now()])
            ->orderByDesc('published_at')
            ->get();
    }

    /**
     * Période glissante inclusive utilisée par le tableau de bord.
     * Le jour en cours (J0) est toujours inclus.
     */
    public function dashboardPeriod(int $days = 7): array
    {
        $days = max(1, $days);
        $to = now();
        $from = now()->subDays($days - 1)->startOfDay();

        return [
            'from' => $from,
            'to' => $to,
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'label' => $from->format('d/m/Y') . ' au ' . $to->format('d/m/Y'),
            'days' => $days,
        ];
    }

    /**
     * Données de la carte : une entrée par localité active et une agrégation
     * par district administratif. La fenêtre de 7 jours inclut J0.
     */
    public function map(?int $syndromeId = null, ?int $localityId = null): array
    {
        // Le dashboard interroge cette agrégation au chargement puis toutes
        // les 5 secondes. Un cache de 2 s suffit à éviter les recalculs
        // simultanés sans retarder l'apparition d'une alerte au cycle suivant.
        $key = 'sentinelle.district-map.' . ($syndromeId ?? 'all') . '.' . ($localityId ?? 'all');

        return Cache::remember($key, 2, fn () => $this->buildMap($syndromeId, $localityId));
    }

    private function buildMap(?int $syndromeId = null, ?int $localityId = null): array
    {
        $period = $this->dashboardPeriod(7);
        $from = $period['from'];
        $to = $period['to'];

        $syndromes = Syndrome::where('is_active', true)->get()->keyBy('id');
        $localities = Locality::where('is_active', true)
            ->when($localityId, fn ($query) => $query->whereKey($localityId))
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('name')
            ->get();

        // Nombre de signalements distincts par localité (un signalement
        // combiné ne doit pas être compté deux fois dans le total).
        $reportCounts = Report::query()
            ->when($syndromeId, fn ($query) => $query->whereHas(
                'syndromes',
                fn ($syndromeQuery) => $syndromeQuery->where('syndromes.id', $syndromeId)
            ))
            ->when($localityId, fn ($query) => $query->where('locality_id', $localityId))
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('locality_id, COUNT(*) as total')
            ->groupBy('locality_id')
            ->pluck('total', 'locality_id');

        // Référence P-O4 conservée (fenêtre J-7..J-1 du détecteur).
        $pairs = $this->reportPairs()
            ->when($syndromeId, fn (Collection $rows) => $rows->where('syndrome_id', $syndromeId))
            ->when($localityId, fn (Collection $rows) => $rows->where('locality_id', $localityId));

        $openAlerts = Alert::with('syndrome')
            ->whereIn('status', ['detectee', 'validee'])
            ->when($syndromeId, fn ($query) => $query->where('syndrome_id', $syndromeId))
            ->when($localityId, fn ($query) => $query->where('locality_id', $localityId))
            ->orderByDesc('detected_at')
            ->get()
            ->groupBy('locality_id');

        $messageCounts = [];

        foreach ($this->periodMessages() as $message) {
            foreach ($message->localities as $locality) {
                if ($localityId && (int) $locality->id !== $localityId) {
                    continue;
                }

                $messageCounts[$locality->id] = ($messageCounts[$locality->id] ?? 0) + 1;
            }
        }

        $districts = $this->emptyDistricts();
        $items = [];

        foreach ($localities as $locality) {
            // Les compteurs viennent de `created_at`, donc un signalement créé
            // aujourd'hui est visible immédiatement, sans attendre le lendemain.
            // Les syndromes proviennent du détecteur (table pivot).
            $localityPairs = $pairs->where('locality_id', $locality->id);
            $reports = (int) ($reportCounts[$locality->id] ?? 0);
            $dominant = $localityPairs->sortByDesc('recent_cases')->first();
            $alerts = $openAlerts->get($locality->id, collect());
            $alert = $alerts->sortBy(fn (Alert $item) => $item->status === 'validee' ? 0 : 1)->first();

            $validatedCount = $alerts->where('status', 'validee')->count();
            $pendingCount = $alerts->where('status', 'detectee')->count();

            [$levelKey, $levelLabel, $statusLabel] = $this->statusFor($reports, $validatedCount, $pendingCount);

            $dominantSyndrome = $alert?->syndrome?->label
                ?? ($dominant ? ($syndromes[$dominant['syndrome_id']]?->label ?? null) : null);

            $pair = $dominant;

            $referenceMean = round((float) ($alert?->ref_mean ?? ($pair['ref_mean'] ?? 0)), 2);
            $threshold = round((float) ($alert?->threshold ?? ($pair['threshold'] ?? max(1, (int) $this->reportParams()['min_cases']))), 2);
            $pairCases = (int) ($alert?->recent_cases ?? ($pair['recent_cases'] ?? $reports));
            $ratio = $referenceMean > 0 ? round($pairCases / $referenceMean, 2) : null;

            $districtKey = DistrictMap::resolve(
                $locality->name,
                $locality->district,
                $locality->latitude !== null ? (float) $locality->latitude : null,
                $locality->longitude !== null ? (float) $locality->longitude : null
            );

            $items[] = [
                'id' => $locality->id,
                'name' => $locality->name,
                'district' => $locality->district,
                'district_key' => $districtKey,
                'latitude' => $locality->latitude,
                'longitude' => $locality->longitude,
                'reports_7d' => $reports,
                'ref_mean' => $referenceMean,
                'threshold' => $threshold,
                'ratio' => $ratio,
                'dominant_syndrome' => $dominantSyndrome,
                'dominant_level' => $levelKey,
                'status' => $levelKey,
                'status_label' => $statusLabel,
                'level' => $levelKey,
                'level_label' => $levelLabel,
                'alert_id' => $alert?->id,
                'alert_status' => $alert?->status,
                'alert_url' => $alert ? route('supervisor.alerts.show', $alert, false) : null,
                'messages' => $messageCounts[$locality->id] ?? 0,
            ];

            if ($districtKey === null || !isset($districts[$districtKey])) {
                continue;
            }

            $district = &$districts[$districtKey];
            $district['reports_7d'] += $reports;
            $district['ref_mean'] += $referenceMean;
            $district['threshold'] += $threshold;
            $district['localities'][] = [
                'id' => $locality->id,
                'name' => $locality->name,
                'status' => $levelKey,
                'status_label' => $statusLabel,
                'level' => $levelKey,
                'level_label' => $levelLabel,
                'reports_7d' => $reports,
                'alert_status' => $alert?->status,
            ];
            $district['locality_ids'][] = $locality->id;
            $district['locality_names'][] = $locality->name;
            $district['alert_count'] += $alerts->count();
            $district['pending'] += $pendingCount;
            $district['validated'] += $validatedCount;

            foreach ($localityPairs as $pairRow) {
                $syndromeKey = (int) $pairRow['syndrome_id'];
                $district['syndrome_cases'][$syndromeKey] = ($district['syndrome_cases'][$syndromeKey] ?? 0)
                    + (int) $pairRow['recent_cases'];
            }

            unset($district);
        }

        foreach ($districts as &$district) {
            [$levelKey, $levelLabel, $statusLabel] = $this->statusFor(
                (int) $district['reports_7d'],
                (int) $district['validated'],
                (int) $district['pending']
            );

            $district['status'] = $levelKey;
            $district['status_label'] = $statusLabel;
            $district['level'] = $levelKey;
            $district['level_label'] = $levelLabel;
            $district['ratio'] = $district['ref_mean'] > 0
                ? round($district['reports_7d'] / $district['ref_mean'], 2)
                : null;

            if ($district['syndrome_cases'] !== []) {
                arsort($district['syndrome_cases']);
                $dominantId = array_key_first($district['syndrome_cases']);
                $district['dominant_syndrome'] = $syndromes[$dominantId]?->label;
            }

            $statusOrder = ['red' => 0, 'orange' => 1, 'amber' => 2, 'green' => 3];

            usort($district['localities'], function (array $a, array $b) use ($statusOrder) {
                return (($statusOrder[$a['level']] ?? 4) <=> ($statusOrder[$b['level']] ?? 4))
                    ?: strcmp($a['name'], $b['name']);
            });

            $district['reports_7d'] = (int) $district['reports_7d'];
            $district['ref_mean'] = round($district['ref_mean'], 2);
            $district['threshold'] = round($district['threshold'], 2);

            unset($district['syndrome_cases']);
        }
        unset($district);

        $items = collect($items)->sortBy('name')->values()->all();

        return [
            'period' => [
                'from' => $period['from_date'],
                'to' => $period['to_date'],
                'label' => $period['label'],
                'days' => 7,
            ],
            'syndrome_id' => $syndromeId,
            'locality_id' => $localityId,
            'localities' => $items,
            'districts' => array_values($districts),
            'totals' => [
                'reports_7d' => (int) collect($items)->sum('reports_7d'),
                'localities' => count($items),
                'alert_localities' => collect($items)->whereIn('status', ['red', 'orange'])->count(),
                'pending' => collect($items)->where('alert_status', 'detectee')->count(),
                'validated' => collect($items)->where('alert_status', 'validee')->count(),
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function emptyDistricts(): array
    {
        $districts = [];

        foreach (DistrictMap::labels() as $label) {
            $districts[$label] = [
                'key' => $label,
                'name' => $label,
                'reports_7d' => 0,
                'ref_mean' => 0.0,
                'threshold' => 0.0,
                'ratio' => null,
                'dominant_syndrome' => null,
                'status' => 'green',
                'status_label' => 'Situation normale',
                'level' => 'green',
                'level_label' => 'Plus faible',
                'alert_count' => 0,
                'pending' => 0,
                'validated' => 0,
                'localities' => [],
                'locality_ids' => [],
                'locality_names' => [],
                'syndrome_cases' => [],
            ];
        }

        return $districts;
    }

    public function localitySummary(?int $syndromeId, ?int $localityId, Carbon $from, Carbon $to): array
    {
        $rows = Report::query()
            ->when($syndromeId, fn ($query) => $query->whereHas(
                'syndromes',
                fn ($syndromeQuery) => $syndromeQuery->where('syndromes.id', $syndromeId)
            ))
            ->when($localityId, fn ($query) => $query->where('locality_id', $localityId))
            ->whereBetween('reports.created_at', [$from, $to])
            ->join('localities', 'localities.id', '=', 'reports.locality_id')
            ->selectRaw('localities.id, localities.name, COUNT(*) as total')
            ->groupBy('localities.id', 'localities.name')
            ->orderByDesc('total')
            ->get();

        $byLocality = $rows->map(fn ($row) => [
            'locality_id' => (int) $row->id,
            'locality' => $row->name,
            'total' => (int) $row->total,
        ])->values();

        return [
            'total' => (int) $byLocality->sum('total'),
            'top' => $byLocality->first(),
            'by_locality' => $byLocality,
        ];
    }

    public function dailySeries(?int $syndromeId, ?int $localityId, Carbon $from, Carbon $to): array
    {
        $countsByDate = Report::query()
            ->when($syndromeId, fn ($query) => $query->whereHas(
                'syndromes',
                fn ($syndromeQuery) => $syndromeQuery->where('syndromes.id', $syndromeId)
            ))
            ->when($localityId, fn ($query) => $query->where('locality_id', $localityId))
            ->whereBetween('reports.created_at', [$from, $to])
            ->selectRaw('DATE(reports.created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $values = [];

        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $date) {
            $key = $date->toDateString();
            $labels[] = $key;
            $values[] = (int) ($countsByDate[$key] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function statusFor(int $reports, int $validated, int $pending): array
    {
        if ($validated > 0) {
            return ['red', 'Très élevé', 'Alerte validée'];
        }

        if ($pending > 0 || $reports >= 5) {
            return ['orange', 'Élevé', $pending > 0 ? 'Alerte en attente' : 'Signalements ≥ 5'];
        }

        if ($reports >= 1) {
            return ['amber', 'Modéré', 'Signalements récents'];
        }

        return ['green', 'Plus faible', 'Situation normale'];
    }

    /**
     * Données du rapport hebdomadaire (PDF imprimable).
     */
    public function summary(): array
    {
        $period = $this->period();
        $alerts = $this->periodAlerts();
        $messages = $this->periodMessages();
        $reportCount = Report::whereBetween('reported_on', [$period['from_date'], $period['to_date']])->count();

        $alertRows = $alerts->map(function (Alert $alert) {
            $events = $alert->events->sortBy('created_at');
            $lastEvent = $events->last();

            return [
                'id' => $alert->id,
                'locality' => $alert->locality?->name ?? '—',
                'syndrome' => $alert->syndrome?->label ?? '—',
                'recent_cases' => (int) $alert->recent_cases,
                'ref_mean' => (float) $alert->ref_mean,
                'threshold' => (float) $alert->threshold,
                'status' => $alert->status,
                'status_label' => $this->alertStatusLabel($alert->status),
                'comment' => $alert->status === 'detectee'
                    ? 'En attente de décision.'
                    : ($lastEvent?->comment ?: '—'),
                'detected_at' => $alert->detected_at?->format('d/m/Y à H:i'),
                'decided_at' => $alert->decided_at?->format('d/m/Y à H:i'),
            ];
        })->values();

        $messageRows = $messages->map(fn (Message $message) => [
            'id' => $message->id,
            'title' => $message->title,
            'syndrome' => $message->syndrome?->label ?? 'Général',
            'localities' => $message->localities->pluck('name')->implode(', '),
            'published_at' => $message->published_at?->format('d/m/Y'),
            'author' => $message->author
                ? Str::before($message->author->name, ' (')
                : null,
        ])->values();

        return [
            'period' => $period,
            'generated_at' => now()->format('d/m/Y à H:i'),
            'kpis' => [
                'reports' => (int) $reportCount,
                'localities' => Locality::where('is_active', true)->count(),
                'alerts' => $alertRows->count(),
                'validated' => $alertRows->where('status', 'validee')->count(),
                'rejected' => $alertRows->where('status', 'rejetee')->count(),
                'pending' => $alertRows->where('status', 'detectee')->count(),
            ],
            'alerts' => $alertRows->all(),
            'messages' => $messageRows->all(),
            'filename_date' => now()->toDateString(),
        ];
    }

    /**
     * Lignes agrégées du CSV. Une ligne par localité et par syndrome.
     */
    public function csv(): array
    {
        $period = $this->period();
        $params = $this->reportParams();
        $pairs = $this->reportPairs()->keyBy(
            fn (array $row) => $row['locality_id'] . '-' . $row['syndrome_id']
        );

        $localities = Locality::where('is_active', true)->orderBy('name')->get();
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();
        $alerts = $this->periodAlerts()
            ->groupBy(fn (Alert $alert) => $alert->locality_id . '-' . $alert->syndrome_id);
        $messages = $this->periodMessages();

        $generalMessages = [];
        $syndromeMessages = [];

        foreach ($messages as $message) {
            foreach ($message->localities as $locality) {
                $key = $locality->id . '-' . $message->syndrome_id;

                if ($message->syndrome_id === null) {
                    $generalMessages[$locality->id] = ($generalMessages[$locality->id] ?? 0) + 1;
                } else {
                    $syndromeMessages[$key] = ($syndromeMessages[$key] ?? 0) + 1;
                }
            }
        }

        $rows = [];

        foreach ($localities as $locality) {
            foreach ($syndromes as $syndrome) {
                $pairKey = $locality->id . '-' . $syndrome->id;
                $pair = $pairs->get($pairKey);

                $cases = (int) ($pair['recent_cases'] ?? 0);
                $mean = (float) ($pair['ref_mean'] ?? 0);
                $threshold = (float) ($pair['threshold'] ?? max(1, (int) $params['min_cases']));
                $ratio = $mean > 0 ? number_format($cases / $mean, 2, ',', '') : '—';

                $alert = $alerts->get($pairKey)?->first();
                $status = $alert ? $this->alertStatusLabel($alert->status) : 'Aucune';

                $messageCount = ($generalMessages[$locality->id] ?? 0)
                    + ($syndromeMessages[$pairKey] ?? 0);

                $rows[] = [
                    $locality->name,
                    $syndrome->label,
                    $cases,
                    number_format($mean, 2, ',', ''),
                    $ratio,
                    number_format($threshold, 2, ',', ''),
                    $status,
                    $messageCount,
                ];
            }
        }

        $date = now()->toDateString();

        return [
            'filename' => 'rapport_hebdomadaire_district_' . $date . '.csv',
            'date' => $date,
            'headers' => [
                'Localité',
                'Syndrome',
                'Cas_7_derniers_jours',
                'Moyenne_hebdo_4_semaines',
                'Ratio_vs_reference',
                'Seuil_minimum',
                'Statut_alerte',
                'Messages_prevention_publies',
            ],
            'rows' => $rows,
        ];
    }

    public function alertStatusLabel(string $status): string
    {
        return match ($status) {
            'detectee' => 'En attente',
            'validee' => 'Validée',
            'rejetee' => 'Rejetée',
            'cloturee' => 'Clôturée',
            'obsolete' => 'Obsolète',
            default => 'Aucune',
        };
    }
}
