@php
    $shortName = $user ? \Illuminate\Support\Str::before($user->name, ' (') : null;
@endphp

<aside class="sidebar" aria-label="Navigation principale">
    <a href="{{ $brandUrl }}" class="sidebar-brand">
        <span class="sidebar-brand-copy">
            <img
                src="{{ asset('images/brand/logo-dark.svg') }}"
                alt="Sentinelle Santé"
                class="h-9 w-auto"
                width="950"
                height="330"
            >
            <span>{{ $roleLabel }}</span>
        </span>
    </a>

    <nav class="sidebar-nav">
        @foreach ($nav as $item)
            @if ($item['post'] ?? false)
                <form method="POST" action="{{ $item['url'] }}">
                    @csrf
                    <button type="submit" class="side-item w-full">
                        <x-icon :name="$item['icon']" />
                        <span>{{ $item['label'] }}</span>
                    </button>
                </form>
            @else
                <a
                    href="{{ $item['url'] }}"
                    @class(['side-item', 'is-active' => $item['active'], 'side-raised' => $item['raised'] ?? false])
                    @if ($item['active']) aria-current="page" @endif
                >
                    <x-icon :name="$item['icon']" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    <div class="sidebar-foot">
        @if ($role === 'citizen')
            @if ($user)
                <div class="sidebar-user">
                    <x-avatar :user="$user" />
                    <div class="sidebar-user-copy">
                        <strong>{{ $shortName }}</strong>
                        <span>{{ $accountSubtitle }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="sidebar-logout" aria-label="Se déconnecter">
                            <x-icon name="logout" class="size-5" />
                        </button>
                    </form>
                </div>
            @else
                <p class="sidebar-note">Signalement anonyme, sans compte.</p>
            @endif
        @elseif ($user)
            <div class="sidebar-user">
                <x-avatar :user="$user" />
                <div class="sidebar-user-copy">
                    <strong>{{ $shortName }}</strong>
                    <span>{{ $accountSubtitle }}</span>
                </div>
                @if ($role === 'superviseur')
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="sidebar-logout" aria-label="Se déconnecter">
                            <x-icon name="logout" class="size-5" />
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</aside>
