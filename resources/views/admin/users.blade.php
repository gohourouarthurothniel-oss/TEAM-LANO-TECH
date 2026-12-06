@extends('layouts.app')

@section('title', 'Comptes')

@php
    $roleLabels = ['asc' => 'Agent de santé', 'superviseur' => 'Superviseur', 'admin' => 'Administrateur'];
@endphp

@section('content')
    <header class="appbar">
        <div class="appbar-inner list">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Comptes</h1>
                <p class="meta mt-0.5 hidden sm:block">Gestion des accès professionnels.</p>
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
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="relative min-w-0 flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-muted" />
                    <label for="account-search" class="sr-only">Rechercher un compte</label>
                    <input id="account-search" type="search" class="input pl-12" placeholder="Rechercher un compte">
                </div>
                <button type="button" class="btn btn-primary shrink-0" data-dialog-open="dialog-account">
                    <x-icon name="plus" />
                    Ajouter
                </button>
            </div>

            <div class="flex items-center justify-between gap-3">
                <p class="meta" data-account-count>{{ $users->count() }} compte{{ $users->count() > 1 ? 's' : '' }}</p>
                <p class="caption">Un compte désactivé ne peut plus se connecter.</p>
            </div>

            @if ($users->isEmpty())
                <div class="empty-state">
                    <p class="font-semibold">Aucun compte.</p>
                    <p class="mt-1 text-sm text-muted">Ajoutez un premier compte professionnel.</p>
                </div>
            @else
                <div class="card divide-y divide-line p-0">
                    @foreach ($users as $user)
                        <div
                            class="flex items-center gap-3 px-4 py-3"
                            data-account-row
                            data-search="{{ mb_strtolower($user->name . ' ' . $user->email . ' ' . $user->role . ' ' . ($user->locality?->name ?? '')) }}"
                        >
                            <x-avatar :user="$user" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ \Illuminate\Support\Str::before($user->name, ' (') }}</p>
                                <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="pill pill-teal">{{ $roleLabels[$user->role] ?? $user->role }}</span>
                                    @if ($user->locality)
                                        <span class="pill pill-muted">{{ $user->locality->name }}</span>
                                    @endif
                                    <span @class(['pill', 'pill-success' => (bool) $user->email_verified_at, 'pill-amber' => !$user->email_verified_at])>
                                        {{ $user->email_verified_at ? 'E-mail vérifié' : 'Vérification en attente' }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <span @class(['text-xs font-semibold', 'text-success' => $user->is_active, 'text-muted' => !$user->is_active])>
                                    {{ $user->is_active ? 'Actif' : 'Désactivé' }}
                                </span>
                                <x-toggle
                                    :active="$user->is_active"
                                    :action="route('admin.users.toggle', $user)"
                                    :label="($user->is_active ? 'Désactiver' : 'Activer') . ' le compte de ' . \Illuminate\Support\Str::before($user->name, ' (')"
                                />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </main>

    <dialog id="dialog-account" class="dialog" aria-labelledby="dialog-account-title">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="dialog-header">
                <h2 id="dialog-account-title" class="section-title">Ajouter un compte</h2>
                <button type="button" class="icon-btn" data-dialog-close aria-label="Fermer">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>
            <div class="dialog-body">
                @if ($errors->any())
                    <div class="error-summary" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="field">
                    <label for="account-name" class="field-label">Nom complet</label>
                    <input id="account-name" name="name" type="text" class="input" value="{{ old('name') }}" required maxlength="100">
                    <x-error name="name" />
                </div>
                <div class="field">
                    <label for="account-email" class="field-label">Adresse e-mail</label>
                    <input id="account-email" name="email" type="email" class="input" value="{{ old('email') }}" required maxlength="120">
                    <x-error name="email" />
                </div>
                <div class="field">
                    <label for="account-password" class="field-label">Mot de passe initial</label>
                    <input id="account-password" name="password" type="password" class="input" required minlength="6" autocomplete="new-password">
                    <p class="helper">6 caractères minimum. Un code de vérification à 6 chiffres est envoyé à cette adresse dès la création du compte.</p>
                    <x-error name="password" />
                </div>
                <div class="field">
                    <label for="account-role" class="field-label">Rôle</label>
                    <div class="select-wrap">
                        <select id="account-role" name="role" class="select" required>
                            <option value="asc" @selected(old('role', 'asc') === 'asc')>Agent de santé</option>
                            <option value="superviseur" @selected(old('role') === 'superviseur')>Superviseur</option>
                            <option value="admin" @selected(old('role') === 'admin')>Administrateur</option>
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                    <x-error name="role" />
                </div>
                <div id="account-locality-field" class="field">
                    <label for="account-locality" class="field-label">Localité assignée</label>
                    <div class="select-wrap">
                        <select id="account-locality" name="locality_id" class="select">
                            <option value="">Aucune</option>
                            @foreach ($localities as $locality)
                                <option value="{{ $locality->id }}" @selected((int) old('locality_id') === $locality->id)>{{ $locality->name }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="size-5" />
                    </div>
                    <x-error name="locality_id" />
                </div>
            </div>
            <div class="dialog-footer">
                <button type="button" class="btn btn-outline" data-dialog-close>Annuler</button>
                <button type="submit" class="btn btn-primary">Créer le compte</button>
            </div>
        </form>
    </dialog>

    @if ($errors->any())
        <div data-auto-open="dialog-account" hidden></div>
    @endif
@endsection
