<?php

namespace Database\Seeders;

use App\Models\Locality;
use App\Models\Report;
use App\Models\Syndrome;
use App\Models\User;
use App\Services\AlertDetector;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Jeu de données de démonstration P-O8.
 *
 * Contraintes respectées :
 *  - >= 320 signalements fictifs répartis sur J-45 .. J-1 ;
 *  - au moins 8 localités et les 4 syndromes surveillés ;
 *  - bruit de fond de 1 à 2 cas/semaine par couple localité x syndrome
 *    sur la période de référence J-35 .. J-8 ;
 *  - foyer injecté à Yamoussoukro (fièvre avec éruption) avec 9 cas
 *    sur J-7 .. J-1, ce qui déclenche la règle P-O4 avec les paramètres
 *    par défaut (>= 5 cas et >= 2 x moyenne de référence) ;
 *  - exécution de AlertDetector::sync() à la fin pour que l'alerte soit
 *    immédiatement visible en statut « en attente » (detectee) ;
 *  - script idempotent : les tables de démonstration sont nettoyées avant
 *    d'être re-remplies ; relançable avec `php artisan db:seed`.
 */
class DemoSeeder extends Seeder
{
    private const OUTBREAK_LOCALITY = 'Yamoussoukro';

    private const OUTBREAK_SYNDROME = 'fievre_eruption';

    private const BASE_MESSAGE_TITLE = 'Gestes barrières essentiels';

    public function run(): void
    {
        mt_srand(354);

        Schema::disableForeignKeyConstraints();
        foreach (['alert_events', 'message_localities', 'alerts', 'reports'] as $table) {
            DB::table($table)->truncate();
        }
        DB::table('messages')->where('title', '<>', self::BASE_MESSAGE_TITLE)->delete();
        Schema::enableForeignKeyConstraints();

        $this->restoreBaseMessageLocalities();

        $loc = Locality::pluck('id', 'name');
        $syn = Syndrome::pluck('id', 'code');

        $ascYamoussoukro = User::where('email', 'asc.yamoussoukro@sentinelle-sante.ci')->value('id');
        $ascBouake = User::where('email', 'asc.bouake@sentinelle-sante.ci')->value('id');

        $rows = [];
        $sequence = 0;

        $add = function (string $localityName, string $syndromeCode, int $daysAgo, string $level) use (
            &$rows,
            &$sequence,
            $loc,
            $syn,
            $ascYamoussoukro,
            $ascBouake
        ): void {
            $reporterId = match ($localityName) {
                self::OUTBREAK_LOCALITY => $ascYamoussoukro,
                'Bouaké'               => $ascBouake,
                default                => null,
            };

            $rows[] = $this->makeRow(
                (int) $loc[$localityName],
                (int) $syn[$syndromeCode],
                $daysAgo,
                $level,
                $reporterId,
                $sequence++
            );
        };

        $pairIndex = 0;

        foreach ($loc as $localityName => $localityId) {
            foreach ($syn as $syndromeCode => $syndromeId) {
                $isOutbreakPair = $localityName === self::OUTBREAK_LOCALITY
                    && $syndromeCode === self::OUTBREAK_SYNDROME;

                if ($isOutbreakPair) {
                    $pairIndex++;
                    continue;
                }

                // Bruit de fond de référence : 1 à 2 cas par semaine sur J-35 .. J-8.
                $weeklyCases = ($pairIndex % 3 === 0) ? 2 : 1;
                for ($week = 0; $week < 4; $week++) {
                    for ($case = 0; $case < $weeklyCases; $case++) {
                        $daysAgo = 8 + ($week * 7) + ($case * 3);
                        $add((string) $localityName, (string) $syndromeCode, $daysAgo, 'modere');
                    }
                }

                // Activité récente de fond volontairement sous le seuil de 5 cas.
                if ($pairIndex % 2 === 0) {
                    $add((string) $localityName, (string) $syndromeCode, 1 + ($pairIndex % 7), 'faible');
                }

                // Historique ancien J-45 .. J-36 pour le volume et la crédibilité.
                for ($case = 0; $case < 5; $case++) {
                    $daysAgo = 36 + (($pairIndex + ($case * 2)) % 10);
                    $add((string) $localityName, (string) $syndromeCode, $daysAgo, 'faible');
                }

                $pairIndex++;
            }
        }

        // Foyer déclencheur : Yamoussoukro x fièvre avec éruption.
        // Référence : 1 cas/semaine sur J-35 .. J-8 => moyenne = 1,0 cas/semaine,
        // seuil = max(5 ; 2 x 1,0) = 5.
        foreach ([8, 15, 22, 29] as $daysAgo) {
            $add(self::OUTBREAK_LOCALITY, self::OUTBREAK_SYNDROME, $daysAgo, 'modere');
        }

        // 9 cas récents sur J-7 .. J-1 : la règle P-O4 se déclenche.
        foreach ([1, 1, 2, 2, 3, 4, 5, 6, 7] as $daysAgo) {
            $add(self::OUTBREAK_LOCALITY, self::OUTBREAK_SYNDROME, $daysAgo, 'eleve');
        }

        // Historique ancien du foyer.
        foreach ([36, 38, 40, 42, 44] as $daysAgo) {
            $add(self::OUTBREAK_LOCALITY, self::OUTBREAK_SYNDROME, $daysAgo, 'faible');
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            Report::insert($chunk);
        }

        // Le syndrome principal reste dans `reports.syndrome_id` ; la table
        // pivot conserve l'ensemble des syndromes (ici un seul par ligne P-O8).
        Report::where('is_demo', 1)->each(function (Report $report) {
            $report->syndromes()->sync([$report->syndrome_id]);
        });

        app(AlertDetector::class)->sync();

        $this->command?->info(sprintf(
            'P-O8 : %d signalements générés sur 8 localités, alerte Yamoussoukro / %s en attente.',
            count($rows),
            'fièvre avec éruption'
        ));
    }

