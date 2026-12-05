@extends('layouts.app')

@section('title', 'Tableau de bord')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush

@section('content')
    @php
        $levelColors = [
            'red' => '#B91C1C',
            'orange' => '#EE7600',
            'amber' => '#F7B948',
            'green' => '#6BBF59',
        ];
        $levelOrder = ['red' => 0, 'orange' => 1, 'amber' => 2, 'green' => 3];
        $mapLocalities = collect($mapData['localities'])->sort(function ($a, $b) use ($levelOrder) {
            return (($levelOrder[$a['level'] ?? 'green'] ?? 4) <=> ($levelOrder[$b['level'] ?? 'green'] ?? 4))
                ?: strcmp($a['name'], $b['name']);
        })->values();
    @endphp

    <header class="appbar">
        <div class="appbar-inner">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Tableau de bord</h1>
                <p class="meta mt-0.5 hidden sm:block">Surveillance des syndromes et des alertes du district.</p>
            </div>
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
            id="dashboard-root"
            class="screen-inner space-y-4 pb-10"
            data-summary-url="{{ route('supervisor.api.summary') }}"
            data-series-url="{{ route('supervisor.api.series') }}"
            data-latest-url="{{ route('supervisor.api.latest') }}"
        >
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="meta">Rapport district</p>
                    <p class="text-sm font-semibold leading-5">Période {{ $reportPeriod['label'] }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('supervisor.report.csv') }}" class="btn btn-outline">
                        <x-icon name="download" />
                        Exporter CSV
                    </a>
                    <a href="{{ route('supervisor.report.print') }}" target="_blank" rel="noopener" class="btn btn-primary">
                        <x-icon name="file" />
                        Exporter Rapport PDF
                    </a>
                </div>
            </div>

            <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-end">
                <div class="min-w-0 flex-1">
                    <label for="dash-syndrome" class="field-label text-xs">Syndrome</label>
                    <div class="select-wrap">
                        <select id="dash-syndrome" class="select min-h-11">
                            <option value="">Tous les syndromes</option>
                            @foreach ($syndromes as $syndrome)
                                <option value="{{ $syndrome->id }}">{{ $syndrome->label }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <label for="dash-locality" class="field-label text-xs">Localité</label>
                    <div class="select-wrap">
                        <select id="dash-locality" class="select min-h-11">
                            <option value="">Toutes les localités</option>
                            @foreach ($localities as $locality)
                                <option value="{{ $locality->id }}">{{ $locality->name }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                </div>
                <div class="min-w-0 flex-1 sm:max-w-[190px]">
                    <label for="dash-period" class="field-label text-xs">Période</label>
                    <div class="select-wrap">
                        <select id="dash-period" class="select min-h-11">
                            <option value="7">7 derniers jours</option>
                            <option value="30" selected>30 derniers jours</option>
                            <option value="90">90 derniers jours</option>
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                </div>
            </div>

            <p id="dashboard-status" class="text-xs text-muted" role="status" aria-live="polite">Chargement des indicateurs…</p>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <section class="hero-stat flex flex-col justify-between gap-6 md:col-span-2" aria-labelledby="hero-locality">
                    <div class="flex items-start justify-between gap-3">
                        <p id="hero-locality" class="text-xs font-semibold text-white/75">Localité la plus touchée</p>
                        <x-icon name="line" class="size-5 text-white/70" />
                    </div>
                    <div>
                        <p id="hero-top-locality" class="text-[28px] font-semibold leading-9 tracking-[-0.02em]">Chargement…</p>
                        <p class="mt-1 flex flex-wrap items-baseline gap-2">
                            <span id="hero-top-total" class="text-2xl font-semibold leading-8">—</span>
                            <span class="text-sm text-white/75">signalements sur <span id="hero-window">30 derniers jours</span></span>
                        </p>
                    </div>
                </section>

                <section class="stat-card flex flex-col justify-between gap-4" aria-labelledby="kpi-total-label">
                    <p id="kpi-total-label" class="meta">Signalements sur la période</p>
                    <p id="kpi-total" class="stat-value">—</p>
                </section>

                <section class="stat-card flex flex-col justify-between gap-4" aria-labelledby="kpi-alerts-label">
                    <div>
                        <p id="kpi-alerts-label" class="meta">Alertes à traiter</p>
                        <p class="stat-value">{{ $pendingAlertsCount }}</p>
                    </div>
                    <a href="{{ route('supervisor.alerts.index', ['status' => 'detectee']) }}" class="link-arrow text-sm">
                        Voir les alertes
                        <x-icon name="chevron-right" class="size-4" />
                    </a>
                </section>
            </div>

            <section class="card overflow-hidden" aria-labelledby="map-title">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 id="map-title" class="section-title">Carte des alertes</h2>
                        <p class="meta mt-0.5">Carte indicative des 14 districts · 7 derniers jours.</p>
                    </div>
                    <div class="w-full sm:w-64">
                        <label for="map-syndrome" class="field-label text-xs">Syndrome</label>
                        <div class="select-wrap">
                            <select id="map-syndrome" class="select min-h-11">
                                <option value="">Tous les syndromes</option>
                                @foreach ($syndromes as $syndrome)
                                    <option value="{{ $syndrome->id }}">{{ $syndrome->label }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="size-5" />
                        </div>
                    </div>
                </div>

                <div
                    id="alert-map"
                    class="mt-4 grid gap-4 min-[1180px]:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]"
                    data-map-url="{{ route('supervisor.api.map') }}"
                    data-geojson-url="{{ asset('static/data/civ_districts.geojson') }}"
                >
                    <div class="civ-map-wrap relative mx-auto w-full max-w-[720px]">
                        <div
                            id="civ-map"
                            class="civ-map"
                            role="application"
                            aria-label="Carte choroplèthe des 14 districts administratifs de Côte d’Ivoire"
                        ></div>

                        <button type="button" id="civ-map-reset" class="civ-map-reset">
                            <x-icon name="pin" class="size-4" />
                            Recentrer
                        </button>

                        <div class="civ-map-legend" aria-label="Niveau de vigilance">
                            <p class="civ-map-legend-title">Niveau de vigilance</p>
                            <ul>
                                <li><span class="civ-legend-dot" style="background-color: #B91C1C"></span>Très élevé</li>
                                <li><span class="civ-legend-dot" style="background-color: #EE7600"></span>Élevé</li>
                                <li><span class="civ-legend-dot" style="background-color: #F7B948"></span>Modéré</li>
                                <li><span class="civ-legend-dot" style="background-color: #6BBF59"></span>Plus faible</li>
                            </ul>
                        </div>

                        <p class="civ-map-attribution">Limites : geoBoundaries · CC BY 4.0</p>

                        <div id="civ-map-fallback" class="civ-map-fallback" hidden>
                            La carte interactive n’a pas pu être chargée.
                        </div>
                    </div>

                    <aside id="map-panel" class="rounded-card border border-line bg-white p-4" aria-live="polite">
                        <div class="flex items-center justify-between gap-2">
                            <p class="meta">Vue du district</p>
                            <span class="pill pill-teal">7 jours</span>
                        </div>
                        <p class="mt-2 text-[28px] font-semibold leading-8">{{ $mapData['totals']['reports_7d'] }}</p>
                        <p class="text-sm leading-5 text-muted">signalements sur 7 jours</p>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <div class="rounded-control bg-mint-soft p-3">
                                <p class="meta">Localités en alerte</p>
                                <p class="mt-1 text-lg font-semibold">{{ $mapData['totals']['alert_localities'] }}</p>
                            </div>
                            <div class="rounded-control bg-mint-soft p-3">
                                <p class="meta">Alertes en attente</p>
                                <p class="mt-1 text-lg font-semibold">{{ $mapData['totals']['pending'] }}</p>
                            </div>
                        </div>
                        <p class="mt-4 text-xs font-semibold text-muted">Localités</p>
                        <div class="mt-1 max-h-64 space-y-1 overflow-y-auto" data-map-list>
                            @foreach ($mapLocalities as $locality)
                                <button
                                    type="button"
                                    class="map-locality-row flex w-full items-center justify-between gap-2 rounded-control px-2 py-2 text-left text-sm transition-colors hover:bg-mint-soft"
                                    data-map-locality="{{ $locality['id'] }}"
                                    data-district="{{ $locality['district_key'] }}"
                                >
                                    <span class="flex min-w-0 items-center gap-2">
                                        <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $levelColors[$locality['level']] ?? '#6BBF59' }}"></span>
                                        <span class="truncate">{{ $locality['name'] }}</span>
                                    </span>
                                    <span class="meta shrink-0">{{ $locality['reports_7d'] }}</span>
                                </button>
                            @endforeach
                        </div>
                        <div id="map-district-detail" class="mt-3" hidden></div>
                        <p class="mt-3 text-xs leading-5 text-muted">Cliquez sur un district ou une localité pour afficher son détail.</p>
                    </aside>
                </div>

                <p id="map-status" class="mt-2 text-xs text-muted" role="status" aria-live="polite"></p>
            </section>

            <div class="grid gap-4 xl:grid-cols-2">
                <section class="card" aria-labelledby="chart-localities-title">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="chart-localities-title" class="section-title">Signalements par localité</h2>
                        <span class="meta">Sur la période</span>
                    </div>
                    <div class="relative mt-4 h-64">
                        <canvas id="chart-localities" role="img" aria-label="Nombre de signalements par localité"></canvas>
                    </div>
                </section>

                <section class="card" aria-labelledby="chart-days-title">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="chart-days-title" class="section-title">Signalements par jour</h2>
                        <span class="meta">Évolution</span>
                    </div>
                    <div class="relative mt-4 h-64">
                        <canvas id="chart-days" role="img" aria-label="Évolution quotidienne des signalements"></canvas>
                    </div>
                </section>
            </div>

            <section class="card" aria-labelledby="latest-reports-title">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="latest-reports-title" class="section-title">Derniers signalements</h2>
                    <a href="{{ route('supervisor.alerts.index') }}" class="text-btn">Voir les alertes</a>
                </div>
                <div id="latest-reports" class="mt-2" aria-busy="true">
                    <p class="px-1 py-6 text-sm text-muted">Chargement des signalements…</p>
                </div>
            </section>
        </div>
    </main>

    <script type="application/json" id="map-data">@json($mapData)</script>
@endsection
