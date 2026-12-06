@extends('layouts.app')

@section('title', 'Alertes')

@php
    $filters = [
        '' => ['label' => 'Toutes', 'count' => $counts['all'] ?? 0],
        'detectee' => ['label' => 'À traiter', 'count' => $counts['detectee'] ?? 0],
        'validee' => ['label' => 'Validées', 'count' => $counts['validee'] ?? 0],
        'rejetee' => ['label' => 'Rejetées', 'count' => $counts['rejetee'] ?? 0],
        'cloturee' => ['label' => 'Clôturées', 'count' => $counts['cloturee'] ?? 0],
    ];
    if (($counts['obsolete'] ?? 0) > 0) {
        $filters['obsolete'] = ['label' => 'Obsolètes', 'count' => $counts['obsolete']];
    }
    $filterUrl = function (string $value) use ($localityId, $syndromeId) {
        return route('supervisor.alerts.index', array_filter([
            'status' => $value,
            'locality_id' => $localityId,
            'syndrome_id' => $syndromeId,
        ], fn ($item) => $item !== null && $item !== ''));
    };
    $statusLabel = fn (string $value) => match ($value) {
        'detectee' => 'En attente',
        'validee' => 'Validée',
        'rejetee' => 'Rejetée',
        'cloturee' => 'Clôturée',
        'obsolete' => 'Obsolète',
        default => $value,
    };
@endphp