    /**
     * Le seeder de base crée le message général avant ce seeder. Comme les
     * pivots de ciblage sont tronqués pour l'idempotence, on les restaure.
     */
    private function restoreBaseMessageLocalities(): void
    {
        $messageId = DB::table('messages')
            ->where('title', self::BASE_MESSAGE_TITLE)
            ->value('id');

        if (!$messageId) {
            return;
        }

        $pivots = Locality::pluck('id')->map(fn ($id) => [
            'message_id'  => $messageId,
            'locality_id' => $id,
        ])->all();

        if ($pivots !== []) {
            DB::table('message_localities')->insertOrIgnore($pivots);
        }
    }

    private function makeRow(
        int $localityId,
        int $syndromeId,
        int $daysAgo,
        string $level,
        ?int $reporterId,
        int $sequence
    ): array {
        $reportedOn = now()->subDays($daysAgo)->toDateString();
        $onsetDate = now()->subDays($daysAgo + ($sequence % 3))->toDateString();

        $ages = ['0-4', '5-14', '15-49', '15-49', '15-49', '50-64', '65+'];
        $households = [1, 1, 1, 2, 2, 3, 4];

        $signs = match ($level) {
            'eleve'  => ['resp', 'deshydrat'],
            'modere' => $sequence % 2 === 0 ? ['deshydrat'] : [],
            default  => [],
        };

        return [
            'public_token'     => (string) Str::uuid(),
            'locality_id'      => $localityId,
            'syndrome_id'      => $syndromeId,
            'onset_date'       => $onsetDate,
            'reported_on'      => $reportedOn,
            'age_group'        => $ages[$sequence % count($ages)],
            'sex'              => $sequence % 2 === 0 ? 'F' : 'M',
            'household_count'  => $households[$sequence % count($households)],
            'source'           => $reporterId ? 'asc' : 'citoyen',
            'reporter_user_id' => $reporterId,
            'severity_signs'   => json_encode($signs),
            'vigilance_level'  => $level,
            'is_demo'          => 1,
            'created_at'       => $reportedOn . ' ' . sprintf('%02d:%02d:00', 7 + ($sequence % 14), ($sequence * 7) % 60),
        ];
    }
}
