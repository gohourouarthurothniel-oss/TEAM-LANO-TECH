<?php

namespace Database\Seeders;

use App\Models\Locality;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Comptes professionnels de démonstration (P-O7).
 *
 * Les comptes sont marqués comme vérifiés (`email_verified_at`) mais restent
 * soumis au code OTP à chaque connexion, conformément au renforcement de
 * sécurité demandé. Aucun compte citoyen n'est créé ici.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $yakroId = Locality::where('name', 'Yamoussoukro')->value('id');
        $bouakeId = Locality::where('name', 'Bouaké')->value('id');

        $users = [
            [
                'name'              => 'Administrateur Sentinelle',
                'email'             => 'admin@sentinelle-sante.ci',
                'password'          => Hash::make('Admin@2026'),
                'role'              => 'admin',
                'locality_id'       => null,
                'email_verified_at' => $now,
            ],
            [
                'name'              => 'Aïcha Koné',
                'email'             => 'superviseur@sentinelle-sante.ci',
                'password'          => Hash::make('Superviseur@2026'),
                'role'              => 'superviseur',
                'locality_id'       => null,
                'email_verified_at' => $now,
            ],
            [
                'name'              => 'Ibrahim Konaté',
                'email'             => 'aicha.kone@sentinelle-sante.ci',
                'password'          => Hash::make('Superviseur@2026'),
                'role'              => 'superviseur',
                'locality_id'       => null,
                'email_verified_at' => $now,
            ],
            [
                'name'              => 'Awa Cissé',
                'email'             => 'asc.yamoussoukro@sentinelle-sante.ci',
                'password'          => Hash::make('Asc@2026'),
                'role'              => 'asc',
                'locality_id'       => $yakroId,
                'email_verified_at' => $now,
            ],
            [
                'name'              => 'Yao Kouassi',
                'email'             => 'asc.bouake@sentinelle-sante.ci',
                'password'          => Hash::make('Asc@2026'),
                'role'              => 'asc',
                'locality_id'       => $bouakeId,
                'email_verified_at' => $now,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                $user + [
                    'is_active'      => 1,
                    'otp_code_hash'  => null,
                    'otp_expires_at' => null,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]
            );
        }

        // Anciens comptes de démonstration retirés du jeu de données.
        User::whereIn('email', [
            'admin@demo.local',
            'superviseur@demo.local',
            'asc@demo.local',
        ])->delete();
    }
}
