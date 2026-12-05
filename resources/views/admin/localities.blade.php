@extends('layouts.app')

@section('title', 'Référentiels')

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

    <dialog id="dialog-locality" class="dialog" aria-labelledby="dialog-locality-title">
        <form method="POST" action="{{ route('admin.localities.store') }}">
            @csrf
            <div class="dialog-header">
                <h2 id="dialog-locality-title" class="section-title">Ajouter une localité</h2>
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
                    <input id="locality-name" name="name" type="text" class="input" value="{{ old('name') }}" required maxlength="80">
                    <x-error name="name" />
                </div>
                <div class="field">
                    <label for="locality-district" class="field-label">District</label>
                    <input id="locality-district" name="district" type="text" class="input" value="{{ old('district') }}" maxlength="80">
                    <x-error name="district" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="field">
                        <label for="locality-latitude" class="field-label">Latitude</label>
                        <input id="locality-latitude" name="latitude" type="number" step="any" class="input" value="{{ old('latitude') }}" placeholder="5.3484">
                        <x-error name="latitude" />
                    </div>
                    <div class="field">
                        <label for="locality-longitude" class="field-label">Longitude</label>
                        <input id="locality-longitude" name="longitude" type="number" step="any" class="input" value="{{ old('longitude') }}" placeholder="-3.9866">
                        <x-error name="longitude" />
                    </div>
                </div>
            </div>
            <div class="dialog-footer">
                <button type="button" class="btn btn-outline" data-dialog-close>Annuler</button>
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </form>
    </dialog>

    @if ($errors->any())
        <div data-auto-open="dialog-locality" hidden></div>
    @endif
@endsection
