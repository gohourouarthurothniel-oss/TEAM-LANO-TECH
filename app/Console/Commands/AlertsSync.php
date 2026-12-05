<?php

namespace App\Console\Commands;

use App\Services\AlertDetector;
use Illuminate\Console\Command;

class AlertsSync extends Command
{
    protected $signature = 'alerts:sync';
    protected $description = 'Recalcule et synchronise les alertes épidémiologiques selon la règle P-O4';

    public function handle(AlertDetector $detector): int
    {
        $detector->sync();
        $this->info('Synchronisation des alertes terminée.');

        return self::SUCCESS;
    }
}