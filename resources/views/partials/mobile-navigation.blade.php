@php
    $shortName = $user ? \Illuminate\Support\Str::before($user->name, ' (') : null;
@endphp

<div class="mobile-nav" id="mobile-navigation" aria-hidden="true">
    <button
        type="button"
        class="mobile-nav-backdrop"
        data-mobile-menu-close
        aria-label="Fermer le menu"
    ></button>

    <aside class="mobile-nav-panel" role="dialog" aria-modal="true" aria-label="Navigation principale">
        <div class="flex items-start justify-between gap-3">
            <a href="{{ $brandUrl }}" class="min-w-0">
                <img
                    src="{{ asset('images/brand/logo-dark.svg') }}"
                    alt="Sentinelle Santé"
                    class="h-9 w-auto"
                    width="950"
                    height="330"
                >
                <span class="mt-1 block text-xs text-muted">{{ $roleLabel }}</span>
            </a>
            <button type="button" class="icon-btn" data-mobile-menu-close aria-label="Fermer le menu">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <nav class="mt-6 flex flex-1 flex-col gap-1 overflow-y-auto" aria-label="Navigation principale">
            @foreach ($nav as $item)
                @if ($item['post'] ?? false)
                    <form method="POST" action="{{ $item['url'] }}">
                        @csrf
                        <button type="submit" class="mobile-nav-item w-full">
                            <x-icon :name="$item['icon']" class="size-5" />
                            <span>{{ $item['label'] }}</span>
                        </button>
                    </form>
                @else
                    <a
                        href="{{ $item['url'] }}"
                        @class(['mobile-nav-item', 'is-active' => $item['active'], 'is-raised' => $item['raised'] ?? false])
                        @if ($item['active']) aria-current="page" @endif
                    >
                        <x-icon :name="$item['icon']" class="size-5" />
                        <span>{{ $item['label'] }}</span>
                        @if (($item['badge_key'] ?? null) === 'alerts')
                            <span @class(['nav-badge', 'is-hidden' => empty($item['badge'])])
                                  data-alert-badge
                                  data-badge-url="{{ route('supervisor.alerts.live') }}">{{ $item['badge'] ?? 0 }}</span>
                        @elseif (!empty($item['badge']))
                            <span class="nav-badge">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="mt-6 border-t border-line pt-4">
            @if ($role === 'citizen')
                {{-- Espace citoyen : aucun compte ni lien de connexion/déconnexion. --}}
                <p class="px-3 text-xs leading-5 text-muted">Signalement anonyme, sans compte.</p>
            @elseif ($user)
                <div class="flex items-center gap-3">
                    <x-avatar :user="$user" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">{{ $shortName }}</p>
                        <p class="truncate text-xs text-muted">{{ $accountSubtitle }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="icon-btn" aria-label="Se déconnecter">
                            <x-icon name="logout" class="size-5" />
                        </button>
                    </form>
                </div>
            @else
                <p class="px-3 text-xs leading-5 text-muted">Signalement anonyme, sans compte.</p>
            @endif
        </div>
    </aside>
</div>

<button
    type="button"
    class="mobile-nav-toggle"
    data-mobile-menu-open
    aria-controls="mobile-navigation"
    aria-expanded="false"
>
    <x-icon name="menu" class="size-5" />
    <span class="sr-only">Ouvrir le menu</span>
</button>
