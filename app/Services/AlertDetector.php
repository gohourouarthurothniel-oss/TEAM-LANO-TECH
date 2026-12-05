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
     */
    public function compute(?array $params = null, ?Carbon $today = null): array
    {
        $params ??= $this->params();
        $today = ($today ?? now())->copy()->startOfDay();

        $w = max(1, (int) $params['window_days']);
        $n = max(1, (int) $params['ref_weeks']);
        $minCases = max(1, (int) $params['min_cases']);
        $multiplier = max(0.0, (float) $params['multiplier']);

        $recentStart = $today->copy()->subDays($w);
        $recentEnd   = $today->copy()->subDay();
        $refEnd      = $recentStart->copy()->subDay();
        $refStart    = $today->copy()->subDays($w * ($n + 1));

        $rows = DB::table('reports')
            ->selectRaw(
                'locality_id, syndrome_id,
                SUM(CASE WHEN reported_on BETWEEN ? AND ? THEN 1 ELSE 0 END) AS recent_total,
                SUM(CASE WHEN reported_on BETWEEN ? AND ? THEN 1 ELSE 0 END) AS ref_total',
                [
                    $recentStart->toDateString(),
                    $recentEnd->toDateString(),
                    $refStart->toDateString(),
                    $refEnd->toDateString(),
                ]
            )
            ->whereBetween('reported_on', [$refStart->toDateString(), $recentEnd->toDateString()])
            ->groupBy('locality_id', 'syndrome_id')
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
     * Synchronise la table `alerts` et consigne les transitions dans `alert_events`.
     */
    public function sync(?array $params = null): void
    {
        $params ??= $this->params();
        $computed = $this->compute($params);

        DB::transaction(function () use ($params, $computed) {
            $triggeredKeys = [];

            foreach ($computed as $item) {
                $pairKey = $item['locality_id'] . '-' . $item['syndrome_id'];
                if (!$item['triggered']) {
                    continue;
                }

                $triggeredKeys[$pairKey] = true;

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
                    continue;
                }

                $recentlyDecided = Alert::where('locality_id', $item['locality_id'])
                    ->where('syndrome_id', $item['syndrome_id'])
                    ->whereIn('status', ['rejetee', 'cloturee'])
                    ->where('decided_at', '>=', now()->subDays((int) $params['window_days']))
                    ->exists();

                if ($recentlyDecided) {
                    continue;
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

            Alert::where('status', 'detectee')->get()->each(function (Alert $alert) use ($triggeredKeys) {
                $pairKey = $alert->locality_id . '-' . $alert->syndrome_id;
                if (!isset($triggeredKeys[$pairKey])) {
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
            });
        });
    }
}