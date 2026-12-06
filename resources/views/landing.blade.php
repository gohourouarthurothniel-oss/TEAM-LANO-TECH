@extends('layouts.landing')

@section('title', 'Sentinelle Santé — Détecter tôt, protéger chaque communauté')

@push('head')
    <style>
        .landing-body {
            background: #ffffff;
        }

        .landing-hero {
            background: #0f5f5c;
        }

        .landing-hero-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 42%;
            opacity: .92;
            filter: saturate(.82) contrast(1.04);
            pointer-events: none;
        }

        .landing-hero-overlay {
            position: absolute;
            inset: 0;
            background:
                linear-gradient(180deg, rgba(11, 74, 71, .84) 0%, rgba(15, 95, 92, .58) 48%, rgba(11, 74, 71, .9) 100%),
                radial-gradient(circle at 50% 35%, transparent 0%, rgba(11, 74, 71, .24) 75%);
        }

        .landing-arc-wrap {
            position: relative;
            overflow: hidden;
        }

        .landing-arc {
            display: flex;
            align-items: flex-end;
            justify-content: flex-start;
            gap: .65rem;
            padding: 2.25rem 1.25rem .75rem;
            overflow-x: auto;
            overflow-y: visible;
            overscroll-behavior-x: contain;
            scroll-snap-type: x proximity;
            scrollbar-width: none;
            perspective: 1200px;
        }

        .landing-arc::-webkit-scrollbar {
            display: none;
        }

        .landing-arc-card {
            width: clamp(9.25rem, 11vw, 10.5rem);
            aspect-ratio: 1;
            flex: 0 0 auto;
            overflow: hidden;
            border-radius: 1rem;
            transform: rotateY(var(--ry, 0deg)) translateY(var(--ty, 0px)) rotateZ(var(--rz, 0deg));
            transform-origin: center bottom;
            transform-style: preserve-3d;
            scroll-snap-align: center;
            transition: transform 300ms ease, box-shadow 300ms ease;
            box-shadow: 0 22px 35px -20px rgba(2, 32, 60, .65);
        }

        .landing-arc-card:nth-child(1) {
            --ry: 20deg;
            --ty: 19px;
            --rz: -2deg;
        }

        .landing-arc-card:nth-child(2) {
            --ry: 13deg;
            --ty: 10px;
            --rz: -1deg;
        }

        .landing-arc-card:nth-child(3) {
            --ry: 6deg;
            --ty: 3px;
        }

        .landing-arc-card:nth-child(4) {
            --ry: 0deg;
            --ty: 0px;
        }

        .landing-arc-card:nth-child(5) {
            --ry: -6deg;
            --ty: 3px;
        }

        .landing-arc-card:nth-child(6) {
            --ry: -13deg;
            --ty: 10px;
            --rz: 1deg;
        }

        .landing-arc-card:nth-child(7) {
            --ry: -20deg;
            --ty: 19px;
            --rz: 2deg;
        }

        .landing-arc-card:hover {
            position: relative;
            z-index: 3;
            transform: translateY(-8px) rotateY(0deg) scale(1.025);
            box-shadow: 0 30px 45px -22px rgba(2, 32, 60, .7);
        }

        .landing-inline-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.25rem;
            height: 2.25rem;
            margin-inline: .2rem;
            border-radius: 9999px;
            vertical-align: middle;
        }

        .landing-dot {
            width: 5px;
            height: 5px;
            border-radius: 9999px;
            background: #f77f00;
        }

        .landing-menu > summary::-webkit-details-marker {
            display: none;
        }

        .landing-menu[open] > summary {
            background: rgba(15, 23, 42, .2);
        }

        .landing-menu-panel {
            animation: landing-menu-in 150ms ease-out both;
        }

        @keyframes landing-menu-in {
            from {
                opacity: 0;
                transform: translateY(-4px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (min-width: 1180px) {
            .landing-arc {
                justify-content: center;
            }
        }

        @media (max-width: 767px) {
            .landing-arc {
                justify-content: flex-start;
                gap: .75rem;
                padding: 1.5rem 1rem 1rem;
                scroll-snap-type: x mandatory;
                scroll-padding-inline: 1rem;
            }

            .landing-arc-card,
            .landing-arc-card:nth-child(n) {
                /* Deux cartes lisibles par écran, avec un aperçu de la suivante :
                   environ 12 px de la 3e carte restent visibles pour indiquer
                   qu'il faut faire glisser. */
                width: calc((100% - 1.5rem) / 2);
                transform: none;
                scroll-snap-align: start;
            }

            .landing-arc-card:hover {
                transform: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .landing-arc-card,
            .landing-menu-panel {
                transition: none;
                animation: none;
            }
        }
    </style>
@endpush

@section('content')
    <div class="landing-page overflow-x-hidden">
        <section id="accueil" class="landing-hero relative m-3 overflow-hidden rounded-[28px] text-white md:m-5">
            <img
                src="{{ asset('images/landing/hero-medical-camp.jpg') }}"
                alt="Camp médical communautaire avec soignants et habitants"
                class="landing-hero-image"
                width="640"
                height="640"
                fetchpriority="high"
            >
            <div class="landing-hero-overlay" aria-hidden="true"></div>

            <div class="relative z-10 mx-auto flex min-h-[720px] w-full max-w-[1500px] flex-col md:min-h-[840px]">
                <header class="relative z-20 px-4 pt-5 sm:px-5 md:px-8 md:pt-7">
                    <div class="flex items-center justify-between gap-3">
                        <a href="{{ route('landing') }}" class="flex min-h-[48px] items-center" aria-label="Sentinelle Santé, accueil">
                            <img
                                src="{{ asset('images/brand/logo-light.svg') }}"
                                alt="Sentinelle Santé"
                                class="h-10 w-auto md:h-11"
                                width="950"
                                height="330"
                            >
                        </a>

                        <nav class="hidden items-center gap-7 lg:flex" aria-label="Navigation principale">
                            <a href="#accueil" class="text-xs font-medium uppercase tracking-wider text-white/90 transition-colors hover:text-white">Accueil</a>
                            <a href="#fonctionnement" class="text-xs font-medium uppercase tracking-wider text-white/90 transition-colors hover:text-white">Fonctionnement</a>
                            <a href="#alertes" class="text-xs font-medium uppercase tracking-wider text-white/90 transition-colors hover:text-white">Alertes locales</a>
                        </nav>

                        <div class="flex items-center gap-2">

                            <details class="landing-menu relative lg:hidden">
                                <summary class="grid size-12 cursor-pointer list-none place-items-center rounded-full border border-white/20 bg-teal-ink/30 text-white backdrop-blur-sm" aria-label="Ouvrir le menu">
                                    <x-icon name="menu" class="size-5" />
                                </summary>
                                <div class="landing-menu-panel absolute right-0 z-30 mt-2 w-48 rounded-2xl border border-line bg-white p-2 text-teal-ink shadow-2xl">
                                    <a href="#accueil" class="flex min-h-[48px] items-center rounded-xl px-3 text-sm font-semibold hover:bg-mint-soft">Accueil</a>
                                    <a href="#fonctionnement" class="flex min-h-[48px] items-center rounded-xl px-3 text-sm font-semibold hover:bg-mint-soft">Fonctionnement</a>
                                    <a href="#alertes" class="flex min-h-[48px] items-center rounded-xl px-3 text-sm font-semibold hover:bg-mint-soft">Alertes locales</a>
                                </div>
                            </details>

                            <a
                                href="{{ route('citizen.report.create') }}"
                                aria-label="Signaler un cas"
                                class="inline-flex min-h-[48px] items-center gap-2 rounded-full bg-orange px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-teal-ink shadow-lg shadow-teal-ink/20 transition-all hover:-translate-y-0.5 hover:bg-[#e97300] sm:px-4 sm:text-xs"
                            >
                                <span class="hidden sm:inline">Signaler un cas</span>
                                <span class="sm:hidden">Signaler</span>
                                <span class="grid size-7 place-items-center rounded-full bg-teal-ink text-orange">
                                    <x-icon name="arrow-right" class="size-3.5" />
                                </span>
                            </a>
                        </div>
                    </div>
                </header>

                <div class="mx-auto flex max-w-4xl flex-col items-center px-5 pb-6 pt-8 text-center md:pt-16">

                    <h1 class="text-[2rem] font-semibold leading-[1.15] tracking-tight text-white sm:text-4xl md:text-6xl">
                        <span>Détecter tôt les épidémies,</span><br class="hidden sm:block">
                        <span>protéger chaque communauté</span>
                    </h1>
                    <p class="mt-5 max-w-xl text-sm leading-6 text-white/90 md:text-base">
                        Signalez des symptômes en moins d'une minute, sans compte et de façon 100 % anonyme.
                        Recevez immédiatement une orientation et les alertes validées de votre localité.
                    </p>

                    <div class="mt-7 flex w-full flex-col justify-center gap-3 sm:w-auto sm:flex-row">
                        <a
                            href="#alertes"
                            class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full border border-white/25 bg-teal-ink/25 px-5 py-3 text-xs font-bold uppercase tracking-wider text-white backdrop-blur-sm transition-colors hover:bg-teal-ink/40"
                        >
                            <x-icon name="bell" class="size-4" />
                            <span>Consulter les alertes</span>
                        </a>
                        <a
                            href="{{ route('citizen.report.create') }}"
                            class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-orange px-5 py-3 text-xs font-bold uppercase tracking-wider text-teal-ink shadow-lg shadow-teal-ink/20 transition-all hover:-translate-y-0.5 hover:bg-[#e97300]"
                        >
                            <span>Signaler un cas</span>
                            <span class="grid size-6 place-items-center rounded-full bg-teal-ink text-orange">
                                <x-icon name="arrow-right" class="size-3" />
                            </span>
                        </a>
                    </div>
                </div>

                <div class="relative z-10 mt-auto">
                    <div class="landing-arc-wrap">
                        <div class="landing-arc" role="list" aria-label="Aperçu de l'écosystème Sentinelle Santé">
                            <article class="landing-arc-card bg-white p-3.5 text-teal-ink" role="listitem">
                                <div class="flex items-center justify-between">
                                    <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400">Syndromes</span>
                                    <span class="grid size-6 place-items-center rounded-full bg-mint text-teal">
                                        <x-icon name="chart" class="size-3" />
                                    </span>
                                </div>
                                <p class="mt-1.5 text-base font-semibold leading-5">{{ $syndromeCount }} <span>syndromes suivis</span></p>
                                <div class="mt-1.5 grid grid-cols-2 gap-1 text-[8px] font-semibold text-muted">
                                    <span class="flex items-center gap-1 rounded-md bg-mint-soft px-1 py-0.5">
                                        <x-icon name="thermometer" class="size-2.5 text-orange" />
                                        <span>Fièvre</span>
                                    </span>
                                    <span class="flex items-center gap-1 rounded-md bg-mint-soft px-1 py-0.5">
                                        <x-icon name="lungs" class="size-2.5 text-teal" />
                                        <span>Toux</span>
                                    </span>
                                    <span class="flex items-center gap-1 rounded-md bg-mint-soft px-1 py-0.5">
                                        <x-icon name="droplet" class="size-2.5 text-teal" />
                                        <span>Diarrhée</span>
                                    </span>
                                    <span class="flex items-center gap-1 rounded-md bg-mint-soft px-1 py-0.5">
                                        <x-icon name="skin" class="size-2.5 text-orange" />
                                        <span>Éruption</span>
                                    </span>
                                </div>
                            </article>

                            <article class="landing-arc-card relative bg-teal-ink" role="listitem">
                                <img
                                    src="{{ asset('images/landing/agent-terrain.jpg') }}"
                                    alt="Agent de santé communautaire présentant l'application à une habitante"
                                    class="absolute inset-0 h-full w-full object-cover"
                                    width="900"
                                    height="502"
                                    loading="eager"
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/10 to-transparent"></div>
                                <div class="relative flex h-full flex-col justify-end p-3.5">
                                    <span class="mb-2 inline-flex w-fit rounded-full bg-white/15 px-2 py-1 text-[9px] font-bold uppercase tracking-widest text-white backdrop-blur-sm">Terrain</span>
                                    <p class="text-xs font-semibold leading-4 text-white">Agent de santé avec smartphone</p>
                                </div>
                            </article>

                            <article class="landing-arc-card bg-white p-3.5 text-teal-ink" role="listitem">
                                <div class="flex items-center justify-between">
                                    <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400">Analyse</span>
                                    <span class="rounded-full bg-mint-soft px-2 py-0.5 text-[9px] font-semibold text-muted">30 j</span>
                                </div>
                                <p class="mt-1.5 text-[9px] font-semibold text-muted">Tendance des cas</p>
                                <svg viewBox="0 0 120 58" class="mt-1 h-14 w-full" role="img" aria-label="Courbe de tendance sur 30 jours avec ligne de seuil">
                                    <line x1="4" y1="44" x2="116" y2="44" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="3 3" />
                                    <line x1="4" y1="30" x2="116" y2="30" stroke="#fca5a5" stroke-width="1" stroke-dasharray="3 3" />
                                    <path d="M4 46 C16 47 20 40 28 41 S42 44 52 36 S68 38 78 26 S96 32 108 17 L116 15" fill="none" stroke="#0f5f5c" stroke-width="3" stroke-linecap="round" />
                                    <circle cx="116" cy="15" r="3" fill="#0f5f5c" stroke="#fff" stroke-width="1.5" />
                                </svg>
                                <div class="mt-0.5 flex items-center justify-between text-[9px] font-semibold text-slate-400">
                                    <span>Seuil hebdo</span>
                                    <span class="text-red-500">5 <span>cas</span></span>
                                </div>
                            </article>

                            <article class="landing-arc-card flex flex-col justify-between bg-teal-ink p-3.5 text-white" role="listitem">
                                <div class="flex items-center gap-2">
                                    <span class="grid size-7 place-items-center rounded-full bg-orange text-teal-ink">
                                        <x-icon name="shield" class="size-3.5" />
                                    </span>
                                    <span class="text-[9px] font-bold uppercase tracking-widest text-white/55">Sentinelle</span>
                                </div>
                                <div>
                                    <p class="text-base font-semibold leading-5">Veille sanitaire communautaire</p>
                                    <p class="mt-1 text-[10px] leading-4 text-white/65">Détection précoce par localité</p>
                                </div>
                                <div class="flex items-center gap-1.5 text-[9px] font-semibold text-orange">
                                    <span class="size-1.5 rounded-full bg-orange"></span>
                                    <span>7 jours de données</span>
                                </div>
                            </article>

                            <article class="landing-arc-card flex flex-col justify-between bg-teal p-3.5 text-white" role="listitem">
                                <div class="flex items-center justify-between">
                                    <span class="grid size-8 place-items-center rounded-full bg-white/15">
                                        <x-icon name="shield" class="size-4" />
                                    </span>
                                    <span class="rounded-full bg-white/15 px-2 py-0.5 text-[8px] font-bold uppercase tracking-widest">Anonymat</span>
                                </div>
                                <div>
                                    <p class="text-base font-semibold leading-5">100 % Anonyme</p>
                                    <p class="mt-1 text-[10px] leading-4 text-white/80">Zéro donnée personnelle</p>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-white/20">
                                    <div class="h-full w-full rounded-full bg-orange"></div>
                                </div>
                            </article>

                            <article class="landing-arc-card flex flex-col justify-between bg-white p-4 text-teal-ink" role="listitem">
                                <div>
                                    <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400">Temps moyen</span>
                                    <p class="mt-2 text-3xl font-bold tracking-tight">&lt; 1 min</p>
                                    <p class="mt-1 text-[11px] leading-4 text-muted">Temps moyen de signalement</p>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-mint-soft">
                                    <div class="h-full w-[78%] rounded-full bg-orange"></div>
                                </div>
                            </article>

                            <article class="landing-arc-card flex flex-col justify-between bg-white p-3.5 text-teal-ink" role="listitem">
                                <div>
                                    <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2 py-1 text-[8px] font-bold uppercase tracking-widest text-red-700">
                                        <span class="size-1.5 rounded-full bg-red-500"></span>
                                        <span>Alerte validée</span>
                                    </span>
                                    <p class="mt-2 text-base font-semibold leading-5">Prévention ciblée</p>
                                    <p class="mt-1 text-[10px] leading-4 text-muted">Messages publiés pour la localité concernée.</p>
                                </div>
                                <div class="flex gap-1">
                                    <span class="h-1.5 flex-1 rounded-full bg-red-500"></span>
                                    <span class="h-1.5 flex-1 rounded-full bg-amber-400"></span>
                                    <span class="h-1.5 flex-1 rounded-full bg-teal"></span>
                                </div>
                            </article>
                        </div>
                    </div>

                    <div class="flex flex-col items-center gap-2 px-5 pb-6 pt-4 text-center">
                        <p class="text-xs text-white/90">Conforme aux règles de confidentialité et de prudence médicale</p>
                        <div class="flex items-center gap-1.5" aria-hidden="true">
                            <span class="landing-dot"></span>
                            <span class="landing-dot"></span>
                            <span class="landing-dot"></span>
                            <span class="landing-dot"></span>
                            <span class="landing-dot"></span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-b border-line bg-white" aria-label="Partenaires et institutions">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-around gap-x-8 gap-y-4 px-5 py-6 text-center text-xs font-semibold uppercase tracking-wider text-slate-400 sm:text-sm">
                <span>Prévention Sanitaire</span>
                <span>Diagnostic</span>
                <span>Veille communautaire</span>
                <span>District sanitaire</span>
                <span>Santé publique CI</span>
            </div>
        </section>

        <main>
            <section id="fonctionnement" class="scroll-mt-6 bg-white">
                <div class="mx-auto max-w-3xl px-4 py-14 text-center md:py-16">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-widest text-muted">• Surveillance épidémiologique</p>
                    <h2 class="text-2xl font-medium leading-snug tracking-tight text-teal-ink md:text-4xl">
                        <span>Une plateforme citoyenne dédiée à une détection</span>
                        <span class="landing-inline-pill bg-teal text-white" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-4">
                                <circle cx="12" cy="12" r="7" />
                                <circle cx="12" cy="12" r="2" />
                                <path d="M12 2v3M12 19v3M2 12h3M19 12h3" />
                            </svg>
                        </span>
                        <span class="font-semibold text-teal-ink">plus rapide</span>
                        <span>et</span>
                        <span class="landing-inline-pill bg-orange text-teal-ink" aria-hidden="true">
                            <x-icon name="shield" class="size-4" />
                        </span>
                        <span class="font-semibold text-slate-400">plus accessible</span>
                    </h2>
                    <p class="mx-auto mt-5 max-w-xl text-sm leading-6 text-muted">
                        Un dispositif simple, anonyme et piloté par les données de terrain, pensé pour les citoyens,
                        les agents de santé communautaire et les superviseurs de district.
                    </p>
                </div>
            </section>

            <section class="mx-auto grid max-w-6xl grid-cols-1 gap-5 px-4 pb-16 md:grid-cols-3" aria-label="Chiffres clés et confidentialité">
                <article class="relative h-80 overflow-hidden rounded-3xl bg-teal">
                    <img
                        src="{{ asset('images/landing/community.jpg') }}"
                        alt="Deux habitants consultent l'application sur un smartphone dans un marché ivoirien"
                        class="absolute inset-0 h-full w-full object-cover"
                        width="1200"
                        height="896"
                        loading="lazy"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/50 via-slate-950/5 to-transparent"></div>
                    <div class="relative z-10 flex h-full flex-col justify-between p-4">
                        <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white/95 px-3 py-2 text-[10px] font-bold uppercase tracking-widest text-teal-ink shadow-sm">
                            <x-icon name="shield" class="size-3.5 text-teal" />
                            <span>Sentinelle</span>
                        </span>
                        <div class="rounded-2xl bg-white p-5 shadow-sm">
                            <p class="text-4xl font-bold tracking-tight text-teal-ink">{{ $localityCount }}+</p>
                            <p class="mt-1 text-sm leading-5 text-muted">Localités surveillées en temps réel à travers la Côte d'Ivoire.</p>
                        </div>
                    </div>
                </article>

                <article class="flex h-80 flex-col justify-between rounded-3xl bg-mint-soft p-6">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-xs font-semibold text-muted">Confidentialité garantie</p>
                            <p class="mt-2 text-4xl font-bold tracking-tight text-teal-ink">100 %</p>
                        </div>
                    </div>
                    <div>
                        <div class="flex -space-x-3" aria-hidden="true">
                            <span class="grid size-11 place-items-center rounded-full bg-white text-teal ring-4 ring-mint-soft">
                                <x-icon name="user" class="size-5" />
                            </span>
                            <span class="grid size-11 place-items-center rounded-full bg-teal text-white ring-4 ring-mint-soft">
                                <x-icon name="plus" class="size-5" />
                            </span>
                            <span class="grid size-11 place-items-center rounded-full bg-orange text-teal-ink ring-4 ring-mint-soft">
                                <x-icon name="chart" class="size-5" />
                            </span>
                            <span class="grid size-11 place-items-center rounded-full bg-teal-ink text-white ring-4 ring-mint-soft">
                                <x-icon name="building" class="size-5" />
                            </span>
                        </div>
                        <p class="mt-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Citoyen · ASC · Superviseur · District</p>
                    </div>
                    <p class="text-xs leading-relaxed text-muted">
                        Aucun nom, aucun numéro de téléphone ni coordonnée GPS précise n'est collecté.
                        La localité reste le seul repère géographique.
                    </p>
                </article>

                <div class="flex h-80 flex-col gap-4">
                    <article class="flex flex-1 flex-col justify-between rounded-3xl bg-orange p-6">
                        <p class="text-xs font-semibold text-teal-ink/70">Rapidité de saisie</p>
                        <p class="mt-2 text-4xl font-bold tracking-tight text-teal-ink">&lt; 1 min</p>
                        <p class="text-xs leading-relaxed text-teal-ink/80">Pour signaler un syndrome sur mobile, sans créer de compte.</p>
                    </article>
                    <article class="flex items-center justify-between rounded-3xl bg-teal-ink px-6 py-5 text-white">
                        <p class="text-sm font-semibold">Syndromes surveillés</p>
                        <p class="text-3xl font-bold tracking-tight">{{ $syndromeCount }}+</p>
                    </article>
                </div>
            </section>

            <section id="alertes" class="scroll-mt-6 bg-white pb-16">
                <div class="mx-auto max-w-6xl px-4">
                    <div class="rounded-[28px] border border-line bg-mint-soft p-5 md:p-8">
                        <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                            <div class="max-w-2xl">
                                <p class="text-xs font-semibold uppercase tracking-widest text-muted">• Alertes locales</p>
                                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-teal-ink md:text-3xl">Alertes sanitaires actives</h2>
                                <p class="mt-2 text-sm leading-6 text-muted">
                                    <span>Messages de prévention validés par les superviseurs pour</span>
                                    <strong class="font-semibold text-teal-ink">{{ $selectedLocality?->name ?? 'votre localité' }}</strong>.
                                </p>
                            </div>

                            <form method="GET" action="{{ route('landing') }}" class="flex w-full max-w-md items-center gap-2 rounded-2xl border border-line bg-white p-1.5 shadow-sm">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-mint text-teal">
                                    <x-icon name="pin" class="size-4" />
                                </span>
                                <label for="landing-locality" class="sr-only">Choisir une localité</label>
                                <select
                                    id="landing-locality"
                                    name="locality"
                                    class="min-h-[48px] min-w-0 flex-1 cursor-pointer appearance-none bg-transparent px-1 text-sm font-semibold text-teal-ink outline-none"
                                >
                                    @foreach ($localities as $locality)
                                        <option value="{{ $locality->id }}" @selected($locality->id === $selectedLocalityId)>{{ $locality->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="inline-flex min-h-[48px] shrink-0 items-center gap-1.5 rounded-xl bg-teal px-3 text-xs font-bold uppercase tracking-wider text-white transition-colors hover:bg-teal-dark">
                                    <span>Afficher</span>
                                    <x-icon name="arrow-right" class="size-3.5" />
                                </button>
                            </form>
                        </div>

                        <div class="mt-6 grid gap-4 md:grid-cols-[1.05fr_.95fr]">
                            <div class="rounded-2xl border border-line bg-white p-5">
                                @if ($activeAlert)
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <p class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-red-700">
                                                <span class="size-1.5 rounded-full bg-red-500"></span>
                                                <span>Alerte dans votre zone</span>
                                            </p>
                                            <h3 class="mt-3 text-xl font-semibold tracking-tight text-teal-ink">
                                                <span>Hausse de cas de</span>
                                                <span>{{ $activeAlert->syndrome?->label ?? 'syndrome surveillé' }}</span>
                                            </h3>
                                            <p class="mt-2 text-sm leading-6 text-muted">
                                                Une alerte a été validée pour votre localité. Consultez les conseils de prévention publiés par le superviseur.
                                            </p>
                                            <a href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}" class="mt-4 inline-flex min-h-[48px] items-center gap-2 rounded-full bg-red-600 px-4 text-xs font-bold uppercase tracking-wider text-white transition-colors hover:bg-red-700">
                                                <span>Voir les conseils</span>
                                                <x-icon name="arrow-right" class="size-3.5" />
                                            </a>
                                        </div>
                                        <img
                                            src="{{ asset('images/landing/supervision.jpg') }}"
                                            alt="Superviseur de district consultant les données de surveillance"
                                            class="hidden size-20 shrink-0 rounded-2xl object-cover sm:block"
                                            width="800"
                                            height="598"
                                            loading="lazy"
                                        >
                                    </div>
                                @else
                                    <div class="flex h-full flex-col justify-between gap-5">
                                        <div>
                                            <p class="inline-flex items-center gap-1.5 rounded-full bg-mint px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-teal">
                                                <span class="size-1.5 rounded-full bg-teal"></span>
                                                <span>Situation calme</span>
                                            </p>
                                            <h3 class="mt-3 text-xl font-semibold tracking-tight text-teal-ink">Aucune alerte active dans votre zone</h3>
                                            <p class="mt-2 text-sm leading-6 text-muted">
                                                Les signalements restent surveillés. Consultez les messages de prévention
                                                et les gestes à adopter pour protéger votre communauté.
                                            </p>
                                        </div>
                                        <a href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}" class="inline-flex min-h-[48px] w-fit items-center gap-2 rounded-full bg-teal px-4 text-xs font-bold uppercase tracking-wider text-white transition-colors hover:bg-teal-dark">
                                            <span>Voir la prévention</span>
                                            <x-icon name="arrow-right" class="size-3.5" />
                                        </a>
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-3">
                                @forelse ($messages as $message)
                                    <article class="rounded-2xl border border-line bg-white p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                @if ($message->in_alert)
                                                    <p class="mb-1.5 inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2 py-0.5 text-[9px] font-bold uppercase tracking-wider text-red-700">
                                                        <span class="size-1.5 rounded-full bg-red-500"></span>
                                                        <span>Alerte dans votre zone</span>
                                                    </p>
                                                @endif
                                                <h3 class="text-sm font-semibold leading-5 text-teal-ink">{{ $message->title }}</h3>
                                            </div>
                                            <span class="shrink-0 rounded-full bg-mint px-2 py-1 text-[9px] font-bold uppercase tracking-wider text-teal">{{ $message->syndrome?->label ?? 'Général' }}</span>
                                        </div>
                                        <p class="mt-2 line-clamp-2 text-xs leading-5 text-muted">{{ $message->body }}</p>
                                        <p class="mt-2 text-[10px] font-medium text-slate-400">
                                            {{ $message->published_at?->format('d/m/Y') ?? 'Publication récente' }} · <span>Validé par le superviseur</span>
                                        </p>
                                    </article>
                                @empty
                                    <div class="rounded-2xl border border-dashed border-line-strong bg-white p-5 text-sm text-muted">
                                        Aucun message de prévention publié pour cette localité.
                                    </div>
                                @endforelse

                                <a href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}" class="inline-flex min-h-[48px] items-center gap-2 text-xs font-bold uppercase tracking-wider text-teal transition-colors hover:text-teal-dark">
                                    <span>Toutes les alertes et conseils</span>
                                    <x-icon name="arrow-right" class="size-3.5" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="video" class="scroll-mt-6 bg-white pb-16" aria-labelledby="landing-video-title">
                <div class="mx-auto max-w-6xl px-4">
                    <div class="overflow-hidden rounded-[28px] bg-teal-ink p-4 text-white shadow-soft md:p-6 lg:p-8">
                        <div class="grid gap-6 lg:grid-cols-[.82fr_1.18fr] lg:items-center">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-widest text-orange">• Sentinelle en mouvement</p>
                                <h2 id="landing-video-title" class="mt-2 text-2xl font-semibold tracking-tight md:text-3xl">
                                    La surveillance, du terrain à la décision
                                </h2>
                                <p class="mt-3 text-sm leading-6 text-white/70">
                                    Découvrez en images le parcours Sentinelle Santé : signalement anonyme,
                                    orientation, détection des signaux faibles et prévention ciblée.
                                </p>
                                <ul class="mt-5 space-y-2 text-sm text-white/75">
                                    <li class="flex items-center gap-2">
                                        <span class="size-1.5 rounded-full bg-orange"></span>
                                        <span>Signaler un syndrome en moins d'une minute</span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <span class="size-1.5 rounded-full bg-orange"></span>
                                        <span>Recevoir une orientation graduée</span>
                                    </li>
                                    <li class="flex items-center gap-2">
                                        <span class="size-1.5 rounded-full bg-orange"></span>
                                        <span>Suivre les alertes validées de sa localité</span>
                                    </li>
                                </ul>
                                <a href="{{ route('citizen.report.create') }}" class="mt-6 inline-flex min-h-[48px] items-center gap-2 rounded-full bg-orange px-4 text-xs font-bold uppercase tracking-wider text-teal-ink transition-all hover:-translate-y-0.5 hover:bg-[#e97300]">
                                    <span>Signaler un cas</span>
                                    <x-icon name="arrow-right" class="size-3.5" />
                                </a>
                            </div>

                            <div class="overflow-hidden rounded-2xl border border-white/10 bg-black/20">
                                <video
                                    class="aspect-video w-full"
                                    controls
                                    autoplay
                                    muted
                                    loop
                                    playsinline
                                    preload="metadata"
                                    poster="{{ asset('images/landing/presentation-poster.jpg') }}"
                                    aria-label="Vidéo de présentation de Sentinelle Santé"
                                >
                                    <source src="{{ asset('videos/landing/presentation.mp4') }}" type="video/mp4">
                                    Votre navigateur ne prend pas en charge la lecture vidéo.
                                </video>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <footer class="border-t border-line bg-mint-soft">
            {{-- Appel à l'action final --}}
            <div class="mx-auto max-w-6xl px-4 pt-10 md:pt-12">
                <div class="relative overflow-hidden rounded-[28px] bg-teal px-5 py-7 text-white shadow-soft sm:px-8 sm:py-9">
                    <div class="pointer-events-none absolute -right-20 -top-24 size-56 rounded-full bg-white/5" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-24 right-24 size-44 rounded-full bg-orange/10" aria-hidden="true"></div>

                    <div class="relative flex flex-col gap-6 md:flex-row md:items-center md:justify-between md:gap-10">
                        <div class="max-w-xl">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-white/60">Agir maintenant</p>
                            <h2 class="mt-2 text-xl font-semibold leading-tight tracking-tight sm:text-2xl">
                                Un signalement anonyme peut protéger tout un quartier.
                            </h2>
                            <p class="mt-2 text-sm leading-6 text-white/80">
                                Moins d’une minute, sans compte et sans donnée personnelle. Votre orientation est immédiate.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2.5 sm:flex-row md:shrink-0">
                            <a
                                href="{{ route('citizen.report.create') }}"
                                class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-orange px-5 text-xs font-bold uppercase tracking-wider text-teal-ink transition-all hover:-translate-y-0.5 hover:bg-[#e97300] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            >
                                <x-icon name="plus" class="size-4" />
                                <span>Signaler un cas</span>
                            </a>
                            <a
                                href="#alertes"
                                class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full border border-white/25 bg-white/5 px-5 text-xs font-bold uppercase tracking-wider text-white backdrop-blur-sm transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            >
                                <x-icon name="bell" class="size-4" />
                                <span>Voir les alertes</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Marque, navigation et informations utiles --}}
            <div class="mx-auto max-w-6xl px-4 py-10 md:py-12">
                <div class="grid grid-cols-2 gap-x-6 gap-y-10 md:grid-cols-12 md:gap-8">
                    <div class="col-span-2 md:col-span-5">
                        <a href="{{ route('landing') }}" class="inline-flex items-center" aria-label="Sentinelle Santé, accueil">
                            <img
                                src="{{ asset('images/brand/logo-dark.svg') }}"
                                alt="Sentinelle Santé"
                                class="h-9 w-auto"
                                width="950"
                                height="330"
                            >
                        </a>
                        <p class="mt-3 max-w-sm text-sm leading-6 text-muted">
                            Veille sanitaire communautaire en Côte d’Ivoire : détecter tôt, orienter et protéger chaque communauté.
                        </p>

                        <ul class="mt-5 flex flex-wrap gap-2">
                            <li class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-2.5 py-1 text-[11px] font-semibold text-muted">
                                <x-icon name="shield" class="size-3.5 text-teal" />
                                <span>100 % anonyme</span>
                            </li>
                            <li class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-2.5 py-1 text-[11px] font-semibold text-muted">
                                <x-icon name="lock" class="size-3.5 text-teal" />
                                <span>Sans compte</span>
                            </li>
                            <li class="inline-flex items-center gap-1.5 rounded-full border border-line bg-white px-2.5 py-1 text-[11px] font-semibold text-muted">
                                <x-icon name="pin" class="size-3.5 text-teal" />
                                <span>Données locales</span>
                            </li>
                        </ul>
                    </div>

                    <nav class="md:col-span-2" aria-label="Découvrir le projet">
                        <h3 class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">Découvrir</h3>
                        <ul class="mt-1 flex flex-col">
                            <li><a href="#accueil" class="inline-flex min-h-[44px] items-center text-sm font-medium text-muted transition-colors hover:text-teal-ink">Accueil</a></li>
                            <li><a href="#fonctionnement" class="inline-flex min-h-[44px] items-center text-sm font-medium text-muted transition-colors hover:text-teal-ink">Fonctionnement</a></li>
                            <li><a href="#alertes" class="inline-flex min-h-[44px] items-center text-sm font-medium text-muted transition-colors hover:text-teal-ink">Alertes locales</a></li>
                            <li><a href="#video" class="inline-flex min-h-[44px] items-center text-sm font-medium text-muted transition-colors hover:text-teal-ink">Présentation</a></li>
                        </ul>
                    </nav>

                    <nav class="md:col-span-2" aria-label="Espace citoyen">
                        <h3 class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">Citoyens</h3>
                        <ul class="mt-1 flex flex-col">
                            <li><a href="{{ route('citizen.report.create') }}" class="inline-flex min-h-[44px] items-center text-sm font-medium text-muted transition-colors hover:text-teal-ink">Signaler un cas</a></li>
                            <li><a href="{{ route('citizen.feed') }}" class="inline-flex min-h-[44px] items-center text-sm font-medium text-muted transition-colors hover:text-teal-ink">Prévention</a></li>
                            <li><a href="{{ route('citizen.rules') }}" class="inline-flex min-h-[44px] items-center text-sm font-medium text-muted transition-colors hover:text-teal-ink">Règles d’évaluation</a></li>
                            <li><a href="{{ route('citizen.home') }}" class="inline-flex min-h-[44px] items-center text-sm font-medium text-muted transition-colors hover:text-teal-ink">Mon accueil</a></li>
                        </ul>
                    </nav>

                    <div class="col-span-2 md:col-span-3">
                        
                        <div class="mt-5 max-w-xs rounded-2xl border border-line bg-white p-4">
                            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-slate-400">Urgences</p>
                            <a href="tel:185" class="mt-1 inline-flex items-center gap-2 text-2xl font-bold tracking-tight text-teal-ink transition-colors hover:text-teal">
                                <x-icon name="phone" class="size-5 text-teal" />
                                <span>185</span>
                            </a>
                            <p class="mt-0.5 text-xs leading-5 text-muted">SAMU · centre de santé le plus proche</p>
                        </div>
                    </div>
                </div>

                <div class="mt-10 flex items-start gap-3 rounded-2xl border border-orange/25 bg-orange-tint p-4 text-sm leading-6 text-orange-ink">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-orange/15 text-orange">
                        <x-icon name="alert" class="size-4" />
                    </span>
                    <p>
                        <span class="font-semibold">Rappel important.</span>
                        Cet outil ne pose pas de diagnostic médical et ne remplace pas un professionnel de santé.
                        En cas de signes de gravité, rendez-vous immédiatement au centre de santé le plus proche.
                    </p>
                </div>
            </div>

            {{-- Barre légale --}}
            <div class="border-t border-line bg-white/60">
                <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-5 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
                    <p>© {{ now()->year }} Sentinelle Santé</p>
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>Conforme aux règles de confidentialité et de prudence médicale</span>
                        </span>
                        <a href="#accueil" class="inline-flex items-center gap-1 font-semibold text-teal transition-colors hover:text-teal-ink">
                            <span>Haut de page</span>
                            <x-icon name="chevron-right" class="size-3.5 -rotate-90" />
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </div>
@endsection
