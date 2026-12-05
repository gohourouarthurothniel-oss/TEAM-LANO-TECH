@extends('layouts.app')

@section('title', 'Signalement terrain')

@php
    $syndromeIcons = [
        'fievre_eruption' => 'skin',
        'fievre_toux' => 'lungs',
        'diarrhee_aigue' => 'droplet',
        'fievre_seule' => 'thermometer',
    ];
    $syndromeDescriptions = [
        'fievre_eruption' => 'Boutons ou plaques sur la peau.',
        'fievre_toux' => 'Toux sèche ou grasse.',
        'diarrhee_aigue' => 'Trois selles liquides ou plus.',
        'fievre_seule' => 'Sans autre signe visible.',
    ];
    $ages = ['0-4' => '0–4 ans', '5-14' => '5–14 ans', '15-49' => '15–49 ans', '50-64' => '50–64 ans', '65+' => '65 ans et plus'];
    $defaultSyndrome = old('syndrome_id', $syndromes->first()?->id);
    $dateToday = now()->toDateString();
    $dateYesterday = now()->subDay()->toDateString();
    $dateTwoDays = now()->subDays(2)->toDateString();
    $dateFiveDays = now()->subDays(5)->toDateString();
@endphp

@section('content')
    <header class="appbar">
        <div class="appbar-inner narrow">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Signalement terrain</h1>
                <p class="meta mt-0.5 hidden sm:block">Enregistrement d’un cas observé dans votre zone.</p>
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
        <div class="screen-inner narrow space-y-4 pb-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="pill pill-teal">
                    <x-icon name="lock" class="mr-1 size-3.5" />
                    Zone : {{ $user->locality?->name ?? 'Non assignée' }}
                </span>
                <span class="meta">Source : agent de santé</span>
            </div>

            @if ($errors->any())
                <div class="error-summary" role="alert">
                    <p class="font-semibold">Vérifiez les informations saisies.</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="asc-report-form" method="POST" action="{{ route('asc.report.store') }}" class="space-y-5">
                @csrf

                <fieldset class="field">
                    <legend class="field-label">Syndrome observé</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($syndromes as $syndrome)
                            <label class="choice">
                                <input type="radio" name="syndrome_id" value="{{ $syndrome->id }}" @checked((int) $defaultSyndrome === $syndrome->id)>
                                <span class="choice-box">
                                    <span class="choice-check"><x-icon name="check" /></span>
                                    <x-icon :name="$syndromeIcons[$syndrome->code] ?? 'thermometer'" class="size-6" />
                                    <strong>{{ $syndrome->label }}</strong>
                                    <small>{{ $syndromeDescriptions[$syndrome->code] ?? 'Symptôme surveillé.' }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-error name="syndrome_id" />
                </fieldset>

                <div class="field">
                    <label for="asc-onset" class="field-label">Date de début des symptômes</label>
                    <div class="select-wrap">
                        <select id="asc-onset" name="onset_date" class="select" required @error('onset_date') aria-invalid="true" @enderror>
                            <option value="{{ $dateToday }}" @selected(old('onset_date') === $dateToday)>Aujourd’hui</option>
                            <option value="{{ $dateYesterday }}" @selected(old('onset_date') === $dateYesterday)>Hier</option>
                            <option value="{{ $dateTwoDays }}" @selected(old('onset_date') === $dateTwoDays)>Il y a 2 à 3 jours</option>
                            <option value="{{ $dateFiveDays }}" @selected(old('onset_date') === $dateFiveDays)>Il y a 4 jours et plus</option>
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                    <x-error name="onset_date" />
                </div>

                <fieldset class="field">
                    <legend class="field-label">Tranche d’âge</legend>
                    <div class="chip-row">
                        @foreach ($ages as $value => $label)
                            <label class="chip">
                                <input class="sr-only" type="radio" name="age_group" value="{{ $value }}" @checked(old('age_group', '15-49') === $value)>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-error name="age_group" />
                </fieldset>

                <fieldset class="field">
                    <legend class="field-label">Sexe</legend>
                    <div class="segmented two">
                        <label>
                            <input type="radio" name="sex" value="F" @checked(old('sex', 'F') === 'F')>
                            <span>Féminin</span>
                        </label>
                        <label>
                            <input type="radio" name="sex" value="M" @checked(old('sex') === 'M')>
                            <span>Masculin</span>
                        </label>
                    </div>
                    <x-error name="sex" />
                </fieldset>

                <div class="field">
                    <span class="field-label">Personnes dans le foyer</span>
                    <div class="flex items-center justify-between gap-4">
                        <p class="helper mt-0">Vous inclus.</p>
                        <div class="stepper">
                            <button type="button" data-step="-1" aria-label="Retirer une personne">
                                <x-icon name="minus" class="size-4" />
                            </button>
                            <input
                                type="number"
                                name="household_count"
                                value="{{ old('household_count', 1) }}"
                                min="1"
                                max="20"
                                aria-label="Nombre de personnes dans le foyer"
                            >
                            <button type="button" data-step="1" aria-label="Ajouter une personne">
                                <x-icon name="plus" class="size-4" />
                            </button>
                        </div>
                    </div>
                    <x-error name="household_count" />
                </div>
            </form>
        </div>
    </main>

    <div class="shrink-0 border-t border-line bg-mint px-5 py-3">
        <div class="mx-auto flex max-w-[940px] justify-end">
            <button type="submit" form="asc-report-form" class="btn btn-primary w-full sm:w-auto sm:min-w-[280px]">
                Enregistrer
            </button>
        </div>
    </div>
@endsection
