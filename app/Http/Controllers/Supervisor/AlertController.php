<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Requests\DecisionRequest;
use App\Models\Alert;
use App\Models\AlertEvent;
use App\Models\Locality;
use App\Models\Syndrome;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(Request $request): View
    {
        $status = $this->normalizeStatus($request->query('status'));
        $localityId = $request->filled('locality_id') ? (int) $request->query('locality_id') : null;
        $syndromeId = $request->filled('syndrome_id') ? (int) $request->query('syndrome_id') : null;

        $base = Alert::query()
            ->when($localityId, fn ($query) => $query->where('locality_id', $localityId))
            ->when($syndromeId, fn ($query) => $query->where('syndrome_id', $syndromeId));

        $alerts = (clone $base)
            ->with(['locality', 'syndrome', 'decider'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE status
                WHEN 'detectee' THEN 1
                WHEN 'validee' THEN 2
                WHEN 'cloturee' THEN 3
                WHEN 'rejetee' THEN 4
                ELSE 5
            END")
            ->orderByDesc('detected_at')
            ->get();

        $recentEvents = AlertEvent::with(['alert.locality', 'alert.syndrome', 'user'])
            ->when($localityId, fn ($query) => $query->whereHas(
                'alert',
                fn ($alertQuery) => $alertQuery->where('locality_id', $localityId)
            ))
            ->when($syndromeId, fn ($query) => $query->whereHas(
                'alert',
                fn ($alertQuery) => $alertQuery->where('syndrome_id', $syndromeId)
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $counts = $this->statusCounts($localityId, $syndromeId);
        $localities = Locality::where('is_active', true)->orderBy('name')->get();
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();

        return view('supervisor.alerts', compact(
            'alerts',
            'recentEvents',
            'status',
            'counts',
            'localities',
            'syndromes',
            'localityId',
            'syndromeId'
        ));
    }

    public function show(Alert $alert): View
    {
        $alert->load(['locality', 'syndrome', 'decider', 'events.user']);

        return view('supervisor.alert-show', compact('alert'));
    }

    /**
     * Données temps réel de la page Alertes et du badge de la sidebar.
     */
    public function liveData(Request $request): JsonResponse
    {
        $status = $this->normalizeStatus($request->query('status'));
        $localityId = $request->filled('locality_id') ? (int) $request->query('locality_id') : null;
        $syndromeId = $request->filled('syndrome_id') ? (int) $request->query('syndrome_id') : null;

        $base = Alert::query()
            ->when($localityId, fn ($query) => $query->where('locality_id', $localityId))
            ->when($syndromeId, fn ($query) => $query->where('syndrome_id', $syndromeId));

        $counts = $this->statusCounts($localityId, $syndromeId);
        $badge = Alert::where('status', 'detectee')->count();

        if ($request->boolean('badge_only')) {
            return response()->json([
                'counts' => $counts,
                'badge' => $badge,
                'generated_at' => now()->toIso8601String(),
            ]);
        }

        $alerts = (clone $base)
            ->with(['locality', 'syndrome', 'decider'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByRaw("CASE status
                WHEN 'detectee' THEN 1
                WHEN 'validee' THEN 2
                WHEN 'cloturee' THEN 3
                WHEN 'rejetee' THEN 4
                ELSE 5
            END")
            ->orderByDesc('detected_at')
            ->get()
            ->map(fn (Alert $alert) => $this->alertPayload($alert))
            ->values();

        $events = AlertEvent::with(['alert.locality', 'alert.syndrome', 'user'])
            ->when($localityId, fn ($query) => $query->whereHas(
                'alert',
                fn ($alertQuery) => $alertQuery->where('locality_id', $localityId)
            ))
            ->when($syndromeId, fn ($query) => $query->whereHas(
                'alert',
                fn ($alertQuery) => $alertQuery->where('syndrome_id', $syndromeId)
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (AlertEvent $event) => $this->eventPayload($event))
            ->values();

        return response()->json([
            'counts' => $counts,
            'badge' => $badge,
            'alerts' => $alerts,
            'events' => $events,
            'filters' => [
                'status' => $status,
                'locality_id' => $localityId,
                'syndrome_id' => $syndromeId,
            ],
            'generated_at' => now()->toIso8601String(),
        ]);
    }

    public function decide(DecisionRequest $request, Alert $alert): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $action = $data['action'];
        $currentStatus = $alert->status;

        $targetStatus = match ($action) {
            'valider' => 'validee',
            'rejeter' => 'rejetee',
            'cloturer' => 'cloturee',
        };

        $allowed = match ($currentStatus) {
            'detectee' => in_array($targetStatus, ['validee', 'rejetee'], true),
            'validee' => $targetStatus === 'cloturee',
            default => false,
        };

        if (!$allowed) {
            $message = "Transition impossible depuis l'état « {$currentStatus} » vers « {$targetStatus} ».";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => ['action' => [$message]],
                ], 422);
            }

            return back()->withErrors(['action' => $message]);
        }

        $user = $request->user();

        $event = DB::transaction(function () use ($alert, $currentStatus, $targetStatus, $data, $user) {
            $alert->update([
                'status' => $targetStatus,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ]);

            return AlertEvent::create([
                'alert_id' => $alert->id,
                'user_id' => $user->id,
                'from_status' => $currentStatus,
                'to_status' => $targetStatus,
                'comment' => $data['comment'],
                'snapshot' => [
                    'recent_cases' => $alert->recent_cases,
                    'ref_mean' => $alert->ref_mean,
                    'threshold' => $alert->threshold,
                    'params' => $alert->params_snapshot,
                ],
            ]);
        });

        $alert->refresh()->load(['locality', 'syndrome', 'decider']);
        $event->load(['alert.locality', 'alert.syndrome', 'user']);

        $message = $targetStatus === 'validee'
            ? 'Alerte validée. Vous pouvez maintenant publier un message de prévention pour cette zone.'
            : 'Décision enregistrée dans l’historique.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'alert' => $this->alertPayload($alert),
                'event' => $this->eventPayload($event),
                'badge' => Alert::where('status', 'detectee')->count(),
                'counts' => $this->statusCounts(),
                'message_url' => $targetStatus === 'validee'
                    ? route('supervisor.messages.index', ['alert_id' => $alert->id], false)
                    : null,
            ]);
        }

        if ($targetStatus === 'validee') {
            return redirect()
                ->route('supervisor.messages.index', ['alert_id' => $alert->id])
                ->with('status', $message);
        }

        return redirect()
            ->route('supervisor.alerts.show', $alert)
            ->with('status', $message);
    }

    private function normalizeStatus(?string $status): ?string
    {
        if ($status === 'en_attente') {
            return 'detectee';
        }

        return in_array($status, ['detectee', 'validee', 'rejetee', 'cloturee', 'obsolete'], true)
            ? $status
            : null;
    }

    private function statusCounts(?int $localityId = null, ?int $syndromeId = null): array
    {
        $raw = Alert::query()
            ->when($localityId, fn ($query) => $query->where('locality_id', $localityId))
            ->when($syndromeId, fn ($query) => $query->where('syndrome_id', $syndromeId))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pending = (int) ($raw['detectee'] ?? 0);

        return [
            'all' => (int) $raw->sum(),
            'detectee' => $pending,
            'en_attente' => $pending,
            'validee' => (int) ($raw['validee'] ?? 0),
            'rejetee' => (int) ($raw['rejetee'] ?? 0),
            'cloturee' => (int) ($raw['cloturee'] ?? 0),
            'obsolete' => (int) ($raw['obsolete'] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function alertPayload(Alert $alert): array
    {
        $params = $alert->params_snapshot ?? [];
        $status = $alert->status;

        return [
            'id' => $alert->id,
            'status' => $status,
            'status_label' => $this->statusLabel($status),
            'status_pill' => match ($status) {
                'detectee' => 'pill-amber',
                'validee' => 'pill-danger',
                'cloturee' => 'pill-success',
                default => 'pill-muted',
            },
            'locality_id' => $alert->locality_id,
            'locality' => $alert->locality?->name,
            'syndrome_id' => $alert->syndrome_id,
            'syndrome' => $alert->syndrome?->label,
            'recent_cases' => (int) $alert->recent_cases,
            'ref_mean' => (float) $alert->ref_mean,
            'threshold' => (float) $alert->threshold,
            'min_cases' => (int) ($params['min_cases'] ?? 5),
            'multiplier' => (float) ($params['multiplier'] ?? 2),
            'window_days' => (int) ($params['window_days'] ?? 7),
            'ref_weeks' => (int) ($params['ref_weeks'] ?? 4),
            'detected_at' => $alert->detected_at?->format('d/m/Y à H:i'),
            'decided_at' => $alert->decided_at?->format('d/m/Y à H:i'),
            'decider' => $alert->decider
                ? Str::before($alert->decider->name, ' (')
                : null,
            'alert_url' => route('supervisor.alerts.show', $alert, false),
            'message_url' => $status === 'validee'
                ? route('supervisor.messages.index', ['alert_id' => $alert->id], false)
                : null,
            'allowed_actions' => match ($status) {
                'detectee' => ['valider', 'rejeter'],
                'validee' => ['cloturer'],
                default => [],
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function eventPayload(AlertEvent $event): array
    {
        return [
            'id' => $event->id,
            'alert_id' => $event->alert_id,
            'locality' => $event->alert?->locality?->name,
            'syndrome' => $event->alert?->syndrome?->label,
            'from_status' => $event->from_status,
            'to_status' => $event->to_status,
            'from_label' => $event->from_status ? $this->statusLabel($event->from_status) : 'Détection',
            'to_label' => $this->statusLabel($event->to_status),
            'user' => $event->user ? Str::before($event->user->name, ' (') : 'Système',
            'comment' => $event->comment,
            'created_at' => $event->created_at?->format('d/m/Y à H:i'),
            'created_at_iso' => $event->created_at?->toIso8601String(),
        ];
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'detectee' => 'En attente',
            'validee' => 'Validée',
            'rejetee' => 'Rejetée',
            'cloturee' => 'Clôturée',
            'obsolete' => 'Obsolète',
            default => $status,
        };
    }
}
