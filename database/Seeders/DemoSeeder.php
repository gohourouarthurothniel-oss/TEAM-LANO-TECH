<?php

namespace Database\Seeders;

use App\Models\{Locality, Syndrome, Report, User};
use App\Services\{AlertDetector, VigilanceClassifier};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    private array $pairRecent = [];

    public function run(): void
    {
        mt_srand(354); // Déterministe : génère toujours exactement les mêmes 350 lignes

        Schema::disableForeignKeyConstraints();
        foreach (['alert_events', 'message_localities', 'alerts', 'reports'] as $table) {
            DB::table($table)->truncate();
        }
        DB::table('messages')->where('title', '<>', 'Gestes barrières essentiels')->delete();
        Schema::enableForeignKeyConstraints();

        // Rattacher le message général à toutes les localités après truncate de message_localities
        $generalMsgId = DB::table('messages')->where('title', 'Gestes barrières essentiels')->value('id');
        if ($generalMsgId) {
            $pivots = Locality::pluck('id')->map(fn ($id) => [
                'message_id'  => $generalMsgId,
                'locality_id' => $id,
            ])->all();
            DB::table('message_localities')->insert($pivots);
        }

        $loc = Locality::pluck('id', 'name');
        $syn = Syndrome::pluck('id', 'code');
        $ascUserId = User::where('email', 'asc@demo.local')->value('id');

        $rows = [];
        $add = function (string $localityName, string $syndromeCode, int $daysAgo) use (&$rows, $loc, $syn, $ascUserId) {
            $rows[] = $this->makeRow($loc[$localityName], $syn[$syndromeCode], $daysAgo, $localityName === 'Yamoussoukro' ? $ascUserId : null);
        };

        // 1. FOYER INJECTÉ (Yamoussoukro × diarrhée aiguë) :
        //    12 cas récents [J-6..J-1] vs 4 cas sur 4 sem. de réf. => M_réf = 1.00, seuil = max(5, 2*1) = 5.00
        foreach ([1, 1, 1, 2, 2, 2, 3, 3, 4, 4, 5, 6] as $d) {
            $add('Yamoussoukro', 'diarrhee_aigue', $d);
        }
        foreach ([9, 14, 20, 30] as $d) {
            $add('Yamoussoukro', 'diarrhee_aigue', $d);
        }

        // 2. PRESQUE-ALERTE (Abobo × fièvre et toux) :
        //    4 cas récents [J-5..J-1] vs 4 cas de réf. => déclenche si le jury baisse min_cases de 5 à 4
        foreach ([1, 2, 3, 5] as $d) {
            $add('Abobo', 'fievre_toux', $d);
        }
        foreach ([10, 17, 24, 31] as $d) {
            $add('Abobo', 'fievre_toux', $d);
        }

        // 3. BRUIT DE FOND : 326 signalements sur 45 jours (total = 16 + 8 + 326 = 350)
        $protected = ['Yamoussoukro|diarrhee_aigue', 'Abobo|fievre_toux'];
        $locWeights = [
            'Cocody'       => 14,
            'Yopougon'     => 18,
            'Abobo'        => 16,
            'Yamoussoukro' => 10,
            'Bouaké'       => 14,
            'Korhogo'      => 9,
            'Daloa'        => 9,
            'San-Pédro'    => 10,
        ];
        $synWeights = [
            'fievre_seule'    => 35,
            'fievre_toux'     => 30,
            'diarrhee_aigue'  => 25,
            'fievre_eruption' => 10,
        ];

        $count = 0;
        while ($count < 326) {
            $l = $this->pick($locWeights);
            $s = $this->pick($synWeights);

            if (in_array("$l|$s", $protected, true)) {
                continue;
            }

            $d = mt_rand(1, 45);
            if ($d <= 7) {
                $key = "$l|$s";
                $this->pairRecent[$key] = ($this->pairRecent[$key] ?? 0);
                if ($this->pairRecent[$key] >= 3) {
                    continue; // Plafonne à 3 cas récents pour éviter toute alerte parasite
                }
                $this->pairRecent[$key]++;
            }

            $add($l, $s, $d);
            $count++;
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            Report::insert($chunk);
        }

        // Déclenchement initial de la détection automatique (P-O4)
        app(AlertDetector::class)->sync();
    }

    private function makeRow(int $locId, int $synId, int $daysAgo, ?int $ascId): array
    {
        $reported = now()->subDays($daysAgo)->toDateString();
        $delay    = mt_rand(0, 3);
        $onset    = now()->subDays($daysAgo + $delay)->toDateString(); // Garantit onset_date <= reported_on
        $ages     = ['0-4', '5-14', '15-49', '15-49', '15-49', '50-64', '65+'];
        $age      = $ages[mt_rand(0, 6)];
        $houses   = [1, 1, 1, 2, 2, 3, 4];
        $house    = $houses[mt_rand(0, 6)];

        $allSigns = array_keys(config('sentinelle.signs', [
            'resp' => [], 'conscience' => [], 'boire' => [],
            'convulsions' => [], 'deshydrat' => [], 'sang' => [],
        ]));
        $signs = array_values(array_filter($allSigns, fn () => mt_rand(1, 100) <= 10));

        if (class_exists(VigilanceClassifier::class)) {
            $level = app(VigilanceClassifier::class)->classify($signs, $house, $age, $delay)['level'];
        } else {
            $level = count($signs) >= 2 ? 'eleve' : (count($signs) === 1 || $house >= 3 || $delay >= 3 ? 'modere' : 'faible');
        }

        $isAsc = mt_rand(1, 100) <= 40;

        return [
            'public_token'     => (string) Str::uuid(),
            'locality_id'      => $locId,
            'syndrome_id'      => $synId,
            'onset_date'       => $onset,
            'reported_on'      => $reported,
            'age_group'        => $age,
            'sex'              => mt_rand(0, 1) ? 'F' : 'M',
            'household_count'  => $house,
            'source'           => $isAsc ? 'asc' : 'citoyen',
            'reporter_user_id' => $isAsc ? $ascUserId : null,
            'severity_signs'   => json_encode($signs),
            'vigilance_level'  => $level,
            'is_demo'          => 1,
            'created_at'       => $reported . ' ' . sprintf('%02d:%02d:00', mt_rand(7, 20), mt_rand(0, 59)),
        ];
    }

    private function pick(array $weights): string
    {
        $rand = mt_rand(1, array_sum($weights));
        foreach ($weights as $key => $weight) {
            $rand -= $weight;
            if ($rand <= 0) {
                return $key;
            }
        }
        return array_key_first($weights);
    }
}