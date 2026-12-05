<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Http\Requests\DecisionRequest;
use App\Models\Alert;
use App\Models\AlertEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $alerts = Alert::with(['locality', 'syndrome', 'decider'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByRaw("FIELD(status, 'detectee', 'validee', 'cloturee', 'rejetee', 'obsolete')")
            ->orderByDesc('detected_at')
            ->get();

        $recentEvents = AlertEvent::with(['alert.locality', 'alert.syndrome', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $counts = Alert::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $counts['all'] = (int) $counts->sum();

        return view('supervisor.alerts', compact('alerts', 'recentEvents', 'status', 'counts'));
    }

    public function show(Alert $alert): View
    {
        $alert->load(['locality', 'syndrome', 'decider', 'events.user']);

        return view('supervisor.alert-show', compact('alert'));
    }

    public function decide(DecisionRequest $request, Alert $alert): RedirectResponse
    {
        $data = $request->validated();
        $action = $data['action'];
        $currentStatus = $alert->status;

        $targetStatus = match ($action) {
            'valider'  => 'validee',
            'rejeter'  => 'rejetee',
            'cloturer' => 'cloturee',
        };

        $allowed = match ($currentStatus) {
            'detectee' => in_array($targetStatus, ['validee', 'rejetee'], true),
            'validee'  => $targetStatus === 'cloturee',
            default    => false,
        };

        if (!$allowed) {
            return back()->withErrors([
                'action' => "Transition impossible depuis l'état « {$currentStatus} » vers « {$targetStatus} ».",
            ]);
        }

        $user = $request->user();

        DB::transaction(function () use ($alert, $currentStatus, $targetStatus, $data, $user) {
            $alert->update([
                'status'     => $targetStatus,
                'decided_by' => $user->id,
                'decided_at' => now(),
            ]);

            AlertEvent::create([
                'alert_id'    => $alert->id,
                'user_id'     => $user->id,
                'from_status' => $currentStatus,
                'to_status'   => $targetStatus,
                'comment'     => $data['comment'],
                'snapshot'    => [
                    'recent_cases' => $alert->recent_cases,
                    'ref_mean'     => $alert->ref_mean,
                    'threshold'    => $alert->threshold,
                    'params'       => $alert->params_snapshot,
                ],
            ]);
        });

        if ($targetStatus === 'validee') {
            return redirect()
                ->route('supervisor.messages.index', ['alert_id' => $alert->id])
                ->with('status', 'Alerte validée. Vous pouvez maintenant publier un message de sensibilisation ciblé.');
        }

        return redirect()
            ->route('supervisor.alerts.show', $alert)
            ->with('status', 'Décision enregistrée dans l’historique.');
    }
}