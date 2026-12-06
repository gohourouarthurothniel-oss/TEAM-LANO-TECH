@extends('layouts.guest')

@section('title', 'Vérification de sécurité')

@section('content')
    <div class="w-full max-w-[520px] overflow-hidden rounded-[28px] border border-line bg-white shadow-float">
        <div class="p-6 sm:p-8">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('login') }}" class="back-btn" aria-label="Revenir à la connexion">
                    <x-icon name="arrow-left" class="size-5" />
                </a>
                <img
                    src="{{ asset('images/brand/logo-dark.svg') }}"
                    alt="Sentinelle Santé"
                    class="h-9 w-auto"
                    width="950"
                    height="330"
                >
                <a href="{{ route('login') }}" class="hidden text-xs font-semibold text-muted transition-colors hover:text-teal sm:inline-flex">
                    Autre compte
                </a>
            </div>

            <div class="mt-6">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-mint px-3 py-1.5 text-[10px] font-bold uppercase tracking-widest text-teal">
                    <x-icon name="shield" class="size-3" />
                    Vérification en deux étapes
                </span>
                <h1 class="mt-3 text-[26px] font-semibold leading-8 tracking-[-0.02em]">Vérification de sécurité</h1>
                <p class="mt-1.5 text-sm leading-5 text-muted">
                    Un code à 6 chiffres a été envoyé à
                    <strong class="font-semibold text-teal-ink">{{ $email }}</strong>.
                    Il est valable {{ $expiresInMinutes }} minutes.
                </p>
            </div>

            @if (session('otp_mail_warning'))
                <div class="mt-4 rounded-2xl border border-orange/25 bg-orange-tint p-4 text-sm leading-6 text-orange-ink" role="alert">
                    {{ session('otp_mail_warning') }}
                </div>
            @endif

            @if (session('status'))
                <div class="mt-4 rounded-2xl border border-teal/20 bg-mint-soft p-4 text-sm leading-6 text-teal-ink" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="error-summary mt-4" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form id="otpForm" method="POST" action="{{ route('login.verify.submit') }}" class="mt-5 space-y-3">
                @csrf

                <div class="field">
                    <label for="otpCode" class="field-label">Code de vérification</label>
                    <input
                        id="otpCode"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        autocomplete="one-time-code"
                        class="input text-center text-2xl font-semibold tracking-[0.4em] @error('code') border-danger-line @enderror"
                        value="{{ old('code') }}"
                        placeholder="000000"
                        required
                        autofocus
                        aria-describedby="otp-help"
                        @error('code') aria-invalid="true" @enderror
                    >
                    <p id="otp-help" class="helper">6 chiffres, valable {{ $expiresInMinutes }} minutes. Ne partagez jamais ce code.</p>
                    <x-error name="code" />
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Vérifier et accéder à mon espace
                    <x-icon name="arrow-right" />
                </button>
            </form>

            <form method="POST" action="{{ route('login.verify.resend') }}" class="mt-3">
                @csrf
                <button type="submit" class="btn btn-outline btn-block">
                    <x-icon name="refresh" class="size-4" />
                    Renvoyer un nouveau code
                </button>
            </form>

            @if ($demoCode)
                <div class="mt-4 rounded-2xl border border-orange/30 bg-orange-tint p-4">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-orange-ink">Mode démonstration — code OTP</p>
                    <p class="mt-1 text-sm leading-6 text-orange-ink">
                        Code de vérification :
                        <strong class="font-mono text-lg tracking-[0.18em]">{{ $demoCode }}</strong>
                    </p>
                    <p class="mt-1 text-xs leading-5 text-orange-ink/80">Affiché uniquement en environnement local.</p>
                    <button
                        type="button"
                        class="btn btn-outline btn-sm mt-2"
                        data-fill-otp="{{ $demoCode }}"
                    >
                        Remplir automatiquement
                    </button>
                </div>
            @endif

            <p class="mt-4 text-center text-xs leading-5 text-muted">
                Un membre de l’équipe Sentinelle Santé ne vous demandera jamais ce code.
            </p>
            <p class="mt-2 text-center text-xs">
                <a href="{{ route('login') }}" class="font-semibold text-teal hover:text-teal-dark">Utiliser un autre compte</a>
            </p>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelector('[data-fill-otp]')?.addEventListener('click', (event) => {
            const input = document.getElementById('otpCode');
            if (!input) return;
            input.value = event.currentTarget.dataset.fillOtp || '';
            input.focus();
        });
    </script>
@endpush
