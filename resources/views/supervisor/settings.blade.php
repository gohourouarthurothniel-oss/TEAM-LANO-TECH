@extends('layouts.app')

@section('title', 'Paramètres')

@section('content')
    <header class="appbar">
        <div class="appbar-inner narrow">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Paramètres</h1>
                <p class="meta mt-0.5 hidden sm:block">Seuils de détection appliqués à toutes les localités.</p>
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
        <div class="screen-inner narrow space-y-4 pb-10">
            <p class="text-sm leading-5 text-muted">
                Ces valeurs servent au calcul des alertes pour toutes les localités.
            </p>

            @if ($errors->any())
                <div class="error-summary" role="alert">
                    <p class="font-semibold">Vérifiez les valeurs saisies.</p>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                id="settings-form"
                method="POST"
                action="{{ route('supervisor.settings.update') }}"
                data-preview-url="{{ route('supervisor.api.params.preview') }}"
                class="space-y-4"
            >
                @csrf
                @method('PUT')

                <div class="card divide-y divide-line p-0">
                    <div class="flex items-center justify-between gap-4 p-4">
                        <div class="min-w-0">
                            <label for="min_cases" class="block text-sm font-semibold leading-5">Minimum de cas récents</label>
                            <p class="helper mt-0.5">Nombre minimal de cas pour déclencher une alerte.</p>
                        </div>
                        <div class="stepper shrink-0">
                            <button type="button" data-step="-1" aria-label="Diminuer le minimum de cas">
                                <x-icon name="minus" class="size-4" />
                            </button>
                            <input id="min_cases" type="number" name="min_cases" value="{{ old('min_cases', $params['min_cases']) }}" min="1" max="500" step="1">
                            <button type="button" data-step="1" aria-label="Augmenter le minimum de cas">
                                <x-icon name="plus" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 p-4">
                        <div class="min-w-0">
                            <label for="multiplier" class="block text-sm font-semibold leading-5">Multiplicateur de la moyenne</label>
                            <p class="helper mt-0.5">Facteur appliqué à la moyenne de référence.</p>
                        </div>
                        <div class="stepper shrink-0">
                            <button type="button" data-step="-0.1" aria-label="Diminuer le multiplicateur">
                                <x-icon name="minus" class="size-4" />
                            </button>
                            <input id="multiplier" type="number" name="multiplier" value="{{ old('multiplier', $params['multiplier']) }}" min="0.5" max="20" step="0.1">
                            <button type="button" data-step="0.1" aria-label="Augmenter le multiplicateur">
                                <x-icon name="plus" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 p-4">
                        <div class="min-w-0">
                            <label for="window_days" class="block text-sm font-semibold leading-5">Fenêtre récente (jours)</label>
                            <p class="helper mt-0.5">Période d’observation des cas récents.</p>
                        </div>
                        <div class="stepper shrink-0">
                            <button type="button" data-step="-1" aria-label="Diminuer la fenêtre récente">
                                <x-icon name="minus" class="size-4" />
                            </button>
                            <input id="window_days" type="number" name="window_days" value="{{ old('window_days', $params['window_days']) }}" min="1" max="30" step="1">
                            <button type="button" data-step="1" aria-label="Augmenter la fenêtre récente">
                                <x-icon name="plus" class="size-4" />
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 p-4">
                        <div class="min-w-0">
                            <label for="ref_weeks" class="block text-sm font-semibold leading-5">Semaines de référence</label>
                            <p class="helper mt-0.5">Historique utilisé pour calculer la moyenne.</p>
                        </div>
                        <div class="stepper shrink-0">
                            <button type="button" data-step="-1" aria-label="Diminuer les semaines de référence">
                                <x-icon name="minus" class="size-4" />
                            </button>
                            <input id="ref_weeks" type="number" name="ref_weeks" value="{{ old('ref_weeks', $params['ref_weeks']) }}" min="1" max="12" step="1">
                            <button type="button" data-step="1" aria-label="Augmenter les semaines de référence">
                                <x-icon name="plus" class="size-4" />
                            </button>
                        </div>
                    </div>
                </div>

                <section id="settings-preview" class="card" aria-labelledby="preview-title" aria-live="polite">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="preview-title" class="section-title">Aperçu en direct</h2>
                        <span class="meta">Seuils</span>
                    </div>
                    <p id="preview-count" class="mt-2 text-sm font-semibold">Calcul de l’aperçu…</p>
                    <div id="preview-list" class="mt-2"></div>
                    <p id="preview-status" class="mt-2 text-xs text-muted" role="status"></p>
                </section>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                    <button type="button" class="text-btn" data-reset-params>Valeurs par défaut</button>
                    <button type="submit" class="btn btn-primary sm:min-w-[220px]">Enregistrer</button>
                </div>
            </form>
        </div>
    </main>
@endsection
