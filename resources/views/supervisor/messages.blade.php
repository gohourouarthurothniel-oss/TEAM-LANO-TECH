@extends('layouts.app')

@section('title', 'Messages')

@php
    $publishedCount = $messages->where('is_published', true)->count();
    $defaultTab = request('tab') === 'published'
        ? 'published'
        : (($prefillAlert || $errors->any() || old('title') || old('body') || $messages->isEmpty()) ? 'new' : 'published');
    $selectedLocalities = (array) old('localities', $prefillAlert ? [$prefillAlert->locality_id] : [$localities->first()?->id]);
    $selectedSyndrome = old('syndrome_id', $prefillAlert?->syndrome_id);
    $suggestedTitle = $prefillAlert
        ? 'Prévention : ' . $prefillAlert->syndrome?->label . ' à ' . $prefillAlert->locality?->name
        : '';
    $suggestedBody = $prefillAlert
        ? 'Une hausse de cas de ' . mb_strtolower($prefillAlert->syndrome?->label ?? 'syndrome') . ' est signalée à ' . $prefillAlert->locality?->name . '. Adoptez les gestes barrières, buvez de l’eau potable et consultez un centre de santé si les signes persistent.'
        : '';
@endphp

@section('content')
    <header class="appbar">
        <div class="appbar-inner narrow">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Messages</h1>
                <p class="meta mt-0.5 hidden sm:block">Messages de prévention publiés pour les localités.</p>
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
        <div class="screen-inner narrow space-y-4 pb-10" data-tab-group data-default-tab="{{ $defaultTab }}">
            <div class="grid grid-cols-2 gap-1 rounded-control border border-line bg-white p-1" role="tablist" aria-label="Messages">
                <button type="button" class="tab-btn" data-tab="new" role="tab" aria-selected="false">Nouveau message</button>
                <button type="button" class="tab-btn" data-tab="published" role="tab" aria-selected="false">Publiés ({{ $messages->count() }})</button>
            </div>

            <div data-tab-panel="new" role="tabpanel">
                @if ($prefillAlert)
                    <div id="linked-alert" class="info-banner mb-4">
                        <x-icon name="alert" class="mt-0.5 size-5 shrink-0 text-teal" />
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-teal-ink">Message lié à une alerte</p>
                            <p class="mt-0.5 text-xs leading-5">
                                {{ $prefillAlert->syndrome?->label }} · {{ $prefillAlert->locality?->name }}
                            </p>
                        </div>
                        <button type="button" class="text-btn shrink-0" data-unlink-alert>Retirer</button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="error-summary mb-4" role="alert">
                        <p class="font-semibold">Le message n’a pas été publié.</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="message-form" method="POST" action="{{ route('supervisor.messages.store') }}" class="space-y-4">
                    @csrf
                    @if ($prefillAlert)
                        <input type="hidden" name="alert_id" value="{{ $prefillAlert->id }}">
                    @endif

                    <div class="card space-y-4">
                        <div class="field">
                            <div class="flex items-center justify-between gap-3">
                                <label for="messageTitle" class="field-label mb-0">Titre</label>
                                <span id="titleCounter" class="meta">0 / 150</span>
                            </div>
                            <input
                                id="messageTitle"
                                name="title"
                                type="text"
                                class="input mt-2"
                                value="{{ old('title', $suggestedTitle) }}"
                                maxlength="150"
                                data-counter="#titleCounter"
                                placeholder="Ex. Mesures d’hygiène préventive"
                                required
                                @error('title') aria-invalid="true" @enderror
                            >
                            <x-error name="title" />
                        </div>

                        <div class="field">
                            <div class="flex items-center justify-between gap-3">
                                <label for="messageBody" class="field-label mb-0">Message</label>
                                <span id="bodyCounter" class="meta">0 / 500</span>
                            </div>
                            <textarea
                                id="messageBody"
                                name="body"
                                class="textarea mt-2"
                                maxlength="500"
                                data-counter="#bodyCounter"
                                placeholder="Rédigez des consignes de prévention claires pour les habitants."
                                required
                                @error('body') aria-invalid="true" @enderror
                            >{{ old('body', $suggestedBody) }}</textarea>
                            <x-error name="body" />
                        </div>

                        <div class="field">
                            <label for="messageSyndrome" class="field-label">Syndrome</label>
                            <div class="select-wrap">
                                <select id="messageSyndrome" name="syndrome_id" class="select">
                                    <option value="">Général</option>
                                    @foreach ($syndromes as $syndrome)
                                        <option value="{{ $syndrome->id }}" @selected((int) $selectedSyndrome === $syndrome->id)>{{ $syndrome->label }}</option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" class="size-5" />
                            </div>
                            <x-error name="syndrome_id" />
                        </div>

                        <fieldset class="field">
                            <div class="flex items-center justify-between gap-3">
                                <legend class="field-label mb-0">Localités ciblées</legend>
                                <button type="button" class="text-btn" data-select-all-localities="message-localities">Tout sélectionner</button>
                            </div>
                            <div id="message-localities" class="mt-2 flex flex-wrap gap-2">
                                @foreach ($localities as $locality)
                                    <label class="chip">
                                        <input class="sr-only" type="checkbox" name="localities[]" value="{{ $locality->id }}" @checked(in_array($locality->id, $selectedLocalities))>
                                        <span>{{ $locality->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <p id="locality-error" class="error-text" @if (!$errors->has('localities')) hidden @endif>
                                Sélectionnez au moins une localité.
                            </p>
                            <x-error name="localities" />
                        </fieldset>

                        <p class="flex items-start gap-2 text-xs leading-5 text-muted">
                            <x-icon name="info" class="mt-0.5 size-4 shrink-0 text-teal" />
                            Ne pas inclure de consigne médicamenteuse.
                        </p>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Publier le message</button>
                </form>
            </div>

            <div data-tab-panel="published" role="tabpanel" hidden>
                @if ($messages->isEmpty())
                    <div class="empty-state">
                        <span class="mx-auto grid size-12 place-items-center rounded-control bg-mint text-teal">
                            <x-icon name="message" class="size-6" />
                        </span>
                        <p class="mt-3 font-semibold">Aucun message publié.</p>
                        <p class="mt-1 text-sm text-muted">Créez un message pour informer les habitants.</p>
                    </div>
                @else
                    <div class="grid gap-4 xl:grid-cols-2">
                        @foreach ($messages as $message)
                            <article class="card flex h-full flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <h2 class="text-base font-semibold leading-6">{{ $message->title }}</h2>
                                    <x-status :status="$message->is_published ? 'published' : 'archived'" :pill="true" class="shrink-0" />
                                </div>
                                <p class="mt-2 line-clamp-3 text-sm leading-5 text-muted">{{ $message->body }}</p>

                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    <span class="pill pill-teal">{{ $message->syndrome?->label ?? 'Général' }}</span>
                                    @foreach ($message->localities as $locality)
                                        <span class="pill pill-muted">{{ $locality->name }}</span>
                                    @endforeach
                                </div>

                                <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                                    <span class="meta">
                                        {{ $message->published_at?->format('d/m/Y') ?? $message->created_at?->format('d/m/Y') }}
                                        @if ($message->author)
                                            · {{ \Illuminate\Support\Str::before($message->author->name, ' (') }}
                                        @endif
                                    </span>
                                    @if ($message->is_published)
                                        <form method="POST" action="{{ route('supervisor.messages.archive', $message) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-outline" data-confirm="Archiver ce message ?">Archiver</button>
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </main>
@endsection
