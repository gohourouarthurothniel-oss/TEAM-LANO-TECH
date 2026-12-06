<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Code de vérification à 6 chiffres pour la connexion professionnelle.
 * Le code en clair n'est jamais stocké en base : seul son hash l'est.
 */
class AuthVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $code,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Sentinelle Santé — Votre code de vérification',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.auth-code',
            with: [
                'name' => $this->user->name,
                'code' => $this->code,
                'expiresInMinutes' => 10,
            ],
        );
    }
}
