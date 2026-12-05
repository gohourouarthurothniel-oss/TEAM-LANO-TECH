@php
    $user = auth()->user();

    $routeRole = match (true) {
        request()->routeIs('supervisor.*') => 'superviseur',
        request()->routeIs('asc.*') => 'asc',
        request()->routeIs('admin.*') => 'admin',
        request()->routeIs('citizen.orientation.*'), request()->routeIs('citizen.result') => $user?->role === 'asc' ? 'asc' : 'citizen',
        default => 'citizen',
    };

    $role = $routeRole;

    $proUrl = $user
        ? match ($user->role) {
            'superviseur' => route('supervisor.dashboard'),
            'asc' => route('asc.report.create'),
            'admin' => route('admin.users.index'),
            default => route('login'),
        }
        : route('login');
    $proLabel = $user ? 'Mon espace' : 'Espace pro';

    $nav = match ($role) {
        'superviseur' => [
            ['label' => 'Tableau de bord', 'url' => route('supervisor.dashboard'), 'icon' => 'chart', 'active' => request()->routeIs('supervisor.dashboard')],
            ['label' => 'Alertes', 'url' => route('supervisor.alerts.index'), 'icon' => 'alert', 'active' => request()->routeIs('supervisor.alerts.*')],
            ['label' => 'Messages', 'url' => route('supervisor.messages.index'), 'icon' => 'message', 'active' => request()->routeIs('supervisor.messages.*')],
            ['label' => 'Paramètres', 'url' => route('supervisor.settings.edit'), 'icon' => 'settings', 'active' => request()->routeIs('supervisor.settings.*')],
        ],
        'asc' => [
            ['label' => 'Signaler', 'url' => route('asc.report.create'), 'icon' => 'plus', 'active' => request()->routeIs('asc.report.create'), 'raised' => true],
            ['label' => 'Mes signalements', 'url' => route('asc.reports.index'), 'icon' => 'file', 'active' => request()->routeIs('asc.reports.*')],
            ['label' => 'Déconnexion', 'url' => route('logout'), 'icon' => 'logout', 'active' => false, 'post' => true],
        ],
        'admin' => [
            ['label' => 'Comptes', 'url' => route('admin.users.index'), 'icon' => 'users', 'active' => request()->routeIs('admin.users.*')],
            ['label' => 'Référentiels', 'url' => route('admin.localities.index'), 'icon' => 'layers', 'active' => request()->routeIs('admin.localities.*') || request()->routeIs('admin.syndromes.*')],
            ['label' => 'Déconnexion', 'url' => route('logout'), 'icon' => 'logout', 'active' => false, 'post' => true],
        ],
        default => [
            ['label' => 'Accueil', 'url' => route('citizen.home'), 'icon' => 'home', 'active' => request()->routeIs('citizen.home')],
            ['label' => 'Prévention', 'url' => route('citizen.feed'), 'icon' => 'megaphone', 'active' => request()->routeIs('citizen.feed')],
            ['label' => 'Signaler', 'url' => route('citizen.report.create'), 'icon' => 'plus', 'active' => request()->routeIs('citizen.report.create'), 'raised' => true],
            ['label' => 'Règles', 'url' => route('citizen.rules'), 'icon' => 'book', 'active' => request()->routeIs('citizen.rules')],
            ['label' => $proLabel, 'url' => $proUrl, 'icon' => 'user', 'active' => false],
        ],
    };

    $roleLabel = match ($role) {
        'superviseur' => 'Espace superviseur',
        'asc' => 'Espace agent de santé',
        'admin' => 'Espace administrateur',
        default => 'Espace citoyen',
    };

    $accountSubtitle = match ($user?->role) {
        'superviseur' => 'Superviseur',
        'asc' => $user?->locality?->name ?? 'Agent de santé',
        'admin' => 'Administrateur',
        default => 'Compte connecté',
    };

    $brandUrl = match ($role) {
        'superviseur' => route('supervisor.dashboard'),
        'asc' => route('asc.report.create'),
        'admin' => route('admin.users.index'),
        default => route('citizen.home'),
    };
@endphp
<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F5F5C">
    <title>@yield('title', 'Sentinelle Santé') · Sentinelle Santé</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/logo-mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-control focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-teal focus:shadow-soft">Aller au contenu</a>

    @include('partials.icons')

    <div class="app-shell">
        @include('partials.sidebar', ['user' => $user, 'role' => $role, 'nav' => $nav, 'roleLabel' => $roleLabel, 'accountSubtitle' => $accountSubtitle, 'brandUrl' => $brandUrl])

        <div class="app-main" id="main-content">
            @yield('content')
        </div>

        @include('partials.bottom-nav', ['role' => $role, 'nav' => $nav])
    </div>

    @include('partials.flash')
    @yield('modals')
    @stack('scripts')
</body>
</html>
