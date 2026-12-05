@extends('layouts.app')

@section('title', 'Conduite à tenir')

@php
    $level = $result['level'] ?? $report->vigilance_level ?? 'faible';
    $levels = [
        'eleve' => [
            'label' => 'Vigilance élevée',
            'pill' => 'pill-danger',
            'headline' => 'Rendez-vous sans attendre au centre de santé le plus proche.',
        ],
        'modere' => [
            'label' => 'Vigilance modérée',
            'pill' => 'pill-amber',
            'headline' => 'Consultez un centre de santé dans les 24 heures.',
        ],
        'faible' => [
            'label' => 'Vigilance faible',
            'pill' => 'pill-success',
            'headline' => 'Surveillez l’évolution à domicile.',
        ],
    ];
    $meta = $levels[$level] ?? $levels['faible'];
    $signs = config('sentinelle.signs', []);
    $reportedSigns = array_values(array_intersect(
        (array) ($report->severity_signs ?? []),
        array_keys($signs)
    ));
    $emergency = config('sentinelle.emergency_number', '185');
@endphp

@section('content')
    @include('partials.notice', ['width' => 'narrow'])
    @include('partials.page-audio-button')

    <header class="appbar">
        <div class="appbar-inner narrow">
            <a href="{{ route('citizen.home') }}" class="back-btn" aria-label="Retour à l’accueil">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            <h1 class="appbar-title">Conduite à tenir</h1>
            <a href="{{ route('citizen.home') }}" class="icon-btn" aria-label="Aller à l’accueil">
                <x-icon name="home" class="size-5" />
            </a>
        </div>
    </header>

    <main class="screen-scroll">
        <div class="screen-inner narrow space-y-4 pb-10">

            <p class="flex items-center gap-2 text-sm leading-5 text-muted">
                <x-icon name="check-circle" class="size-5 text-success" />
                <span>Votre signalement a été enregistré anonymement.</span>
            </p>

            <section class="space-y-2" aria-labelledby="result-headline">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="pill {{ $meta['pill'] }}">{{ $meta['label'] }}</span>
                    <span class="meta">
                        <span>{{ $report->syndrome?->label }}</span>
                        · {{ $report->locality?->name }}
                    </span>
                </div>
                <h1 id="result-headline" class="text-[28px] font-semibold leading-9 tracking-[-0.02em]">
                    {{ $meta['headline'] }}
                </h1>
                <p class="text-sm leading-5 text-muted">{{ $result['advice'] ?? '' }}</p>
                <p class="caption">Ceci n’est pas un diagnostic.</p>
            </section>

            @if ($level === 'eleve')
                <section class="alert-banner" aria-labelledby="urgent-title">
                    <h2 id="urgent-title">
                        <x-icon name="alert" class="size-5" />
                        <span>Urgence médicale</span>
                    </h2>
                    <p class="mt-2 text-sm leading-5 text-teal-ink">
                        <span>Si la personne ne répond pas ou respire difficilement, appelez immédiatement les secours au</span>
                        <strong class="font-semibold">{{ $emergency }}</strong>.
                    </p>
                    <a href="tel:{{ $emergency }}" class="btn btn-danger-outline btn-block mt-3 bg-white">
                        <x-icon name="phone" />
                        <span>Appeler les secours</span>
                    </a>
                </section>
            @endif

            <section class="card" aria-labelledby="why-level">
                <h2 id="why-level" class="section-title">Pourquoi ce niveau ?</h2>
                <ul class="mt-3 space-y-2">
                    @forelse (($result['rules'] ?? []) as $rule)
                        <li class="flex items-start gap-2 text-sm leading-5">
                            <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-teal" />
                            {{ $rule }}
                        </li>
                    @empty
                        <li class="text-sm leading-5 text-muted">Aucun critère de gravité n’a été identifié.</li>
                    @endforelse
                </ul>

                <div class="divider mt-4 pt-4">
                    <p class="text-xs font-semibold text-muted">Signes déclarés</p>
                    @if ($reportedSigns !== [])
                        <ul class="mt-2 space-y-1.5">
                            @foreach ($reportedSigns as $key)
                                <li class="text-sm leading-5">{{ $signs[$key]['label'] ?? $key }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-1 text-sm leading-5 text-muted">Aucun signe de gravité déclaré.</p>
                    @endif
                </div>
            </section>

            <div class="space-y-3">
                <a href="{{ route('citizen.feed', ['locality' => $report->locality_id]) }}" class="btn btn-primary btn-block">
                    <span>Voir les conseils de prévention</span>
                </a>
                <a href="{{ route('citizen.rules') }}" class="btn btn-outline btn-block"><span>Voir toutes les règles d’évaluation</span></a>
                <a href="{{ route('citizen.report.create') }}" class="btn btn-neutral btn-block"><span>Faire un autre signalement</span></a>
            </div>

            <p class="caption">
                Cet outil ne pose pas de diagnostic médical. En cas de signes graves, rendez-vous immédiatement au centre de santé le plus proche.
            </p>
        </div>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('static/js/audio-reader.js') }}" defer></script>
@endpush
