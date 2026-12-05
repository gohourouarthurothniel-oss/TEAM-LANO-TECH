<?php

namespace Database\Seeders;

use App\Models\Alert;
use App\Models\AlertEvent;
use App\Models\Locality;
use App\Models\Report;
use App\Models\Syndrome;
use App\Models\User;
use App\Services\AlertDetector;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    private array $pairRecent = [];

    public function run(): void
    {
        mt_srand(354);

        Schema::disableForeignKeyConstraints();
        foreach (['alert_events', 'message_localities', 'alerts', 'reports'] as $table) {
            DB::table($table)->truncate();
        }
        DB::table('messages')->where('title', '<>', 'Gestes barrières essentiels')->delete();
        Schema::enableForeignKeyConstraints();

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
        $add = function (string $localityName, string $syndromeCode, int $daysAgo, ?string $level = null) use (&$rows, $loc, $syn, $ascUserId) {
            $rows[] = $this->makeRow(
                $loc[$localityName],
                $syn[$syndromeCode],
                $daysAgo,
                $localityName === 'Yamoussoukro' ? $ascUserId : null,
                $level
            );
        };

        // Foyer injecté : Yamoussoukro x diarrhée aiguë
        foreach ([1, 1, 1, 2, 2, 2, 3, 3, 4, 4, 5, 6] as $d) {
            $add('Yamoussoukro', 'diarrhee_aigue', $d, 'eleve');
        }
        foreach ([9, 14, 20, 30] as $d) {
            $add('Yamoussoukro', 'diarrhee_aigue', $d, 'eleve');
        }

        // Second foyer : Abobo x fièvre et toux, laissé en attente de décision.
        foreach ([1, 2, 3, 4, 5] as $d) {
            $add('Abobo', 'fievre_toux', $d, 'modere');
        }
        foreach ([10, 17, 24, 31] as $d) {
            $add('Abobo', 'fievre_toux', $d, 'modere');
        }

        // Bruit de fond : 325 signalements supplémentaires sur J-1..J-45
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
        while ($count < 325) {
            $l = $this->pick($locWeights);
            $s = $this->pick($synWeights);

            if (in_array("$l|$s", $protected, true)) {
                continue;
            }

            $d = mt_rand(1, 45);
            if ($d <= 7) {
                $key = "$l|$s";
                $this->pairRecent[$key] = $this->pairRecent[$key] ?? 0;
                if ($this->pairRecent[$key] >= 3) {
                    continue;
                }
                $this->pairRecent[$key]++;
            }

            $add($l, $s, $d);
            $count++;
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            Report::insert($chunk);
        }

        app(AlertDetector::class)->sync();

        // Le foyer de Yamoussoukro est validé pour montrer une alerte rouge
        // sur la carte ; Abobo reste en attente pour la démonstration P-O5.
        $supervisor = User::where('email', 'superviseur@demo.local')->first();
        $validated = Alert::where('locality_id', $loc['Yamoussoukro'])
            ->where('syndrome_id', $syn['diarrhee_aigue'])
            ->first();

        if ($supervisor && $validated) {
            $validated->update([
                'status' => 'validee',
                'decided_by' => $supervisor->id,
                'decided_at' => now()->subHours(6),
            ]);

            AlertEvent::create([
                'alert_id' => $validated->id,
                'user_id' => $supervisor->id,
                'from_status' => 'detectee',
                'to_status' => 'validee',
                'comment' => 'Foyer confirmé par le superviseur pour la démonstration.',
                'snapshot' => [
                    'recent_cases' => $validated->recent_cases,
                    'ref_mean' => $validated->ref_mean,
                    'threshold' => $validated->threshold,
                ],
            ]);
        }
    }

    private function makeRow(int $locId, int $synId, int $daysAgo, ?int $ascId, ?string $level = null): array
    {
        $reported = now()->subDays($daysAgo)->toDateString();
        $delay = mt_rand(0, 3);
        $onset = now()->subDays($daysAgo + $delay)->toDateString();
        $ages = ['0-4', '5-14', '15-49', '15-49', '15-49', '50-64', '65+'];
        $age = $ages[mt_rand(0, 6)];
        $houses = [1, 1, 1, 2, 2, 3, 4];
        $house = $houses[mt_rand(0, 6)];

        $allSigns = array_keys(config('sentinelle.signs', []));
        $signs = $level === 'faible'
            ? []
            : array_values(array_filter($allSigns, fn () => mt_rand(1, 100) <= 10));

        // Le bruit de fond reste en vigilance faible ; les foyers injectés
        // portent les niveaux élevés ou modérés utiles à la démonstration.
        $level = $level ?: 'faible';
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
            'reporter_user_id' => $isAsc ? $ascId : null,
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