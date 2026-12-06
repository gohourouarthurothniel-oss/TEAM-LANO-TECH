@php
    $shortName = $user ? \Illuminate\Support\Str::before($user->name, ' (') : null;
@endphp

<aside class="sidebar" aria-label="Navigation principale">
    <div class="sidebar-brand-row">
        <a href="{{ $brandUrl }}" class="sidebar-brand">
            <img
                src="{{ asset('images/brand/logo-dark.svg') }}"
                alt="Sentinelle Santé"
                class="sidebar-logo-full h-9 w-auto"
                width="950"
                height="330"
            >
            <img
                src="{{ asset('images/brand/logo-mark.svg') }}"
                alt="Sentinelle Santé"
                class="sidebar-logo-mark h-9 w-auto"
                width="380"
                height="330"
            >
            <span class="sidebar-brand-role">{{ $roleLabel }}</span>
        </a>

        <button
            type="button"
            class="sidebar-toggle"
            data-sidebar-toggle
            aria-label="Replier la navigation"
            aria-expanded="true"
        >
            <x-icon name="menu" class="size-4" />
        </button>
    </div>

    <nav class="sidebar-nav">
        @foreach ($nav as $item)
            @if ($item['post'] ?? false)
                <form method="POST" action="{{ $item['url'] }}">
                    @csrf
                    <button type="submit" class="side-item w-full" data-tooltip="{{ $item['label'] }}">
                        <x-icon :name="$item['icon']" />
                        <span>{{ $item['label'] }}</span>
                    </button>
                </form>
            @else
                <a
                    href="{{ $item['url'] }}"
                    @class(['side-item', 'is-active' => $item['active'], 'side-raised' => $item['raised'] ?? false])
                    data-tooltip="{{ $item['label'] }}"
                    @if ($item['active']) aria-current="page" @endif
                >
                    <x-icon :name="$item['icon']" />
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

    <div class="sidebar-foot">
        @if ($role === 'citizen')
            {{-- Espace citoyen : aucun compte ni lien de connexion/déconnexion. --}}
            <p class="sidebar-note">Signalement anonyme, sans compte.</p>
        @else
            @if ($user)
                <div class="sidebar-user">
                    <x-avatar :user="$user" />
                    <div class="sidebar-user-copy">
                        <strong>{{ $shortName }}</strong>
                        <span>{{ $accountSubtitle }}</span>
                    </div>
                </div>
            @else
                <p class="sidebar-note">Signalement anonyme, sans compte.</p>
            @endif

            @if ($user)
                <div class="sidebar-auth">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="sidebar-auth-btn"
                            title="Déconnexion"
                            aria-label="Déconnexion"
                        >
                            <x-icon name="logout" class="size-5" />
                            <span class="sidebar-auth-label">Déconnexion</span>
                        </button>
                    </form>
                </div>
            @endif
        @endif
    </div>
</aside>
