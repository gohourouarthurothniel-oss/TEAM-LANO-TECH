<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\AlertEvent;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AlertDetector
{
    public function params(): array
    {
        $settings = Setting::pluck('value', 'key');

        return [
            'min_cases'   => (int) ($settings['min_cases'] ?? 5),
            'multiplier'  => (float) ($settings['multiplier'] ?? 2.0),
            'window_days' => (int) ($settings['window_days'] ?? 7),
            'ref_weeks'   => (int) ($settings['ref_weeks'] ?? 4),
        ];
    }

    /**
     * Calcule les indicateurs pour toutes les paires localité x syndrome sans écrire en base.
     *
     * La table pivot `report_syndrome` est utilisée : un signalement combiné
     * compte pour chacun des syndromes déclarés. Le LEFT JOIN conserve la
     * compatibilité avec les signalements historiques qui n'auraient pas encore
     * de ligne pivot (repli sur `reports.syndrome_id`).
     */
    public function compute(?array $params = null, ?Carbon $today = null): array
    {
        $params ??= $this->params();
        $today = ($today ?? now())->copy()->startOfDay();

        $w = max(1, (int) $params['window_days']);
        $n = max(1, (int) $params['ref_weeks']);
        $minCases = max(1, (int) $params['min_cases']);
        $multiplier = max(0.0, (float) $params['multiplier']);

        // Règle P-O4 du cahier des charges : J-7 à J-1, référence J-35 à J-8.
        $recentStart = $today->copy()->subDays($w);
        $recentEnd   = $today->copy()->subDay();
        $refEnd      = $recentStart->copy()->subDay();
        $refStart    = $today->copy()->subDays($w * ($n + 1));

        $rows = DB::table('reports')
            ->leftJoin('report_syndrome', 'report_syndrome.report_id', '=', 'reports.id')
            ->selectRaw(
                'reports.locality_id,
                COALESCE(report_syndrome.syndrome_id, reports.syndrome_id) AS syndrome_id,
                SUM(CASE WHEN DATE(reports.reported_on) BETWEEN ? AND ? THEN 1 ELSE 0 END) AS recent_total,
                SUM(CASE WHEN DATE(reports.reported_on) BETWEEN ? AND ? THEN 1 ELSE 0 END) AS ref_total',
                [
                    $recentStart->toDateString(),
                    $recentEnd->toDateString(),
                    $refStart->toDateString(),
                    $refEnd->toDateString(),
                ]
            )
            ->whereRaw('DATE(reports.reported_on) BETWEEN ? AND ?', [$refStart->toDateString(), $recentEnd->toDateString()])
            ->groupByRaw('reports.locality_id, COALESCE(report_syndrome.syndrome_id, reports.syndrome_id)')
            ->get();

        $results = [];

        foreach ($rows as $row) {
            $recent = (int) $row->recent_total;
            $refMean = ((int) $row->ref_total) / $n;
            $scaledRef = $multiplier * $refMean;
            $triggered = ($recent >= $minCases) && ($recent >= $scaledRef);

            $results[] = [
                'locality_id'  => (int) $row->locality_id,
                'syndrome_id'  => (int) $row->syndrome_id,
                'recent_cases' => $recent,
                'ref_mean'     => round($refMean, 2),
                'threshold'    => round(max((float) $minCases, $scaledRef), 2),
                'triggered'    => $triggered,
                'params'       => [
                    'min_cases'   => $minCases,
                    'multiplier'  => $multiplier,
                    'window_days' => $w,
                    'ref_weeks'   => $n,
                ],
            ];
        }

        return $results;
    }

    /**
     * Calcule uniquement une paire localité x syndrome (évaluation ciblée
     * après un signalement), sans scanner toutes les paires.
     *
     * @return array<string, mixed>
     */
    private function computePair(int $localityId, int $syndromeId, array $params): array
    {
        $today = now()->copy()->startOfDay();

        $w = max(1, (int) $params['window_days']);
        $n = max(1, (int) $params['ref_weeks']);
        $minCases = max(1, (int) $params['min_cases']);
        $multiplier = max(0.0, (float) $params['multiplier']);

        $recentStart = $today->copy()->subDays($w);
        $recentEnd = $today->copy()->subDay();
        $refEnd = $recentStart->copy()->subDay();
        $refStart = $today->copy()->subDays($w * ($n + 1));

        $row = DB::table('reports')
            ->leftJoin('report_syndrome', 'report_syndrome.report_id', '=', 'reports.id')
            ->where('reports.locality_id', $localityId)
            ->whereRaw('COALESCE(report_syndrome.syndrome_id, reports.syndrome_id) = ?', [$syndromeId])
            ->whereRaw('DATE(reports.reported_on) BETWEEN ? AND ?', [$refStart->toDateString(), $recentEnd->toDateString()])
            ->selectRaw(
                'SUM(CASE WHEN DATE(reports.reported_on) BETWEEN ? AND ? THEN 1 ELSE 0 END) AS recent_total,
                SUM(CASE WHEN DATE(reports.reported_on) BETWEEN ? AND ? THEN 1 ELSE 0 END) AS ref_total',
                [
                    $recentStart->toDateString(),
                    $recentEnd->toDateString(),
                    $refStart->toDateString(),
                    $refEnd->toDateString(),
                ]
            )
            ->first();

        $recent = (int) ($row->recent_total ?? 0);
        $refMean = ((int) ($row->ref_total ?? 0)) / $n;
        $scaledRef = $multiplier * $refMean;

        return [
            'locality_id'  => $localityId,
            'syndrome_id'  => $syndromeId,
            'recent_cases' => $recent,
            'ref_mean'     => round($refMean, 2),
            'threshold'    => round(max((float) $minCases, $scaledRef), 2),
            'triggered'    => ($recent >= $minCases) && ($recent >= $scaledRef),
            'params'       => [
                'min_cases'   => $minCases,
                'multiplier'  => $multiplier,
                'window_days' => $w,
                'ref_weeks'   => $n,
            ],
        ];
    }

    /**
     * Synchronise toutes les paires localité x syndrome.
     */
    public function sync(?array $params = null): void
    {
        $params ??= $this->params();
        $computed = $this->compute($params);

        DB::transaction(function () use ($params, $computed) {
            $triggeredKeys = [];

            foreach ($computed as $item) {
                if (!$item['triggered']) {
                    continue;
                }

                $triggeredKeys[$item['locality_id'] . '-' . $item['syndrome_id']] = true;
                $this->syncPair($item, $params);
            }

            Alert::where('status', 'detectee')->get()->each(function (Alert $alert) use ($triggeredKeys) {
                $pairKey = $alert->locality_id . '-' . $alert->syndrome_id;

                if (!isset($triggeredKeys[$pairKey])) {
                    $this->markObsolete($alert);
                }
            });
        });
    }

    /**
     * Évalue immédiatement une paire précise après un nouveau signalement.
     * Appelée une fois par syndrome déclaré (P-O4 multi-syndromes).
     */
    public function evaluate(int $localityId, int $syndromeId, ?array $params = null): void
    {
        $params ??= $this->params();

        $computed = $this->computePair($localityId, $syndromeId, $params);

        DB::transaction(function () use ($computed, $params, $localityId, $syndromeId) {
            if ($computed['triggered']) {
                $this->syncPair($computed, $params);
                return;
            }

            $alert = Alert::where('locality_id', $localityId)
                ->where('syndrome_id', $syndromeId)
                ->where('status', 'detectee')
                ->first();

            if ($alert) {
                $this->markObsolete($alert);
            }
        });
    }

    /**
     * Crée ou met à jour l'alerte d'une paire déclenchée.
     */
    private function syncPair(array $item, array $params): void
    {
        $existingOpen = Alert::where('locality_id', $item['locality_id'])
            ->where('syndrome_id', $item['syndrome_id'])
            ->whereIn('status', ['detectee', 'validee'])
            ->first();

        $payload = [
            'recent_cases'    => $item['recent_cases'],
            'ref_mean'        => $item['ref_mean'],
            'threshold'       => $item['threshold'],
            'params_snapshot' => $item['params'],
        ];

        if ($existingOpen) {
            $existingOpen->update($payload);
            return;
        }

        $recentlyDecided = Alert::where('locality_id', $item['locality_id'])
            ->where('syndrome_id', $item['syndrome_id'])
            ->whereIn('status', ['rejetee', 'cloturee'])
            ->where('decided_at', '>=', now()->subDays((int) $params['window_days']))
            ->exists();

        if ($recentlyDecided) {
            return;
        }

        $alert = Alert::create($payload + [
            'locality_id' => $item['locality_id'],
            'syndrome_id' => $item['syndrome_id'],
            'status'      => 'detectee',
            'detected_at' => now(),
        ]);

        AlertEvent::create([
            'alert_id'    => $alert->id,
            'user_id'     => null,
            'from_status' => null,
            'to_status'   => 'detectee',
            'comment'     => 'Détection automatique selon les seuils actifs',
            'snapshot'    => $payload + ['params' => $item['params']],
        ]);
    }

    private function markObsolete(Alert $alert): void
    {
        $alert->update(['status' => 'obsolete']);

        AlertEvent::create([
            'alert_id'    => $alert->id,
            'user_id'     => null,
            'from_status' => 'detectee',
            'to_status'   => 'obsolete',
            'comment'     => 'Seuils non atteints après recalcul',
            'snapshot'    => [
                'recent_cases' => $alert->recent_cases,
                'ref_mean'     => $alert->ref_mean,
                'threshold'    => $alert->threshold,
            ],
        ]);
    }
}
