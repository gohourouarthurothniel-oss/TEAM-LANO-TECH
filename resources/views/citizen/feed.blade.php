@extends('layouts.app')

@section('title', 'Prévention')

@php
    $selectedLocality = $localities->firstWhere('id', $selectedLocalityId);
    $alertCount = $messages->filter(fn ($message) => $message->in_alert)->count();
@endphp

@section('content')
    @include('partials.notice', ['width' => 'wide'])
    @include('partials.page-audio-button')

    <header class="appbar">
        <div class="appbar-inner">
            <h1 class="appbar-title">Prévention</h1>
            <form method="GET" action="{{ route('citizen.feed') }}" class="flex shrink-0 items-center gap-1.5 rounded-full border border-line bg-white pl-3 pr-1">
                <x-icon name="pin" class="size-4 text-teal" />
                <label for="feed-locality" class="sr-only">Changer de localité</label>
                <select
                    id="feed-locality"
                    name="locality"
                    data-auto-submit
                    class="max-w-[140px] cursor-pointer appearance-none bg-transparent py-2 text-sm font-semibold text-teal-ink sm:max-w-[180px]"
                >
                    @foreach ($localities as $locality)
                        <option value="{{ $locality->id }}" @selected($locality->id === $selectedLocalityId)>{{ $locality->name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="grid size-9 place-items-center rounded-full text-muted hover:bg-mint-soft hover:text-teal" data-open-select="feed-locality" aria-label="Afficher cette localité">
                    <x-icon name="chevron-down" class="size-4" />
                </button>
            </form>
        </div>
    </header>

    <main class="screen-scroll">
        <div class="screen-inner space-y-4 pb-10">

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="no-scrollbar flex gap-2 overflow-x-auto pb-1">
                    <button type="button" class="chip is-active" data-feed-filter="all" aria-pressed="true"><span>Tous</span></button>
                    <button type="button" class="chip" data-feed-filter="alert" aria-pressed="false">
                        <span>Alertes</span>
                        @if ($alertCount > 0)
                            <span class="pill pill-danger">{{ $alertCount }}</span>
                        @endif
                    </button>
                    <button type="button" class="chip" data-feed-filter="general" aria-pressed="false"><span>Général</span></button>
                </div>
                <p class="meta" data-feed-count>{{ $messages->count() }} message{{ $messages->count() > 1 ? 's' : '' }}</p>
            </div>

            @if ($messages->isEmpty())
                <div class="empty-state">
                    <span class="mx-auto grid size-12 place-items-center rounded-control bg-mint text-teal">
                        <x-icon name="megaphone" class="size-6" />
                    </span>
                    <p class="mt-3 font-semibold"><span>Aucun message publié pour</span> {{ $selectedLocality?->name ?? 'cette localité' }}.</p>
                    <p class="mt-1 text-sm text-muted">Changez de localité ou consultez les règles d’évaluation.</p>
                    <a href="{{ route('citizen.rules') }}" class="btn btn-outline mt-4"><span>Voir les règles d’évaluation</span></a>
                </div>
            @else
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($messages as $message)
                        @php
                            $isAlert = (bool) $message->in_alert;
                            $isLong = mb_strlen($message->body) > 190;
                        @endphp
                        <article
                            class="card flex h-full flex-col"
                            data-feed-type="{{ $isAlert ? 'alert' : 'general' }}"
                            @if ($isLong) data-expandable @endif
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    @if ($isAlert)
                                        <p class="status status-high mb-1.5">
                                            <span class="dot" aria-hidden="true"></span>
                                            <span>Alerte dans votre zone</span>
                                        </p>
                                    @endif
                                    <h2 class="text-base font-semibold leading-6">{{ $message->title }}</h2>
                                </div>
                                <div class="flex shrink-0 flex-col items-end gap-2">
                                    <span class="pill pill-teal">{{ $message->syndrome?->label ?? 'Général' }}</span>
                                </div>
                            </div>

                            <p @class(['mt-2 text-sm leading-5 text-muted', 'line-clamp-3' => $isLong]) data-message-body>
                                {{ $message->body }}
                            </p>

                            <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                                <span class="meta">
                                    {{ $message->published_at?->format('d/m/Y') ?? 'Non publié' }} · <span>Validé par le superviseur</span>
                                </span>
                                @if ($isLong)
                                    <button type="button" class="text-btn" data-expand aria-expanded="false">
                                        <span data-more-label>Lire la suite</span>
                                        <span data-less-label hidden>Réduire</span>
                                        <x-icon name="chevron-down" class="size-4 transition-transform" data-more-icon />
                                    </button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <p class="caption"><span>Mis à jour à</span> {{ now()->format('H:i') }}.</p>
        </div>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('static/js/audio-reader.js') }}" defer></script>
@endpush
