@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
    @include('partials.notice', ['width' => 'narrow'])

    <header class="appbar">
        <div class="appbar-inner narrow">
            <div class="min-w-0 flex-1">
                <p class="text-sm leading-5 text-muted">Bonjour</p>
                <h1 class="truncate text-[28px] font-semibold leading-9 tracking-[-0.02em]">
                    {{ $selectedLocality?->name ?? 'Votre localité' }}
                </h1>
            </div>
            <a
                href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}"
                class="icon-btn relative"
                aria-label="Voir les messages de prévention"
            >
                <x-icon name="bell" class="size-5" />
                @if ($activeAlert)
                    <span class="absolute right-2.5 top-2.5 size-2 rounded-full bg-orange" aria-hidden="true"></span>
                @endif
            </a>
        </div>
    </header>

    <main class="screen-scroll">
        <div class="screen-inner narrow space-y-4 pb-10">
            <form method="GET" action="{{ route('citizen.home') }}" class="card flex items-center gap-3 p-3.5">
                <span class="grid size-11 shrink-0 place-items-center rounded-control bg-mint text-teal">
                    <x-icon name="pin" class="size-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="meta">Ma localité</p>
                    <label for="home-locality" class="sr-only">Changer de localité</label>
                    <select
                        id="home-locality"
                        name="locality"
                        data-auto-submit
                        class="w-full cursor-pointer appearance-none bg-transparent text-base font-semibold leading-6 text-teal-ink"
                    >
                        @foreach ($localities as $locality)
                            <option value="{{ $locality->id }}" @selected($locality->id === $selectedLocalityId)>
                                {{ $locality->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="icon-btn" data-open-select="home-locality" aria-label="Afficher cette localité">
                    <x-icon name="chevron-down" class="size-5" />
                </button>
            </form>

            @if ($activeAlert)
                <section class="alert-banner" aria-labelledby="home-alert-title">
                    <h2 id="home-alert-title">
                        <x-icon name="alert" class="size-5" />
                        Alerte dans votre zone
                    </h2>
                    <p class="mt-2 text-sm leading-5 text-teal-ink">
                        Hausse de cas de {{ $activeAlert->syndrome?->label }} signalée dans votre zone.
                    </p>
                    <a href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}" class="link-arrow mt-1">
                        Voir les conseils
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                </section>
            @else
                <section class="info-banner" role="status">
                    <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-success" />
                    <p>
                        <strong class="font-semibold text-teal-ink">Aucune alerte active dans votre zone.</strong>
                        Consultez les conseils de prévention publiés pour votre localité.
                    </p>
                </section>
            @endif

            <section aria-labelledby="home-actions-title">
                <h2 id="home-actions-title" class="section-title mb-3">Que souhaitez-vous faire ?</h2>

                <a href="{{ route('citizen.report.create', ['locality' => $selectedLocalityId]) }}" class="card card-hover flex items-center gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-control bg-orange-tint text-orange">
                        <x-icon name="plus" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <strong class="block text-base font-semibold leading-6">Signaler des symptômes</strong>
                        <small class="meta mt-0.5 block">2 minutes, sans nom ni téléphone.</small>
                    </span>
                    <x-icon name="chevron-right" class="size-5 text-muted" />
                </a>

                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <a href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}" class="card card-hover flex min-h-24 flex-col items-start justify-between gap-3">
                        <span class="grid size-9 place-items-center rounded-control bg-mint text-teal">
                            <x-icon name="shield" class="size-5" />
                        </span>
                        <span class="text-sm font-semibold leading-5">Conseils de prévention</span>
                    </a>
                    <a href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}" class="card card-hover flex min-h-24 flex-col items-start justify-between gap-3">
                        <span class="grid size-9 place-items-center rounded-control bg-mint text-teal">
                            <x-icon name="alert" class="size-5" />
                        </span>
                        <span class="text-sm font-semibold leading-5">Alertes de ma zone</span>
                    </a>
                    <a href="{{ route('citizen.rules') }}" class="card card-hover col-span-2 flex min-h-24 flex-col items-start justify-between gap-3 sm:col-span-1">
                        <span class="grid size-9 place-items-center rounded-control bg-mint text-teal">
                            <x-icon name="book" class="size-5" />
                        </span>
                        <span class="text-sm font-semibold leading-5">Comment c’est évalué ?</span>
                    </a>
                </div>
            </section>

            <a href="{{ route('citizen.rules') }}" class="card card-hover flex items-center gap-4">
                <span class="grid size-14 shrink-0 place-items-center rounded-full bg-mint text-base font-semibold text-teal">
                    {{ $weekCount }}
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2">
                        <x-level :level="$dominantLevel" />
                        <span class="text-sm font-semibold">dans votre quartier</span>
                    </span>
                    <span class="meta mt-0.5 block">
                        {{ $weekCount }} signalement{{ $weekCount > 1 ? 's' : '' }} ces 7 derniers jours
                    </span>
                </span>
                <x-icon name="chevron-right" class="size-5 text-muted" />
            </a>

            @if ($messages->isNotEmpty())
                <section aria-labelledby="home-messages-title">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="home-messages-title" class="section-title">Derniers messages</h2>
                        <a href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}" class="text-btn">Tout voir</a>
                    </div>
                    <div class="mt-3 space-y-3">
                        @foreach ($messages as $message)
                            <a href="{{ route('citizen.feed', ['locality' => $selectedLocalityId]) }}" class="card card-hover block">
                                <p class="meta">
                                    {{ $message->syndrome?->label ?? 'Général' }}
                                    @if ($message->published_at)
                                        · {{ $message->published_at->format('d/m/Y') }}
                                    @endif
                                </p>
                                <p class="mt-1 font-semibold leading-6">{{ $message->title }}</p>
                                <p class="mt-1 line-clamp-2 text-sm leading-5 text-muted">{{ $message->body }}</p>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <p class="caption">Mis à jour à {{ now()->format('H:i') }}.</p>
        </div>
    </main>
@endsection
