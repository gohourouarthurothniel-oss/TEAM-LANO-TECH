@extends('layouts.guest')

@section('title', 'Page introuvable')

@section('content')
    <div class="w-full max-w-[460px] rounded-card border border-line bg-white p-8 text-center shadow-soft">
        <span class="mx-auto grid size-12 place-items-center rounded-control bg-mint text-teal">
            <x-icon name="search" class="size-6" />
        </span>
        <h1 class="mt-4 text-xl font-semibold">Page introuvable</h1>
        <p class="mt-2 text-sm leading-5 text-muted">
            La page demandée n’existe pas ou a été déplacée.
        </p>
        <a href="{{ route('citizen.home') }}" class="btn btn-primary btn-block mt-6">Retour à l’accueil</a>
    </div>
@endsection
