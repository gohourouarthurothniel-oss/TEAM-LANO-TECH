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
    $selectedSyndromes = (array) old('syndromes', old('syndrome_id') ? [old('syndrome_id')] : []);
    $selectedSyndromeIds = array_map('intval', $selectedSyndromes);
    $dateToday = now()->toDateString();
    $dateMin = now()->subDays(30)->toDateString();
@endphp

@section('content')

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

            <form id="report-form" method="POST" action="{{ route('citizen.report.store') }}" class="space-y-5" data-syndrome-form>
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
                    <legend class="field-label">Symptômes observés</legend>
                    <p class="helper mt-0">Vous pouvez sélectionner un ou plusieurs symptômes observés.</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        @foreach ($syndromes as $syndrome)
                            <label class="choice">
                                <input
                                    type="checkbox"
                                    name="syndromes[]"
                                    value="{{ $syndrome->id }}"
                                    data-code="{{ $syndrome->code }}"
                                    @checked(in_array((int) $syndrome->id, $selectedSyndromeIds, true))
                                >
                                <span class="choice-box">
                                    <span class="choice-check"><x-icon name="check" /></span>
                                    <x-icon :name="$syndromeIcons[$syndrome->code] ?? 'thermometer'" class="size-6" />
                                    <strong>{{ $syndrome->label }}</strong>
                                    <small>{{ $syndromeDescriptions[$syndrome->code] ?? 'Symptôme surveillé.' }}</small>
                                    <span class="choice-selected-badge">Sélectionné</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p data-syndrome-error class="error-text" role="alert" hidden>Sélectionnez au moins un symptôme observé.</p>
                    <x-error name="syndromes" />
                </fieldset>

                <div class="field">
                    <label for="onset_date" class="field-label">Date de début des symptômes</label>
                    <input
                        id="onset_date"
                        name="onset_date"
                        type="date"
                        class="input"
                        value="{{ old('onset_date', $dateToday) }}"
                        min="{{ $dateMin }}"
                        max="{{ $dateToday }}"
                        required
                        @error('onset_date') aria-invalid="true" @enderror
                    >
                    <p class="helper">Date exacte, dans les 30 derniers jours.</p>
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

