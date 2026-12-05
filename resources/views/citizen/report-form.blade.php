@extends('layouts.app')

@section('title', 'Signaler des symptômes')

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
    $defaultLocality = old('locality_id', request('locality', $localities->firstWhere('name', 'Yamoussoukro')?->id ?? $localities->first()?->id));
    $defaultSyndrome = old('syndrome_id', $syndromes->first()?->id);
    $dateToday = now()->toDateString();
    $dateYesterday = now()->subDay()->toDateString();
    $dateTwoDays = now()->subDays(2)->toDateString();
    $dateFiveDays = now()->subDays(5)->toDateString();
@endphp

@section('content')
    @include('partials.notice', ['width' => 'narrow'])
    @include('partials.page-audio-button')

    <header class="appbar">
        <div class="appbar-inner narrow">
            <a href="{{ route('citizen.home') }}" class="back-btn" aria-label="Retour à l’accueil">
                <x-icon name="arrow-left" class="size-5" />
            </a>
            <h1 class="appbar-title">Signaler des symptômes</h1>
        </div>
    </header>

    <main class="screen-scroll">
        <div class="screen-inner narrow space-y-4 pb-8">

            <div>
                <div class="flex items-center justify-between text-xs leading-4 text-muted">
                    <span>Étape 1 sur 2</span>
                    <span>Symptômes</span>
                </div>
                <div class="steps-track mt-2">
                    <span class="steps-fill" style="width: 50%"></span>
                </div>
            </div>

            <p class="flex items-center gap-2 text-xs leading-4 text-muted">
                <x-icon name="lock" class="size-4 text-teal" />
                <span>Aucun nom, aucun numéro de téléphone demandé.</span>
            </p>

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

            <form id="report-form" method="POST" action="{{ route('citizen.report.store') }}" class="space-y-5">
                @csrf

                <div class="field">
                    <label for="locality_id" class="field-label">Ma localité</label>
                    <div class="select-wrap">
                        <select
                            id="locality_id"
                            name="locality_id"
                            class="select"
                            required
                            @error('locality_id') aria-invalid="true" @enderror
                        >
                            @foreach ($localities as $locality)
                                <option value="{{ $locality->id }}" @selected((int) $defaultLocality === $locality->id)>
                                    {{ $locality->name }}{{ $locality->district ? ' · ' . $locality->district : '' }}
                                </option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                    <x-error name="locality_id" />
                </div>

                <fieldset class="field">
                    <legend class="field-label">Quels symptômes ?</legend>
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
                    <label for="onset_date" class="field-label">Début des symptômes</label>
                    <div class="select-wrap">
                        <select id="onset_date" name="onset_date" class="select" required @error('onset_date') aria-invalid="true" @enderror>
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
                            <span>Femme</span>
                        </label>
                        <label>
                            <input type="radio" name="sex" value="M" @checked(old('sex') === 'M')>
                            <span>Homme</span>
                        </label>
                    </div>
                    <x-error name="sex" />
                </fieldset>

                <div class="field">
                    <span class="field-label">Personnes du foyer avec les mêmes signes</span>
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
                                max="12"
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
            <button type="submit" form="report-form" class="btn btn-primary w-full sm:w-auto sm:min-w-[280px]">
                <span>Continuer</span>
                <x-icon name="arrow-right" />
            </button>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('static/js/audio-reader.js') }}" defer></script>
@endpush
