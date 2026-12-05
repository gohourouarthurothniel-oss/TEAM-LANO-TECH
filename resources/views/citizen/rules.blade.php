@extends('layouts.app')

@section('title', 'Règles d’évaluation')

@php
    $levels = [
        'eleve' => ['label' => 'Vigilance élevée', 'pill' => 'pill-danger'],
        'modere' => ['label' => 'Vigilance modérée', 'pill' => 'pill-amber'],
        'faible' => ['label' => 'Vigilance faible', 'pill' => 'pill-success'],
    ];
@endphp

@section('content')
    @include('partials.notice', ['width' => 'wide'])

    <header class="appbar">
        <div class="appbar-inner">
            <a href="{{ route('citizen.home') }}" class="back-btn" aria-label="Retour à l’accueil">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            <h1 class="appbar-title">Règles d’évaluation</h1>
        </div>
    </header>

    <main class="screen-scroll">
        <div class="screen-inner space-y-5 pb-10">
            <p class="max-w-3xl text-sm leading-5 text-muted">
                Le niveau dépend des symptômes, de l’âge, de la durée et des signes de gravité. Voici les trois niveaux possibles.
            </p>

            <div class="grid gap-4 lg:grid-cols-3">
                @foreach ($levels as $key => $level)
                    <section class="card flex h-full flex-col">
                        <span class="pill {{ $level['pill'] }} self-start">{{ $level['label'] }}</span>
                        <p class="mt-3 text-sm leading-5 text-teal-ink">{{ $config['rules'][$key] ?? '' }}</p>
                        <p class="mt-3 text-sm leading-5 text-muted">{{ $config['advice'][$key] ?? '' }}</p>
                    </section>
                @endforeach
            </div>

            <section aria-labelledby="critical-signs">
                <h2 id="critical-signs" class="section-title mb-3">Signes de gravité</h2>
                <div class="card divide-y divide-line p-0">
                    @foreach ($config['signs'] as $sign)
                        <div class="flex items-center justify-between gap-4 px-5 py-3.5">
                            <p class="text-sm leading-5">{{ $sign['label'] }}</p>
                            @if ($sign['critical'])
                                <span class="pill pill-danger shrink-0">Critique</span>
                            @else
                                <span class="pill pill-muted shrink-0">À surveiller</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="max-w-2xl text-xs leading-5 text-muted">{{ $config['disclaimer'] }}</p>
                <a href="{{ route('citizen.report.create') }}" class="btn btn-primary sm:w-auto">Faire un signalement</a>
            </div>

            <p class="caption leading-5">
                Sources :
                <a class="underline underline-offset-2 hover:text-teal" href="https://www.who.int/news-room/fact-sheets/detail/diarrhoeal-disease" target="_blank" rel="noopener">OMS — Maladies diarrhéiques</a>,
                <a class="underline underline-offset-2 hover:text-teal" href="https://www.sante.gouv.ci" target="_blank" rel="noopener">Ministère de la Santé et de l’Hygiène Publique de Côte d’Ivoire</a>.
                Règles de classement : cahier des charges DATA354, Sujet 1 (P-O2 et P-O4).
            </p>
        </div>
    </main>
@endsection
