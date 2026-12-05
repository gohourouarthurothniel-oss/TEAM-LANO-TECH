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
                <button type="button" class="btn btn-primary w-full shrink-0 sm:w-auto" data-dialog-open="dialog-syndrome">
                    <x-icon name="plus" />
                    Ajouter un syndrome
                </button>
            </div>

            @if ($syndromes->isEmpty())
                <div class="empty-state">
                    <p class="font-semibold">Aucun syndrome.</p>
                    <p class="mt-1 text-sm text-muted">Ajoutez un premier syndrome surveillé.</p>
                </div>
            @else
                <div class="card divide-y divide-line p-0">
                    @foreach ($syndromes as $syndrome)
                        <div class="flex items-center gap-3 px-4 py-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-control bg-mint text-teal">
                                <x-icon name="thermometer" class="size-5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $syndrome->label }}</p>
                                <p class="truncate text-xs text-muted">{{ $syndrome->code }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <span @class(['text-xs font-semibold', 'text-success' => $syndrome->is_active, 'text-muted' => !$syndrome->is_active])>
                                    {{ $syndrome->is_active ? 'Actif' : 'Désactivé' }}
                                </span>
                                <x-toggle
                                    :active="$syndrome->is_active"
                                    :action="route('admin.syndromes.toggle', $syndrome)"
                                    :label="($syndrome->is_active ? 'Désactiver' : 'Activer') . ' le syndrome ' . $syndrome->label"
                                />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>

    <dialog id="dialog-syndrome" class="dialog" aria-labelledby="dialog-syndrome-title">
        <form method="POST" action="{{ route('admin.syndromes.store') }}">
            @csrf
            <div class="dialog-header">
                <h2 id="dialog-syndrome-title" class="section-title">Ajouter un syndrome</h2>
                <button type="button" class="icon-btn" data-dialog-close aria-label="Fermer">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>
            <div class="dialog-body">
                @if ($errors->any())
                    <div class="error-summary" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="field">
                    <label for="syndrome-label" class="field-label">Libellé</label>
                    <input id="syndrome-label" name="label" type="text" class="input" value="{{ old('label') }}" required maxlength="80">
                    <x-error name="label" />
                </div>
                <div class="field">
                    <label for="syndrome-code" class="field-label">Code</label>
                    <input id="syndrome-code" name="code" type="text" class="input" value="{{ old('code') }}" maxlength="30" placeholder="ex. fievre_toux">
                    <p class="helper">Laissez vide pour générer un code à partir du libellé.</p>
                    <x-error name="code" />
                </div>
            </div>
            <div class="dialog-footer">
                <button type="button" class="btn btn-outline" data-dialog-close>Annuler</button>
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </form>
    </dialog>

    @if ($errors->any())
        <div data-auto-open="dialog-syndrome" hidden></div>
    @endif
@endsection
