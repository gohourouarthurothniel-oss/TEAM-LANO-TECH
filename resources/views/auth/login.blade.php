@extends('layouts.guest')

@section('title', 'Espace professionnel')

@section('content')
    <div class="w-full max-w-[520px] overflow-hidden rounded-[28px] border border-line bg-white shadow-float lg:max-w-[1240px]">
        <div class="grid lg:min-h-[600px] lg:grid-cols-[1fr_1fr]">
            <aside class="relative hidden overflow-hidden bg-teal text-white lg:flex lg:flex-col lg:justify-between lg:p-9">
                <img
                    src="{{ asset('images/auth/pro-login.jpg') }}"
                    alt="Professionnelle de santé souriante dans un centre de santé"
                    class="absolute inset-0 h-full w-full object-cover object-[center_35%]"
                    width="365"
                    height="547"
                >
                <div class="absolute inset-0 bg-gradient-to-b from-[#063c3a]/85 via-[#0b4f4c]/55 to-[#063c3a]/95" aria-hidden="true"></div>

                <div class="relative flex items-start justify-between gap-3">
                    <a href="{{ route('citizen.home') }}" aria-label="Retour à l’espace citoyen">
                        <img
                            src="{{ asset('images/brand/logo-light.svg') }}"
                            alt="Sentinelle Santé"
                            class="h-10 w-auto"
                            width="950"
                            height="330"
                        >
                    </a>
                    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-orange text-teal-ink shadow-soft" aria-hidden="true">
                        <x-icon name="shield" class="size-4" />
                    </span>
                </div>

                <div class="relative mt-10">
                    <p class="max-w-sm text-2xl font-semibold leading-8 tracking-tight">
                        La veille sanitaire, au plus près de chaque communauté.
                    </p>
                    <p class="mt-3 max-w-sm text-sm leading-6 text-white/75">
                        Signaler, détecter et protéger, ensemble, grâce à des données de terrain anonymisées.
                    </p>
                    <p class="mt-8 flex items-center gap-2 text-xs text-white/65">
                        <x-icon name="lock" class="size-4" />
                        Connexion sécurisée en deux étapes · Données anonymisées
                    </p>
                </div>
            </aside>

            <div class="p-6 sm:p-8 lg:p-9">
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('citizen.home') }}" class="back-btn" aria-label="Retour à l’espace citoyen">
                        <x-icon name="arrow-left" class="size-5" />
                    </a>
                    <img
                        src="{{ asset('images/brand/logo-dark.svg') }}"
                        alt="Sentinelle Santé"
                        class="h-9 w-auto lg:hidden"
                        width="950"
                        height="330"
                    >
                    <a href="{{ route('citizen.home') }}" class="hidden text-xs font-semibold text-muted transition-colors hover:text-teal lg:inline-flex">
                        Retour au site
                    </a>
                </div>

                <div class="mt-6">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-mint px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-teal">
                        <x-icon name="lock" class="size-3" />
                        Espace sécurisé
                    </span>
                    <h1 class="mt-3 text-[26px] font-semibold leading-8 tracking-[-0.02em]">Espace professionnel</h1>
                    <p class="mt-1.5 text-sm leading-5 text-muted">
                        Accès réservé aux agents de santé, superviseurs et administrateurs.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="error-summary mt-4" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form id="loginForm" method="POST" action="{{ route('login.submit') }}" class="mt-5 space-y-3">
                    @csrf

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="field">
                            <label for="loginEmail" class="field-label">Adresse e-mail</label>
                            <input
                                id="loginEmail"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                class="input @error('email') border-danger-line @enderror"
                                placeholder="prenom.nom@sentinelle.ci"
                                autocomplete="username"
                                inputmode="email"
                                required
                                @error('email') aria-invalid="true" @enderror
                            >
                            <x-error name="email" />
                        </div>

                        <div class="field">
                            <label for="loginPassword" class="field-label">Mot de passe</label>
                            <div class="relative">
                                <input
                                    id="loginPassword"
                                    name="password"
                                    type="password"
                                    class="input pr-12"
                                    placeholder="Votre mot de passe"
                                    autocomplete="current-password"
                                    required
                                >
                                <button
                                    type="button"
                                    class="absolute right-1 top-1/2 grid size-10 -translate-y-1/2 place-items-center rounded-control text-muted hover:bg-mint-soft hover:text-teal"
                                    data-toggle-password="loginPassword"
                                    aria-label="Afficher le mot de passe"
                                >
                                    <x-icon name="eye" class="size-5" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <label class="flex min-h-9 cursor-pointer items-center gap-2 text-sm text-muted">
                        <input type="checkbox" name="remember" class="size-4 rounded border-line text-teal focus:ring-teal" @checked(old('remember'))>
                        Se souvenir de moi
                    </label>

                    <button type="submit" class="btn btn-primary btn-block">
                        Se connecter
                        <x-icon name="arrow-right" />
                    </button>

                    <p class="text-center text-[10px] leading-4 text-muted">
                        Un code de vérification à 6 chiffres sera envoyé à votre adresse e-mail.
                    </p>
                </form>

                <div class="mt-4 rounded-2xl border border-line bg-mint-soft p-3.5">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold text-muted">Comptes professionnels de démonstration</p>
                        <span class="rounded-full bg-white px-2.5 py-1 text-[10px] font-semibold text-teal">Remise 2.7</span>
                    </div>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        <button type="button" class="chip" data-demo-email="superviseur@sentinelle-sante.ci" data-demo-password="Superviseur@2026">Superviseur</button>
                        <button type="button" class="chip" data-demo-email="asc.yamoussoukro@sentinelle-sante.ci" data-demo-password="Asc@2026">Agent de santé</button>
                        <button type="button" class="chip" data-demo-email="admin@sentinelle-sante.ci" data-demo-password="Admin@2026">Administrateur</button>
                    </div>
                    <p class="mt-2 text-[10px] leading-4 text-muted">
                        Tableau complet des identifiants dans le README.
                    </p>
                </div>

                <p class="mt-4 text-center text-xs leading-5 text-muted">
                    Pas de compte professionnel ?
                    <a href="{{ route('citizen.home') }}" class="font-semibold text-teal hover:text-teal-dark">Retour à l’espace citoyen</a>
                </p>
            </div>
        </div>
    </div>
@endsection
