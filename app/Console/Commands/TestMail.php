<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestMail extends Command
{
    protected $signature = 'sentinelle:test-mail {email : Adresse e-mail destinataire}';

    protected $description = 'Envoie un e-mail de test avec la configuration MAIL active';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        $mailer = (string) config('mail.default');

        try {
            Mail::raw(
                "Ceci est un e-mail de test de Sentinelle Santé.\n\n"
                . "Si vous le recevez, la configuration d’envoi réel fonctionne.\n"
                . "Mailer utilisé : {$mailer}.",
                function ($message) use ($email) {
                    $message->to($email)->subject('Sentinelle Santé — Test de configuration e-mail');
                }
            );
        } catch (\Throwable $exception) {
            $this->error('Échec de l’envoi : ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info("E-mail de test traité par le mailer « {$mailer} » pour {$email}.");

        if ($mailer === 'log') {
            $this->warn('Mode démonstration : le message est écrit dans storage/logs/laravel.log, aucun envoi réel.');
        }

        return self::SUCCESS;
    }
}
