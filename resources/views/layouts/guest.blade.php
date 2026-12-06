<!DOCTYPE html>
<html lang="fr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F5F5C">
    <title>@yield('title', 'Connexion') · Sentinelle Santé</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/logo-mark.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    @include('partials.icons')

    <main class="flex min-h-dvh items-center justify-center p-5 sm:p-8">
        @yield('content')
    </main>

    @include('partials.flash')
    @stack('scripts')
</body>
</html>
