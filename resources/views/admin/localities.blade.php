@extends('layouts.app')

@section('title', 'Référentiels')

@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@endpush

@php
    $editingLocality = old('locality_id')
        ? $localities->firstWhere('id', (int) old('locality_id'))
        : null;
    $localityFormAction = $editingLocality
        ? route('admin.localities.update', $editingLocality)
        : route('admin.localities.store');
    $localityDialogTitle = $editingLocality ? 'Modifier une localité' : 'Ajouter une localité';
    $localitySubmitLabel = $editingLocality ? 'Enregistrer' : 'Ajouter';
    $oldLatitude = old('latitude', $editingLocality?->latitude);
    $oldLongitude = old('longitude', $editingLocality?->longitude);
    $hasPosition = $oldLatitude !== null && $oldLatitude !== '' && $oldLongitude !== null && $oldLongitude !== '';
    $catalogByDistrict = $catalog->groupBy('district')->sortKeys();
@endphp

@section('content')
    <header class="appbar">
        <div class="appbar-inner list">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Référentiels</h1>
                <p class="meta mt-0.5 hidden sm:block">Localités et syndromes surveillés.</p>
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
        <div class="screen-inner list space-y-4 pb-10">
            @include('partials.referentials-tabs')

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="caption">Désactivez plutôt que supprimer pour conserver l’historique.</p>
                <button type="button" class="btn btn-primary w-full shrink-0 sm:w-auto" data-dialog-open="dialog-locality">
                    <x-icon name="plus" />
                    Ajouter une localité
                </button>
            </div>

            @if ($localities->isEmpty())
                <div class="empty-state">
                    <p class="font-semibold">Aucune localité.</p>
                    <p class="mt-1 text-sm text-muted">Ajoutez une première zone de surveillance.</p>
                </div>
            @else
                <div class="card divide-y divide-line p-0">
                    @foreach ($localities as $locality)
                        <div class="flex items-center gap-3 px-4 py-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-control bg-mint text-teal">
                                <x-icon name="pin" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $locality->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $locality->district ?: 'District non renseigné' }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    class="icon-btn"
                                    data-locality-edit
                                    data-id="{{ $locality->id }}"
                                    data-name="{{ $locality->name }}"
                                    data-district="{{ $locality->district }}"
                                    data-latitude="{{ $locality->latitude }}"
                                    data-longitude="{{ $locality->longitude }}"
                                    data-action="{{ route('admin.localities.update', $locality) }}"
                                    aria-label="Modifier la localité {{ $locality->name }}"
                                >
                                    <x-icon name="settings" class="size-4" />
                                </button>
                                <span @class(['text-xs font-semibold', 'text-success' => $locality->is_active, 'text-muted' => !$locality->is_active])>
                                    {{ $locality->is_active ? 'Active' : 'Désactivée' }}
                                </span>
                                <x-toggle
                                    :active="$locality->is_active"
                                    :action="route('admin.localities.toggle', $locality)"
                                    :label="($locality->is_active ? 'Désactiver' : 'Activer') . ' la localité ' . $locality->name"
                                />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>

    <dialog id="dialog-locality" class="dialog max-h-[calc(100vh-2rem)] overflow-y-auto" aria-labelledby="dialog-locality-title">
        <form
            method="POST"
            action="{{ $localityFormAction }}"
            data-store-url="{{ route('admin.localities.store') }}"
            data-update-url-template="{{ route('admin.localities.update', ['locality' => '__ID__']) }}"
        >
            @csrf
            <input type="hidden" name="_method" id="locality-method" value="{{ $editingLocality ? 'PUT' : '' }}">
            <input type="hidden" name="locality_id" id="locality-id" value="{{ old('locality_id') }}">

            <div class="dialog-header">
                <h2 id="dialog-locality-title" class="section-title">{{ $localityDialogTitle }}</h2>
                <button type="button" class="icon-btn" data-dialog-close aria-label="Fermer">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>
            <div class="dialog-body">
                @if ($errors->any())
                    <div class="error-summary" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="field">
                    <label for="locality-name" class="field-label">Nom</label>
                    <div class="select-wrap">
                        <select
                            id="locality-name"
                            name="name"
                            class="select"
                            required
                            data-custom-select="true"
                        >
                            <option value="">Sélectionner une localité…</option>
                            @foreach ($catalogByDistrict as $district => $entries)
                                <optgroup label="{{ $district }}">
                                    @foreach ($entries as $entry)
                                        @php
                                            $alreadyAdded = in_array($entry['name'], $existingNames, true)
                                                && (!$editingLocality || $editingLocality->name !== $entry['name']);
                                        @endphp
                                        <option
                                            value="{{ $entry['name'] }}"
                                            data-district="{{ $entry['district'] }}"
                                            data-lat="{{ $entry['latitude'] }}"
                                            data-lng="{{ $entry['longitude'] }}"
                                            data-existing="{{ $alreadyAdded ? '1' : '0' }}"
                                            @selected(old('name', $editingLocality?->name) === $entry['name'])
                                            @disabled($alreadyAdded)
                                        >
                                            {{ $entry['name'] }}{{ $alreadyAdded ? ' (Déjà ajoutée)' : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                    <p class="helper">Choisissez une localité du référentiel national. Les localités déjà ajoutées sont désactivées.</p>
                    <x-error name="name" />
                </div>

                <div class="field">
                    <label for="locality-district" class="field-label">District</label>
                    <input
                        id="locality-district"
                        name="district"
                        type="text"
                        class="input cursor-not-allowed bg-slate-50 text-slate-700"
                        value="{{ old('district', $editingLocality?->district) }}"
                        readonly
                        aria-readonly="true"
                    >
                    <p class="helper">Rempli automatiquement à partir du référentiel.</p>
                    <x-error name="district" />
                </div>

                <div class="field">
                    <span class="field-label">Aperçu de la position</span>
                    <div
                        id="locality-map"
                        class="locality-map"
                        data-geojson-url="{{ asset('static/data/civ_districts.geojson') }}"
                        role="img"
                        aria-label="Aperçu automatique de la position de la localité sur la carte de Côte d'Ivoire"
                    ></div>
                    <input type="hidden" name="latitude" id="locality-lat" value="{{ $oldLatitude }}">
                    <input type="hidden" name="longitude" id="locality-lng" value="{{ $oldLongitude }}">
                    <x-error name="latitude" />
                    <x-error name="longitude" />

                    <div id="locality-position-status" class="mt-2 rounded-control border border-success-line bg-success-tint px-3 py-2 text-xs text-success {{ $hasPosition ? '' : 'hidden' }}">
                        <span class="flex items-center gap-1.5 font-semibold">
                            <x-icon name="check-circle" class="size-4" />
                            <span data-position-message>
                                @if ($hasPosition)
                                    Position générée automatiquement : {{ old('name', $editingLocality?->name) }} ({{ old('district', $editingLocality?->district) }})
                                @endif
                            </span>
                        </span>
                    </div>
                </div>
            </div>
            <div class="dialog-footer">
                <button type="button" class="btn btn-outline" data-dialog-close>Annuler</button>
                <button type="submit" class="btn btn-primary">{{ $localitySubmitLabel }}</button>
            </div>
        </form>
    </dialog>

    @if ($errors->any())
        <div data-auto-open="dialog-locality" hidden></div>
    @endif
@endsection
