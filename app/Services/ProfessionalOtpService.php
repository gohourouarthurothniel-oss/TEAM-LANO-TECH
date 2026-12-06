<?php

namespace App\Services;

use App\Mail\AuthVerificationCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Génération, envoi et cycle de vie des codes OTP professionnels.
 *
 * Le code en clair n'est jamais stocké en base. En mode démonstration
 * (`MAIL_MAILER=log`), il est mis en cache 10 minutes pour pouvoir être
 * affiché sur la page de vérification et rempli automatiquement.
 */
class ProfessionalOtpService
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_MAX = 3;

    public const RESEND_DECAY_SECONDS = 600;

    public function issue(User $user): string
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'otp_code_hash'  => Hash::make($code),
            'otp_expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ])->save();

        if ($this->isOfflineDemo()) {
            Cache::put($this->demoCacheKey($user), $code, now()->addMinutes(self::TTL_MINUTES));
        }

        return $code;
    }

    public function send(User $user, string $code): bool
    {
        // Les comptes de démonstration utilisent des adresses fictives
        // @sentinelle-sante.ci. En local, on évite un envoi SMTP vers une
        // boîte inexistante : le code reste affiché sur la page de vérification.
        if (
            app()->environment('local')
            && config('mail.default') !== 'log'
            && str_ends_with($user->email, '@sentinelle-sante.ci')
        ) {
            Log::info('Code OTP de démonstration non envoyé par SMTP (adresse fictive).', [
                'user_id' => $user->id,
            ]);

            return true;
        }

        try {
            Mail::to($user->email)->send(new AuthVerificationCodeMail($user, $code));

            return true;
        } catch (\Throwable $exception) {
            Log::error('Échec de l’envoi du code de vérification professionnel.', [
                'user_id' => $user->id,
                'error'   => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function hasValidOtp(User $user): bool
    {
        return (bool) $user->otp_code_hash
            && $user->otp_expires_at !== null
            && now()->lessThanOrEqualTo($user->otp_expires_at);
    }

    public function isOfflineDemo(): bool
    {
        // En local, le code reste affiché pour la démonstration, même quand
        // l'envoi SMTP réel est activé. En production, seul le mode log
        // (déconseillé) afficherait un code.
        return config('mail.default') === 'log' || app()->environment('local');
    }

    public function demoCode(User $user): ?string
    {
        if (!$this->isOfflineDemo()) {
            return null;
        }

        $code = Cache::get($this->demoCacheKey($user));

        return is_string($code) ? $code : null;
    }

    public function clear(User $user): void
    {
        $user->forceFill([
            'otp_code_hash'  => null,
            'otp_expires_at' => null,
        ])->save();

        Cache::forget($this->demoCacheKey($user));
    }

    private function demoCacheKey(User $user): string
    {
        return 'sentinelle.demo-otp.' . $user->id;
    }
}
