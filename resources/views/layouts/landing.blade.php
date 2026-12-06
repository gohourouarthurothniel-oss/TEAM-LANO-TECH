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

    @vite('resources/css/app.css')
    @stack('head')
</head>
<body class="landing-body bg-white text-slate-900 antialiased">
    @include('partials.icons')

    @yield('content')


    @stack('scripts')
</body>
</html>
