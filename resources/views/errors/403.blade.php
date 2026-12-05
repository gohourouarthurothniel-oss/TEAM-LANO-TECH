@extends('layouts.guest')

@section('title', 'Accès refusé')

@section('content')
    <div class="w-full max-w-[460px] rounded-card border border-line bg-white p-8 text-center shadow-soft">
        <span class="mx-auto grid size-12 place-items-center rounded-control bg-danger-tint text-danger">
            <x-icon name="lock" class="size-6" />
        </span>
        <h1 class="mt-4 text-xl font-semibold">Accès refusé</h1>
        <p class="mt-2 text-sm leading-5 text-muted">
            Votre compte n’a pas les droits nécessaires pour consulter cette page.
        </p>
        <a href="{{ route('citizen.home') }}" class="btn btn-primary btn-block mt-6">Retour à l’accueil</a>
        @auth
            <form method="POST" action="{{ route('logout') }}" class="mt-2">
                @csrf
                <button type="submit" class="btn btn-outline btn-block">Se déconnecter</button>
            </form>
        @endauth
    </div>
@endsection
