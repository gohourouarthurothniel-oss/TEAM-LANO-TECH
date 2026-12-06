@extends('layouts.app')

@section('title', 'Détail de l’alerte')

@php
    $params = $alert->params_snapshot ?? [];
    $windowDays = (int) ($params['window_days'] ?? 7);
    $minCases = (int) ($params['min_cases'] ?? 5);
    $multiplier = (float) ($params['multiplier'] ?? 2);
    $refWeeks = (int) ($params['ref_weeks'] ?? 4);
    $cases = (int) $alert->recent_cases;
    $threshold = (float) $alert->threshold;
    $refMean = (float) $alert->ref_mean;
    $scale = max($cases, $threshold, 1) * 1.15;
    $filled = min(14, max(0, (int) round(($cases / $scale) * 14)));
    $marker = min(100, max(0, ($threshold / $scale) * 100));
    $fmt = fn ($value) => (float) $value == (int) $value ? (string) (int) $value : number_format((float) $value, 1, ',', ' ');
    $statusEvents = $alert->events->sortBy('created_at');
@endphp

@section('content')
    <header class="appbar">
        <div class="appbar-inner narrow">
            <a href="{{ route('supervisor.alerts.index') }}" class="back-btn" aria-label="Retour aux alertes">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            <h1 class="appbar-title">Alerte</h1>
            <x-status :status="$alert->status" pill />
        </div>
    </header>

    <main class="screen-scroll">
        <div class="screen-inner narrow space-y-4 pb-10">
            @if (session('status'))
                <div class="confirmation-banner" role="status">
                    <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0" />
                    <p>{{ session('status') }}</p>
                </div>
            @endif

            <div>
                <h2 class="text-[28px] font-semibold leading-9 tracking-[-0.02em]">
                    {{ $alert->syndrome?->label }} · {{ $alert->locality?->name }}
                </h2>
                <p class="meta mt-1">
                    Détectée le {{ $alert->detected_at?->format('d/m/Y à H:i') }}
                    @if ($alert->decider)
                        · Décision de {{ \Illuminate\Support\Str::before($alert->decider->name, ' (') }}
                        @if ($alert->decided_at)
                            le {{ $alert->decided_at->format('d/m/Y à H:i') }}
                        @endif
                    @endif
                </p>
            </div>

            <section class="card" aria-labelledby="why-alert">
                <h2 id="why-alert" class="section-title">Pourquoi cette alerte ?</h2>
                <p class="mt-3 rounded-control bg-mint-soft px-4 py-3 text-sm leading-5">
                    {{ $cases }} cas sur {{ $windowDays }} jours ≥ max({{ $minCases }} ; {{ $fmt($multiplier) }} × {{ number_format($refMean, 2, ',', ' ') }}) = {{ $fmt($threshold) }}
                </p>

                <div class="mt-4">
                    <div class="relative">
                        <div class="gauge-track" aria-hidden="true">
                            @for ($i = 0; $i < 14; $i++)
                                <span @class(['gauge-tick', 'is-filled' => $i < $filled])></span>
                            @endfor
                        </div>
                        <span class="gauge-marker" style="left: {{ $marker }}%" aria-hidden="true"></span>
                    </div>
                    <div class="mt-2 flex items-center justify-between text-xs leading-4 text-muted">
                        <span>{{ $cases }} cas observés</span>
                        <span class="font-semibold text-amber">Seuil d’alerte : {{ $fmt($threshold) }}</span>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-3 gap-3 border-t border-line pt-4">
                    <div>
                        <p class="text-xl font-semibold leading-7">{{ $cases }}</p>
                        <p class="meta">Cas récents ({{ $windowDays }} j)</p>
                    </div>
                    <div>
                        <p class="text-xl font-semibold leading-7">{{ number_format($refMean, 2, ',', ' ') }}</p>
                        <p class="meta">Moyenne de référence</p>
                    </div>
                    <div>
                        <p class="text-xl font-semibold leading-7">{{ $fmt($threshold) }}</p>
                        <p class="meta">Seuil</p>
                    </div>
                </div>
            </section>

            <section class="card" aria-labelledby="params-used">
                <h2 id="params-used" class="section-title">Paramètres utilisés</h2>
                <div class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
                    <div>
                        <p class="meta">Minimum de cas</p>
                        <p class="text-sm font-semibold">{{ $minCases }}</p>
                    </div>
                    <div>
                        <p class="meta">Multiplicateur</p>
                        <p class="text-sm font-semibold">{{ $fmt($multiplier) }}</p>
                    </div>
                    <div>
                        <p class="meta">Fenêtre récente</p>
                        <p class="text-sm font-semibold">{{ $windowDays }} jours</p>
                    </div>
                    <div>
                        <p class="meta">Semaines de référence</p>
                        <p class="text-sm font-semibold">{{ $refWeeks }}</p>
                    </div>
                </div>
            </section>

            <section class="card" aria-labelledby="history-title">
                <h2 id="history-title" class="section-title">Historique</h2>
                <div class="timeline mt-4">
                    @foreach ($statusEvents as $event)
                        <div class="timeline-item">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-status :status="$event->to_status" />
                                <span class="meta">{{ $event->created_at?->format('d/m/Y à H:i') }}</span>
                            </div>
                            @if ($event->comment)
                                <p class="mt-1 text-sm leading-5">{{ $event->comment }}</p>
                            @endif
                            @if ($event->user)
                                <p class="meta mt-0.5">{{ \Illuminate\Support\Str::before($event->user->name, ' (') }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            @if ($alert->status === 'detectee')
                <section class="card" aria-labelledby="decision-title">
                    <h2 id="decision-title" class="section-title">Décision</h2>
                    <form method="POST" action="{{ route('supervisor.alerts.decide', $alert) }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label for="decision-comment" class="field-label">Commentaire de décision</label>
                            <textarea
                                id="decision-comment"
                                name="comment"
                                class="textarea min-h-24"
                                minlength="5"
                                required
                                placeholder="Expliquez brièvement votre décision."
                                @error('comment') aria-invalid="true" @enderror
                            >{{ old('comment') }}</textarea>
                            <p class="helper">5 caractères minimum. Le commentaire est conservé dans l’historique.</p>
                            <x-error name="comment" />
                            @error('action')
                                <p class="error-text">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button type="submit" name="action" value="rejeter" class="btn btn-outline" data-confirm="Rejeter cette alerte ?">
                                Rejeter
                            </button>
                            <button type="submit" name="action" value="valider" class="btn btn-primary">
                                <x-icon name="check" />
                                Valider l’alerte
                            </button>
                        </div>
                    </form>
                </section>
            @elseif ($alert->status === 'validee')
                <section class="card space-y-4" aria-labelledby="actions-title">
                    <div>
                        <h2 id="actions-title" class="section-title">Actions</h2>
                        <p class="mt-1 text-sm leading-5 text-muted">
                            L’alerte est validée. Informez la population ou clôturez le suivi.
                        </p>
                    </div>
                    <a href="{{ route('supervisor.messages.index', ['alert_id' => $alert->id]) }}" class="btn btn-primary btn-block">
                        <x-icon name="send" />
                        Publier un message de prévention pour cette zone
                    </a>
                    <details class="rounded-control border border-line p-3">
                        <summary class="cursor-pointer text-sm font-semibold text-muted">Clôturer l’alerte</summary>
                        <form method="POST" action="{{ route('supervisor.alerts.decide', $alert) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label for="close-comment" class="field-label">Commentaire de clôture</label>
                                <textarea
                                    id="close-comment"
                                    name="comment"
                                    class="textarea min-h-20"
                                    minlength="5"
                                    required
                                    placeholder="Précisez le motif de clôture."
                                ></textarea>
                                <x-error name="comment" />
                            </div>
                            <button type="submit" name="action" value="cloturer" class="btn btn-outline btn-block" data-confirm="Clôturer cette alerte ?">
                                Clôturer l’alerte
                            </button>
                        </form>
                    </details>
                </section>
            @else
                <div class="info-banner" role="status">
                    <x-icon name="info" class="mt-0.5 size-5 shrink-0 text-teal" />
                    <p>
                        Cette alerte est {{ $alert->status === 'rejetee' ? 'rejetée' : ($alert->status === 'cloturee' ? 'clôturée' : 'obsolète') }}.
                        Aucune action n’est disponible.
                    </p>
                </div>
            @endif

            @if ($errors->any() && !$errors->has('comment'))
                <div class="error-summary" role="alert">{{ $errors->first() }}</div>
            @endif

            <a href="{{ route('supervisor.alerts.index') }}" class="btn btn-neutral btn-block">Retour aux alertes</a>
        </div>
    </main>
@endsection