@section('content')
    <header class="appbar">
        <div class="appbar-inner">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Alertes</h1>
                <p class="meta mt-0.5 hidden sm:block">Détections automatiques et décisions du superviseur.</p>
            </div>
            <a href="{{ route('supervisor.alerts.index', request()->only('status', 'locality_id', 'syndrome_id')) }}" class="icon-btn" aria-label="Actualiser les alertes">
                <x-icon name="refresh" class="size-5" />
            </a>
            <details class="relative lg:hidden">
                <summary class="cursor-pointer list-none" aria-label="Menu du compte">
                    <x-avatar :user="auth()->user()" />
                </summary>
                <div class="absolute right-0 z-20 mt-2 w-56 rounded-card border border-line bg-white p-2 shadow-float">
                    <p class="truncate px-3 py-2 text-xs text-muted">{{ auth()->user()->name }}</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="side-item w-full">
                            <x-icon name="logout" class="size-5" />
                            Déconnexion
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </header>

    <main class="screen-scroll">
        <div
            id="alerts-root"
            class="screen-inner space-y-4 pb-10"
            data-live-url="{{ route('supervisor.alerts.live') }}"
            data-decide-url-template="{{ route('supervisor.alerts.decide', ['alert' => '__ID__']) }}"
            data-csrf="{{ csrf_token() }}"
            data-status="{{ $status ?? '' }}"
        >
            <div class="no-scrollbar flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Statut des alertes">
                @foreach ($filters as $value => $filter)
                    <a
                        href="{{ $filterUrl($value) }}"
                        data-alert-status="{{ $value }}"
                        @class(['chip', 'is-active' => ($status ?? '') === $value])
                        @if (($status ?? '') === $value) aria-current="page" @endif
                    >
                        {{ $filter['label'] }} (<span data-alert-count="{{ $value === '' ? 'all' : $value }}">{{ $filter['count'] }}</span>)
                    </a>
                @endforeach
            </div>

            <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="min-w-0 flex-1">
                    <label for="alerts-locality" class="field-label text-xs">Localité</label>
                    <div class="select-wrap">
                        <select id="alerts-locality" data-alert-filter="locality_id" class="select min-h-11">
                            <option value="">Toutes les localités</option>
                            @foreach ($localities as $locality)
                                <option value="{{ $locality->id }}" @selected((int) $localityId === $locality->id)>
                                    {{ $locality->name }}
                                </option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <label for="alerts-syndrome" class="field-label text-xs">Syndrome</label>
                    <div class="select-wrap">
                        <select id="alerts-syndrome" data-alert-filter="syndrome_id" class="select min-h-11">
                            <option value="">Tous les syndromes</option>
                            @foreach ($syndromes as $syndrome)
                                <option value="{{ $syndrome->id }}" @selected((int) $syndromeId === $syndrome->id)>
                                    {{ $syndrome->label }}
                                </option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                </div>
                <p id="alerts-live-status" class="text-xs text-muted sm:ml-auto" role="status" aria-live="polite"></p>
                <p class="text-xs leading-5 text-muted sm:basis-full">
                    Règle P-O4 : fenêtre <strong>J-7 → J-1</strong>. Les signalements du jour (J0) apparaissent sur le tableau de bord mais n’entrent dans la fenêtre d’alerte que le lendemain.
                </p>
            </div>

            <div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)]">
                <section id="alerts-list" class="space-y-3" aria-label="Liste des alertes" aria-live="polite">
                    @forelse ($alerts as $alert)
                        @php
                            $params = $alert->params_snapshot ?? [];
                            $windowDays = (int) ($params['window_days'] ?? 7);
                            $minCases = (int) ($params['min_cases'] ?? 5);
                            $multiplier = (float) ($params['multiplier'] ?? 2);
                            $refWeeks = (int) ($params['ref_weeks'] ?? 4);
                            $fmt = fn ($value) => (float) $value == (int) $value
                                ? (string) (int) $value
                                : number_format((float) $value, 1, ',', ' ');
                        @endphp
                        <article class="card">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <x-status :status="$alert->status" />
                                <span class="meta">
                                    @if ($alert->decided_at)
                                        Décision du {{ $alert->decided_at->format('d/m/Y à H:i') }}
                                    @else
                                        Détectée le {{ $alert->detected_at?->format('d/m/Y à H:i') }}
                                    @endif
                                </span>
                            </div>
                            <div class="mt-2">
                                <h2 class="text-base font-semibold leading-6">
                                    <a href="{{ route('supervisor.alerts.show', $alert) }}" class="hover:text-teal">
                                        {{ $alert->syndrome?->label }} · {{ $alert->locality?->name }}
                                    </a>
                                </h2>
                                <p class="mt-1 text-sm leading-5 text-muted">
                                    <strong class="text-teal-ink">{{ $alert->recent_cases }} cas</strong>
                                    sur {{ $windowDays }} jours ≥ max({{ $minCases }} ;
                                    {{ $fmt($multiplier) }} × {{ number_format((float) $alert->ref_mean, 2, ',', ' ') }})
                                    = {{ $fmt((float) $alert->threshold) }}
                                </p>
                                <p class="meta mt-1">
                                    Référence {{ $refWeeks }} semaines · seuil minimum {{ $minCases }} · multiplicateur {{ $fmt($multiplier) }}
                                </p>
                                @if ($alert->decider)
                                    <p class="meta mt-1">Décision de {{ \Illuminate\Support\Str::before($alert->decider->name, ' (') }}</p>
                                @endif
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @if ($alert->status === 'detectee')
                                    <button type="button" class="btn btn-primary btn-sm" data-alert-treat="{{ $alert->id }}">
                                        <x-icon name="alert" class="size-4" />
                                        Traiter l’alerte
                                    </button>
                                @elseif ($alert->status === 'validee')
                                    <a href="{{ route('supervisor.messages.index', ['alert_id' => $alert->id]) }}" class="btn btn-primary btn-sm">
                                        <x-icon name="send" class="size-4" />
                                        Publier un message de prévention pour cette zone
                                    </a>
                                    <button type="button" class="btn btn-outline btn-sm" data-alert-treat="{{ $alert->id }}">
                                        Clôturer
                                    </button>
                                @endif
                                <a href="{{ route('supervisor.alerts.show', $alert) }}" class="btn btn-neutral btn-sm">Voir le détail</a>
                            </div>
                        </article>
                    @empty
                        <div class="empty-state">
                            <span class="mx-auto grid size-12 place-items-center rounded-control bg-mint text-teal">
                                <x-icon name="check-circle" class="size-6" />
                            </span>
                            @if (($status ?? '') === 'detectee')
                                <p class="mt-3 font-semibold">Aucune alerte en attente.</p>
                                <p class="mt-1 text-sm leading-5 text-muted">
                                    La règle P-O4 compte les cas sur J-7 → J-1, par localité et syndrome, avec un minimum de 5.
                                    Un signalement du jour (J0) entre dans la fenêtre le lendemain.
                                </p>
                                <a href="{{ route('supervisor.dashboard') }}" class="btn btn-neutral btn-sm mt-3">Voir les derniers signalements</a>
                            @else
                                <p class="mt-3 font-semibold">Aucune alerte dans ce filtre.</p>
                                <p class="mt-1 text-sm text-muted">Modifiez le filtre pour consulter les autres alertes.</p>
                            @endif
                        </div>
                    @endforelse
                </section>

                <aside class="card h-fit" aria-labelledby="alert-history-title">
                    <h2 id="alert-history-title" class="section-title">Historique des alertes et des changements d’état</h2>
                    <div id="alerts-history" class="timeline mt-4">
                        @forelse ($recentEvents as $event)
                            <div class="timeline-item">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status :status="$event->to_status" />
                                    <span class="meta">{{ $event->created_at?->format('d/m/Y à H:i') }}</span>
                                </div>
                                <p class="mt-1 text-sm font-semibold leading-5">
                                    {{ $event->alert?->syndrome?->label }} · {{ $event->alert?->locality?->name }}
                                </p>
                                @if ($event->from_status)
                                    <p class="meta mt-0.5">
                                        {{ $statusLabel($event->from_status) }}
                                        → {{ $statusLabel($event->to_status) }}
                                    </p>
                                @endif
                                @if ($event->comment)
                                    <p class="mt-1 line-clamp-2 text-xs leading-5 text-muted">{{ $event->comment }}</p>
                                @endif
                                @if ($event->user)
                                    <p class="meta mt-1">{{ \Illuminate\Support\Str::before($event->user->name, ' (') }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-muted">Aucune décision enregistrée.</p>
                        @endforelse
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <dialog id="alert-action-dialog" class="dialog" aria-labelledby="alert-action-title">
        <form id="alert-action-form" method="POST" action="">
            @csrf
            <input type="hidden" name="decision_action" id="alert-action-kind" value="">
            <div class="dialog-header">
                <h2 id="alert-action-title" class="section-title">Traiter l’alerte</h2>
                <button type="button" class="icon-btn" data-dialog-close aria-label="Fermer">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>
            <div class="dialog-body space-y-3">
                <div class="rounded-control bg-mint-soft p-3">
                    <p id="alert-action-summary" class="text-sm font-semibold"></p>
                    <p id="alert-action-justification" class="mt-1 text-xs leading-5 text-muted"></p>
                </div>
                <div class="field">
                    <label for="alert-action-comment" class="field-label">Commentaire de décision</label>
                    <textarea
                        id="alert-action-comment"
                        name="comment"
                        class="textarea min-h-24"
                        minlength="5"
                        maxlength="1000"
                        required
                        placeholder="Expliquez brièvement votre décision."
                    ></textarea>
                    <p class="helper">5 caractères minimum. Le commentaire est conservé dans l’historique.</p>
                    <p id="alert-action-error" class="error-text" hidden></p>
                </div>
            </div>
            <div class="dialog-footer">
                <button type="button" class="btn btn-outline" data-dialog-close>Annuler</button>
                <button type="submit" class="btn btn-outline" data-alert-action="rejeter" hidden>Rejeter</button>
                <button type="submit" class="btn btn-primary" data-alert-action="valider" hidden>Valider l’alerte</button>
                <button type="submit" class="btn btn-outline" data-alert-action="cloturer" hidden>Clôturer l’alerte</button>
            </div>
        </form>
    </dialog>
@endsection
