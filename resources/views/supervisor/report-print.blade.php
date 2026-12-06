@extends('layouts.print')

@section('title', 'rapport_sanitaire_hebdomadaire_' . $filename_date)

@section('content')
    <header class="report-header">
        <div class="report-brand">
            <img
                src="{{ asset('images/brand/logo-dark.svg') }}"
                alt="Sentinelle Santé"
                class="report-logo"
                width="950"
                height="330"
            >
            <div>
                <p class="eyebrow">République de Côte d’Ivoire — District Sanitaire</p>
                <h1>Rapport Hebdomadaire de Surveillance Épidémiologique</h1>
            </div>
        </div>

        <div class="report-meta">
            <p><span>Généré le</span><strong>{{ $generated_at }}</strong></p>
            <p><span>Période couverte</span><strong>[J-7 à J-1] · {{ $period['label'] }}</strong></p>
            <p><span>Document</span><strong>Surveillance communautaire</strong></p>
        </div>
    </header>

    <section class="report-section" aria-labelledby="synthese-title">
        <h2 id="synthese-title" class="section-heading">Synthèse de la semaine</h2>
        <div class="kpi-grid">
            <div class="kpi">
                <span>Signalements de la semaine</span>
                <strong>{{ $kpis['reports'] }}</strong>
            </div>
            <div class="kpi">
                <span>Localités surveillées</span>
                <strong>{{ $kpis['localities'] }}</strong>
            </div>
            <div class="kpi">
                <span>Alertes déclenchées</span>
                <strong>{{ $kpis['alerts'] }}</strong>
            </div>
            <div class="kpi">
                <span>Alertes validées</span>
                <strong>{{ $kpis['validated'] }}</strong>
            </div>
            <div class="kpi">
                <span>Alertes rejetées</span>
                <strong>{{ $kpis['rejected'] }}</strong>
            </div>
        </div>
    </section>

    <section class="report-section" aria-labelledby="alertes-title">
        <h2 id="alertes-title" class="section-heading">Alertes et justifications (P-O4)</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Localité</th>
                    <th>Syndrome</th>
                    <th>Cas récents</th>
                    <th>Moyenne réf.</th>
                    <th>Seuil</th>
                    <th>Statut</th>
                    <th>Commentaire du superviseur</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alerts as $alert)
                    <tr>
                        <td data-label="Localité">{{ $alert['locality'] }}</td>
                        <td data-label="Syndrome">{{ $alert['syndrome'] }}</td>
                        <td data-label="Cas récents" class="num">{{ $alert['recent_cases'] }}</td>
                        <td data-label="Moyenne réf." class="num">{{ number_format($alert['ref_mean'], 2, ',', ' ') }}</td>
                        <td data-label="Seuil" class="num">{{ number_format($alert['threshold'], 2, ',', ' ') }}</td>
                        <td data-label="Statut">
                            <span class="report-status status-{{ $alert['status'] }}">
                                <span class="status-dot" aria-hidden="true"></span>
                                {{ $alert['status_label'] }}
                            </span>
                        </td>
                        <td data-label="Commentaire">{{ $alert['comment'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Aucune alerte sur la période.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <section class="report-section" aria-labelledby="messages-title">
        <h2 id="messages-title" class="section-heading">Actions de sensibilisation (P-O6)</h2>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Message de prévention</th>
                    <th>Syndrome</th>
                    <th>Localités ciblées</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($messages as $message)
                    <tr>
                        <td data-label="Message">
                            <span class="message-title">{{ $message['title'] }}</span>
                            @if ($message['author'])
                                <span class="message-author">Publié par {{ $message['author'] }}</span>
                            @endif
                        </td>
                        <td data-label="Syndrome">{{ $message['syndrome'] }}</td>
                        <td data-label="Localités ciblées">{{ $message['localities'] }}</td>
                        <td data-label="Date" class="num">{{ $message['published_at'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty">Aucun message de prévention publié sur la période.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    <footer class="report-footer">
        <p>
            Document d’aide à la décision — Données anonymisées agrégées par localité.
            Cet outil ne pose pas de diagnostic médical.
        </p>
        <p>Sentinelle Santé · Rapport généré le {{ $generated_at }}.</p>
    </footer>
@endsection
