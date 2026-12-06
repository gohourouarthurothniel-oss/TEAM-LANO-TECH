@extends('layouts.app')

@section('title', 'Signes de gravité')

@php
    $selectedSigns = (array) old('signs', $report->severity_signs ?? []);
    $syndromesLabel = $report->syndromes->isNotEmpty()
        ? $report->syndromes->pluck('label')->join(', ')
        : ($report->syndrome?->label ?? 'Symptômes signalés');
@endphp

@section('content')

    <header class="appbar">
        <div class="appbar-inner narrow">
            <a href="{{ route('citizen.home') }}" class="back-btn" aria-label="Retour à l’accueil">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            <h1 class="appbar-title">Signes de gravité</h1>
        </div>
    </header>

    <main class="screen-scroll">
        <div class="screen-inner narrow space-y-4 pb-8">

            <div>
                <div class="flex items-center justify-between text-xs leading-4 text-muted">
                    <span>Étape 2 sur 2</span>
                    <span>Gravité</span>
                </div>
                <div class="steps-track mt-2">
                    <span class="steps-fill" style="width: 100%"></span>
                </div>
            </div>

            <div class="card flex items-center gap-3 p-4">
                <span class="grid size-10 shrink-0 place-items-center rounded-control bg-mint text-teal">
                    <x-icon name="droplet" class="size-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-semibold">{{ $syndromesLabel }}</p>
                    <p class="meta mt-0.5">{{ $report->locality?->name }} · <span>signalement anonyme</span></p>
                </div>
            </div>

            <p class="flex items-start gap-2 text-sm leading-5 text-muted">
                <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-teal" />
                <span>Cochez les signes présents. Dans le doute, répondez Oui.</span>
            </p>

            @if ($errors->any())
                <div class="error-summary" role="alert">{{ $errors->first() }}</div>
            @endif

            <form id="orientation-form" method="POST" action="{{ route('citizen.orientation.store', ['token' => $report->public_token]) }}">
                @csrf

                <div class="card divide-y divide-line p-0">
                    @foreach ($signsConfig as $key => $sign)
                        @php $isChecked = in_array($key, $selectedSigns, true); @endphp
                        <label class="flex min-h-16 cursor-pointer items-center justify-between gap-4 px-4 py-3">
                            <span class="text-sm leading-5">{{ $sign['label'] }}</span>
                            <span
                                @class(['sign-toggle', 'is-yes' => $isChecked, 'is-no' => !$isChecked])
                                data-sign-toggle
                            >
                                <input
                                    type="checkbox"
                                    name="signs[]"
                                    value="{{ $key }}"
                                    aria-label="{{ $sign['label'] }} — cocher pour Oui"
                                    @checked($isChecked)
                                >
                                <span class="no" aria-hidden="true">Non</span>
                                <span class="yes" aria-hidden="true">Oui</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </form>

            <p class="flex items-start gap-2 text-xs leading-5 text-muted">
                <x-icon name="lock" class="mt-0.5 size-4 shrink-0 text-teal" />
                <span>Vos réponses servent uniquement à vous orienter. Elles ne constituent pas un diagnostic.</span>
            </p>
        </div>
    </main>

    <div class="shrink-0 border-t border-line bg-mint px-5 py-3">
        <div class="mx-auto flex max-w-[940px] justify-end">
            <button type="submit" form="orientation-form" class="btn btn-primary w-full sm:w-auto sm:min-w-[280px]">
                <span>Voir ma conduite à tenir</span>
                <x-icon name="arrow-right" />
            </button>
        </div>
    </div>
@endsection

