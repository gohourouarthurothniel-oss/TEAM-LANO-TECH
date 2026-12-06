<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Ngrok / proxy HTTPS : force les URLs (asset, @vite) en https
        // quand la requête vient d'un tunnel TLS (ngrok termine le TLS
        // et transmet en http local, d'où le contenu mixte bloqué).
        if (request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }
    }
}
