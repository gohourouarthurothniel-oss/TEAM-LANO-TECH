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
@endphp

@section('content')
    <header class="appbar">
        <div class="appbar-inner">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Alertes</h1>
                <p class="meta mt-0.5 hidden sm:block">Détections automatiques et décisions du superviseur.</p>
            </div>
            <a href="{{ route('supervisor.alerts.index', request()->only('status')) }}" class="icon-btn" aria-label="Actualiser les alertes">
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
        <div class="screen-inner space-y-4 pb-10">
            <div class="no-scrollbar flex gap-2 overflow-x-auto pb-1">
                @foreach ($filters as $value => $filter)
                    <a
                        href="{{ route('supervisor.alerts.index', $value === '' ? [] : ['status' => $value]) }}"
                        @class(['chip', 'is-active' => ($status ?? '') === $value])
                        @if (($status ?? '') === $value) aria-current="page" @endif
                    >
                        {{ $filter['label'] }} ({{ $filter['count'] }})
                    </a>
                @endforeach
            </div>

            <div class="grid gap-4 xl:grid-cols-[minmax(0,1.65fr)_minmax(0,1fr)]">
                <section class="space-y-3" aria-label="Liste des alertes">
                    @forelse ($alerts as $alert)
                        <a href="{{ route('supervisor.alerts.show', $alert) }}" class="card card-hover block">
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
                            <div class="mt-2 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h2 class="text-base font-semibold leading-6">
                                        {{ $alert->syndrome?->label }} · {{ $alert->locality?->name }}
                                    </h2>
                                    <p class="mt-1 text-sm leading-5 text-muted">
                                        {{ $alert->recent_cases }} cas sur la fenêtre active, seuil
                                        {{ (float) $alert->threshold == (int) $alert->threshold ? (int) $alert->threshold : number_format((float) $alert->threshold, 1, ',', ' ') }}
                                    </p>
                                    @if ($alert->decider)
                                        <p class="meta mt-1">Décision de {{ \Illuminate\Support\Str::before($alert->decider->name, ' (') }}</p>
                                    @endif
                                </div>
                                <x-icon name="chevron-right" class="mt-1 size-5 shrink-0 text-muted" />
                            </div>
                        </a>
                    @empty
                        <div class="empty-state">
                            <span class="mx-auto grid size-12 place-items-center rounded-control bg-mint text-teal">
                                <x-icon name="check-circle" class="size-6" />
                            </span>
                            <p class="mt-3 font-semibold">Aucune alerte dans ce filtre.</p>
                            <p class="mt-1 text-sm text-muted">Modifiez le filtre pour consulter les autres alertes.</p>
                        </div>
                    @endforelse
                </section>

                <aside class="card h-fit" aria-labelledby="recent-events-title">
                    <h2 id="recent-events-title" class="section-title">Dernières décisions</h2>
                    @if ($recentEvents->isEmpty())
                        <p class="mt-3 text-sm text-muted">Aucune décision enregistrée.</p>
                    @else
                        <div class="timeline mt-4">
                            @foreach ($recentEvents as $event)
                                <div class="timeline-item">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status :status="$event->to_status" />
                                        <span class="meta">{{ $event->created_at?->format('d/m/Y à H:i') }}</span>
                                    </div>
                                    <p class="mt-1 text-sm font-semibold leading-5">
                                        {{ $event->alert?->syndrome?->label }} · {{ $event->alert?->locality?->name }}
                                    </p>
                                    @if ($event->comment)
                                        <p class="mt-1 line-clamp-2 text-xs leading-5 text-muted">{{ $event->comment }}</p>
                                    @endif
                                    @if ($event->user)
                                        <p class="meta mt-1">{{ \Illuminate\Support\Str::before($event->user->name, ' (') }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </aside>
            </div>
        </div>
    </main>
@endsection
