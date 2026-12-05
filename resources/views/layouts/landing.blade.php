<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0284C7">
    <meta name="color-scheme" content="light">
    <meta
        name="description"
        content="Sentinelle Santé : surveillance épidémiologique communautaire en Côte d'Ivoire. Signalez anonymement des symptômes et consultez les alertes validées de votre localité."
    >
    <title>@yield('title', 'Sentinelle Santé — Veille sanitaire communautaire')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/logo-mark.svg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite('resources/css/app.css')
    <script src="{{ asset('static/js/audio-reader.js') }}" defer></script>
    @stack('head')
</head>
<body class="landing-body bg-white text-slate-900 antialiased">
    @include('partials.icons')

    @yield('content')

    @include('partials.page-audio-button')

    @stack('scripts')
</body>
</html>
