@extends('layouts.app')

@section('title', 'Mes signalements')

@php
    $ages = ['0-4' => '0–4 ans', '5-14' => '5–14 ans', '15-49' => '15–49 ans', '50-64' => '50–64 ans', '65+' => '65 ans et plus'];
    $periodLabels = ['today' => "aujourd’hui", 'week' => 'cette semaine', 'month' => 'sur 30 jours'];
    $summaryCount = $counts[$period] ?? 0;
@endphp

@section('content')
    <header class="appbar">
        <div class="appbar-inner narrow">
            <div class="min-w-0 flex-1">
                <h1 class="appbar-title">Mes signalements</h1>
                <p class="meta mt-0.5 hidden sm:block">Suivi des cas enregistrés dans votre zone.</p>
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
        <div class="screen-inner narrow space-y-4 pb-10">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="pill pill-teal">
                    <x-icon name="lock" class="mr-1 size-3.5" />
                    Zone : {{ $user->locality?->name ?? 'Non assignée' }}
                </span>
                <span class="meta">Dernière mise à jour à {{ now()->format('H:i') }}</span>
            </div>

            <div>
                <p class="text-base font-semibold">
                    {{ $summaryCount }} signalement{{ $summaryCount > 1 ? 's' : '' }} {{ $periodLabels[$period] }}
                </p>
                <p class="caption mt-0.5">Dont {{ $counts['today'] ?? 0 }} aujourd’hui.</p>
            </div>

            <div class="no-scrollbar flex gap-2 overflow-x-auto pb-1">
                @foreach (['today' => 'Aujourd’hui', 'week' => '7 jours', 'month' => '30 jours'] as $value => $label)
                    <a
                        href="{{ route('asc.reports.index', ['period' => $value]) }}"
                        @class(['chip', 'is-active' => $period === $value])
                        @if ($period === $value) aria-current="page" @endif
                    >
                        {{ $label }} ({{ $counts[$value] ?? 0 }})
                    </a>
                @endforeach
            </div>

            @if ($reports->isEmpty())
                <div class="empty-state">
                    <span class="mx-auto grid size-12 place-items-center rounded-control bg-mint text-teal">
                        <x-icon name="file" class="size-6" />
                    </span>
                    <p class="mt-3 font-semibold">Aucun signalement sur cette période.</p>
                    <p class="mt-1 text-sm text-muted">Changez de période ou enregistrez un nouveau cas.</p>
                    <a href="{{ route('asc.report.create') }}" class="btn btn-primary mt-4">Enregistrer un signalement</a>
                </div>
            @else
                <div class="card divide-y divide-line p-0">
                    @foreach ($reports as $report)
                        @php
                            $dateLabel = $report->reported_on
                                ? ($report->reported_on->isToday() ? "Aujourd’hui" : ($report->reported_on->isYesterday() ? 'Hier' : $report->reported_on->format('d/m/Y')))
                                : 'Date inconnue';
                        @endphp
                        <div class="flex items-center justify-between gap-4 px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold">
                                    {{ $report->syndromes->isNotEmpty() ? $report->syndromes->pluck('label')->join(', ') : ($report->syndrome?->label ?? 'Syndrome inconnu') }}
                                </p>
                                <p class="meta mt-0.5">
                                    {{ $dateLabel }}@if ($report->created_at), {{ $report->created_at->format('H:i') }}@endif
                                    · {{ $ages[$report->age_group] ?? $report->age_group }}
                                </p>
                            </div>
                            <x-level :level="$report->vigilance_level" class="shrink-0 text-right" />
                        </div>
                    @endforeach
                </div>

                <p class="caption">
                    {{ $reports->count() }} signalement{{ $reports->count() > 1 ? 's' : '' }}
                    affiché{{ $reports->count() > 1 ? 's' : '' }}
                    @if ($reports->total() > $reports->count())
                        sur {{ $reports->total() }}
                    @endif.
                </p>

                @if ($reports->hasPages())
                    <div class="pt-2">
                        {{ $reports->links() }}
                    </div>
                @endif
            @endif
        </div>
    </main>
@endsection
