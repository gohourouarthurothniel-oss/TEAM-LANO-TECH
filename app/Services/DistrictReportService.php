<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Locality;
use App\Models\Message;
use App\Models\Report;
use App\Models\Syndrome;
use App\Support\DistrictMap;
use Illuminate\Support\Collection;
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
     * Données de la carte : une entrée par localité et une agrégation par
     * district administratif, filtrables par syndrome.
     */
    public function map(?int $syndromeId = null): array
    {
        $period = $this->period();
        $pairs = $this->reportPairs()
            ->when($syndromeId, fn (Collection $rows) => $rows->where('syndrome_id', $syndromeId));

        $syndromes = Syndrome::where('is_active', true)->get()->keyBy('id');
        $localities = Locality::where('is_active', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('name')
            ->get();

        $levelRows = Report::query()
            ->when($syndromeId, fn ($query) => $query->where('syndrome_id', $syndromeId))
            ->whereBetween('reported_on', [$period['from_date'], $period['to_date']])
            ->selectRaw('locality_id, vigilance_level, COUNT(*) as total')
            ->groupBy('locality_id', 'vigilance_level')
            ->get()
            ->groupBy('locality_id');

        $openAlerts = Alert::with('syndrome')
            ->whereIn('status', ['detectee', 'validee'])
            ->when($syndromeId, fn ($query) => $query->where('syndrome_id', $syndromeId))
            ->orderByDesc('detected_at')
            ->get()
            ->groupBy('locality_id');

        $messageCounts = [];

        foreach ($this->periodMessages() as $message) {
            foreach ($message->localities as $locality) {
                $messageCounts[$locality->id] = ($messageCounts[$locality->id] ?? 0) + 1;
            }
        }

        $districts = $this->emptyDistricts();
        $items = [];

        foreach ($localities as $locality) {
            $rows = $pairs->where('locality_id', $locality->id);
            $reports = (int) $rows->sum('recent_cases');
            $dominant = $rows->sortByDesc('recent_cases')->first();

            $levels = $levelRows->get($locality->id, collect());
            $level = $levels->contains(fn ($row) => $row->vigilance_level === 'eleve')
                ? 'eleve'
                : ($levels->contains(fn ($row) => $row->vigilance_level === 'modere') ? 'modere' : 'faible');

            $alerts = $openAlerts->get($locality->id, collect());
            $alert = $alerts->sortBy(fn (Alert $item) => $item->status === 'validee' ? 0 : 1)->first();

            $status = 'green';
            $statusLabel = 'Situation normale';

            if ($alert?->status === 'validee') {
                $status = 'red';
                $statusLabel = 'Alerte validée';
            } elseif ($alert?->status === 'detectee') {
                $status = 'amber';
                $statusLabel = 'Alerte en attente';
            } elseif ($level === 'eleve') {
                $status = 'red';
                $statusLabel = 'Vigilance élevée';
            } elseif ($level === 'modere') {
                $status = 'amber';
                $statusLabel = 'Vigilance modérée';
            }

            $levelKey = match (true) {
                $alert?->status === 'validee' => 'red',
                $alert?->status === 'detectee' => 'orange',
                $level === 'eleve' => 'red',
                $level === 'modere' => 'amber',
                default => 'green',
            };

            $levelLabel = match ($levelKey) {
                'red' => 'Très élevé',
                'orange' => 'Élevé',
                'amber' => 'Modéré',
                default => 'Plus faible',
            };

            $dominantSyndrome = $alert?->syndrome?->label
                ?? ($dominant ? ($syndromes[$dominant['syndrome_id']]?->label ?? null) : null);

            if ($reports === 0 && !$alert) {
                $dominantSyndrome = null;
            }

            $referenceMean = round((float) (
                $alert?->ref_mean
                ?? ($dominant['ref_mean'] ?? $rows->sum('ref_mean'))
            ), 2);

            $threshold = round((float) (
                $alert?->threshold
                ?? ($dominant['threshold'] ?? max(1, (int) $this->reportParams()['min_cases']))
            ), 2);

            $pairCases = (int) ($alert?->recent_cases ?? ($dominant['recent_cases'] ?? 0));
            $ratio = $referenceMean > 0 ? round($pairCases / $referenceMean, 2) : null;
            $districtKey = DistrictMap::forLocality($locality->name, $locality->district);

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
                'dominant_level' => $level,
                'status' => $status,
                'status_label' => $statusLabel,
                'level' => $levelKey,
                'level_label' => $levelLabel,
                'alert_id' => $alert?->id,
                'alert_status' => $alert?->status,
                'alert_url' => $alert ? route('supervisor.alerts.show', $alert) : null,
                'messages' => $messageCounts[$locality->id] ?? 0,
            ];

            if ($districtKey !== null && isset($districts[$districtKey])) {
                $district = &$districts[$districtKey];
                $district['reports_7d'] += $reports;
                $district['ref_mean'] += (float) $rows->sum('ref_mean');
                $district['threshold'] += (float) $rows->sum('threshold');
                $district['localities'][] = [
                    'id' => $locality->id,
                    'name' => $locality->name,
                    'status' => $status,
                    'status_label' => $statusLabel,
                    'level' => $levelKey,
                    'level_label' => $levelLabel,
                    'reports_7d' => $reports,
                    'alert_status' => $alert?->status,
                ];
                $district['locality_ids'][] = $locality->id;
                $district['locality_names'][] = $locality->name;
                $district['alert_count'] += $alerts->count();
                $district['pending'] += $alerts->where('status', 'detectee')->count();
                $district['validated'] += $alerts->where('status', 'validee')->count();
                $district['has_reports'] = $district['has_reports'] || $reports > 0;
                $district['has_moderate'] = $district['has_moderate'] || $level === 'modere';
                $district['has_high'] = $district['has_high'] || $level === 'eleve';

                foreach ($rows as $row) {
                    $syndromeKey = (int) $row['syndrome_id'];
                    $district['syndrome_cases'][$syndromeKey] = ($district['syndrome_cases'][$syndromeKey] ?? 0)
                        + (int) $row['recent_cases'];
                }

                unset($district);
            }
        }

        foreach ($districts as &$district) {
            if ($district['validated'] > 0) {
                $district['status'] = 'red';
                $district['status_label'] = 'Alerte validée';
            } elseif ($district['pending'] > 0) {
                $district['status'] = 'orange';
                $district['status_label'] = 'Alerte en attente';
            } elseif ($district['has_high']) {
                $district['status'] = 'orange';
                $district['status_label'] = 'Vigilance élevée';
            } elseif ($district['has_moderate'] || $district['has_reports']) {
                $district['status'] = 'amber';
                $district['status_label'] = 'Signalements sous seuil';
            } else {
                $district['status'] = 'green';
                $district['status_label'] = 'Situation normale';
            }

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

            unset(
                $district['has_reports'],
                $district['has_moderate'],
                $district['has_high'],
                $district['syndrome_cases']
            );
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
            'localities' => $items,
            'districts' => array_values($districts),
            'cities' => DistrictMap::cities($localities),
            'totals' => [
                'reports_7d' => (int) collect($items)->sum('reports_7d'),
                'localities' => count($items),
                'alert_localities' => collect($items)->whereIn('status', ['red', 'amber'])->count(),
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
                'alert_count' => 0,
                'pending' => 0,
                'validated' => 0,
                'localities' => [],
                'locality_ids' => [],
                'locality_names' => [],
                'has_reports' => false,
                'has_moderate' => false,
                'has_high' => false,
                'syndrome_cases' => [],
            ];
        }

        return $districts;
    }

    /**
     * Données du rapport hebdomadaire (PDF imprimable).
     */
    public function summary(): array
    {
        $period = $this->period();
        $pairs = $this->reportPairs();
        $alerts = $this->periodAlerts();
        $messages = $this->periodMessages();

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
                'reports' => (int) $pairs->sum('recent_cases'),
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
