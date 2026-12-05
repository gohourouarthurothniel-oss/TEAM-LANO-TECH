@extends('layouts.guest')

@section('title', 'Espace professionnel')

@section('content')
    <div class="w-full max-w-[520px] overflow-hidden rounded-[28px] border border-line bg-white shadow-float lg:max-w-[1040px]">
        <div class="grid lg:min-h-[660px] lg:grid-cols-[.92fr_1.08fr]">
            <aside class="relative hidden overflow-hidden bg-teal p-9 text-white lg:flex lg:flex-col lg:justify-between lg:p-10">
                <div class="pointer-events-none absolute -right-24 -top-24 size-72 rounded-full border border-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -bottom-28 -left-20 size-72 rounded-full border border-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute right-8 top-1/3 size-3 rounded-full bg-orange" aria-hidden="true"></div>

                <div class="relative">
                    <a href="{{ route('citizen.home') }}" aria-label="Retour à l’espace citoyen">
                        <img
                            src="{{ asset('images/brand/logo-light.svg') }}"
                            alt="Sentinelle Santé"
                            class="h-10 w-auto"
                            width="950"
                            height="330"
                        >
                    </a>
                    <p class="mt-10 max-w-xs text-2xl font-semibold leading-8 tracking-tight">
                        La veille sanitaire, au plus près de chaque communauté.
                    </p>
                    <p class="mt-3 max-w-xs text-sm leading-6 text-white/70">
                        Signaler, détecter et protéger, ensemble, grâce à des données de terrain anonymisées.
                    </p>
                </div>

                <div class="relative mt-8 flex items-center justify-center">
                    <div class="absolute size-64 rounded-full bg-mint/10" aria-hidden="true"></div>
                    <div class="relative grid size-56 place-items-center rounded-full bg-mint/95 shadow-float ring-1 ring-white/30">
                        <img
                            src="{{ asset('images/brand/logo-mark.svg') }}"
                            alt=""
                            class="h-36 w-auto drop-shadow-sm"
                            width="380"
                            height="330"
                            aria-hidden="true"
                        >
                    </div>
                    <span class="absolute bottom-4 right-10 grid size-10 place-items-center rounded-full bg-orange text-teal-ink shadow-soft" aria-hidden="true">
                        <x-icon name="shield" class="size-5" />
                    </span>
                </div>

                <p class="relative flex items-center gap-2 text-xs text-white/60">
                    <x-icon name="lock" class="size-4" />
                    Connexion sécurisée · Données anonymisées
                </p>
            </aside>

            <div class="p-6 sm:p-9 lg:p-12">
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

                <div class="mt-8">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-mint px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-teal">
                        <x-icon name="lock" class="size-3" />
                        Espace sécurisé
                    </span>
                    <h1 class="mt-4 text-[28px] font-semibold leading-9 tracking-[-0.02em]">Espace professionnel</h1>
                    <p class="mt-2 text-sm leading-5 text-muted">
                        Accès réservé aux agents de santé, superviseurs et administrateurs.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="error-summary mt-5" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form id="loginForm" method="POST" action="{{ route('login.submit') }}" class="mt-7 space-y-4">
                    @csrf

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

                    <label class="flex min-h-11 cursor-pointer items-center gap-2 text-sm text-muted">
                        <input type="checkbox" name="remember" class="size-4 rounded border-line text-teal focus:ring-teal" @checked(old('remember'))>
                        Se souvenir de moi
                    </label>

                    <button type="submit" class="btn btn-primary btn-block">
                        Se connecter
                        <x-icon name="arrow-right" />
                    </button>
                </form>

                <div class="mt-6 rounded-2xl border border-line bg-mint-soft p-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold text-muted">Comptes de démonstration</p>
                        <span class="rounded-full bg-white px-2.5 py-1 text-[10px] font-semibold text-teal">Demo2026</span>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" class="chip" data-demo-email="superviseur@demo.local" data-demo-password="Demo2026">Superviseur</button>
                        <button type="button" class="chip" data-demo-email="asc@demo.local" data-demo-password="Demo2026">Agent de santé</button>
                        <button type="button" class="chip" data-demo-email="admin@demo.local" data-demo-password="Demo2026">Administrateur</button>
                    </div>
                </div>

                <p class="mt-5 text-center text-xs leading-5 text-muted">
                    Pas de compte professionnel ?
                    <a href="{{ route('citizen.home') }}" class="font-semibold text-teal hover:text-teal-dark">Retour à l’espace citoyen</a>
                </p>
            </div>
        </div>
    </div>
@endsection
