<?php

namespace Database\Seeders;

use App\Models\Locality;
use App\Models\Message;
use App\Models\Setting;
use App\Models\Syndrome;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $localities = [
            ['name' => 'Cocody',       'district' => 'Abidjan',        'latitude' => 5.348400, 'longitude' => -3.986600],
            ['name' => 'Yopougon',     'district' => 'Abidjan',        'latitude' => 5.334700, 'longitude' => -4.072800],
            ['name' => 'Abobo',        'district' => 'Abidjan',        'latitude' => 5.416100, 'longitude' => -4.015900],
            ['name' => 'Yamoussoukro', 'district' => 'Lacs',           'latitude' => 6.827600, 'longitude' => -5.289300],
            ['name' => 'Bouaké',       'district' => 'Gbêkê',          'latitude' => 7.693900, 'longitude' => -5.030300],
            ['name' => 'Korhogo',      'district' => 'Poro',           'latitude' => 9.458000, 'longitude' => -5.629600],
            ['name' => 'Daloa',        'district' => 'Haut-Sassandra', 'latitude' => 6.877400, 'longitude' => -6.450200],
            ['name' => 'San-Pédro',    'district' => 'San-Pédro',      'latitude' => 4.748500, 'longitude' => -6.636300],
        ];

        foreach ($localities as $loc) {
            Locality::updateOrCreate(
                ['name' => $loc['name']],
                $loc + ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $syndromes = [
            ['code' => 'fievre_eruption', 'label' => 'Fièvre avec éruption'],
            ['code' => 'fievre_toux',     'label' => 'Fièvre et toux'],
            ['code' => 'diarrhee_aigue',  'label' => 'Diarrhée aiguë'],
            ['code' => 'fievre_seule',    'label' => 'Fièvre seule'],
        ];

        foreach ($syndromes as $syn) {
            Syndrome::updateOrCreate(
                ['code' => $syn['code']],
                $syn + ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $defaults = [
            'min_cases'   => '5',
            'multiplier'  => '2.0',
            'window_days' => '7',
            'ref_weeks'   => '4',
        ];

        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'updated_by' => null, 'updated_at' => $now]
            );
        }

        $yakroId = Locality::where('name', 'Yamoussoukro')->value('id');

        $users = [
            [
                'name'        => 'Kouassi Yao (ASC Yamoussoukro)',
                'email'       => 'asc@demo.local',
                'password'    => Hash::make('Demo2026!'),
                'role'        => 'asc',
                'locality_id' => $yakroId,
            ],
            [
                'name'        => 'Dr. Konan Aya (Superviseur District)',
                'email'       => 'superviseur@demo.local',
                'password'    => Hash::make('Demo2026!'),
                'role'        => 'superviseur',
                'locality_id' => null,
            ],
            [
                'name'        => 'Administrateur Système',
                'email'       => 'admin@demo.local',
                'password'    => Hash::make('Demo2026!'),
                'role'        => 'admin',
                'locality_id' => null,
            ],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(
                ['email' => $u['email']],
                $u + ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $superviseurId = User::where('email', 'superviseur@demo.local')->value('id');

        $message = Message::firstOrCreate(
            ['title' => 'Gestes barrières essentiels'],
            [
                'body'         => "Lavez-vous régulièrement les mains à l'eau et au savon, buvez de l'eau potable et consultez rapidement un centre de santé en cas de fièvre persistante ou de diarrhée aiguë. Cet outil ne pose pas de diagnostic.",
                'syndrome_id'  => null,
                'alert_id'     => null,
                'author_id'    => $superviseurId,
                'is_published' => 1,
                'published_at' => $now->copy()->subDays(2),
            ]
        );

        $message->localities()->syncWithoutDetaching(Locality::pluck('id')->all());
    }
}