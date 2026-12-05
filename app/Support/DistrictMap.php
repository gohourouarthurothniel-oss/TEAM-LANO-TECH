<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Correspondances entre les localités suivies et les 14 districts
 * administratifs de Côte d'Ivoire utilisés par la carte choroplèthe.
 */
class DistrictMap
{
    /**
     * Libellés officiels des districts, dans l'ordre de la carte.
     */
    public const DISTRICTS = [
        'Abidjan',
        'Bas-Sassandra',
        'Comoé',
        'Denguélé',
        'Gôh-Djiboua',
        'Lacs',
        'Lagunes',
        'Montagnes',
        'Sassandra-Marahoué',
        'Savanes',
        'Vallée du Bandama',
        'Woroba',
        'Yamoussoukro',
        'Zanzan',
    ];

    /**
     * Localités présentes dans la base de démonstration.
     * Les clés sont normalisées à la lecture : accents et casse sont ignorés.
     */
    private const LOCALITY_DISTRICTS = [
        'Abobo'        => 'Abidjan',
        'Cocody'       => 'Abidjan',
        'Yopougon'     => 'Abidjan',
        'Yamoussoukro' => 'Yamoussoukro',
        'Bouaké'       => 'Vallée du Bandama',
        'Korhogo'      => 'Savanes',
        'Daloa'        => 'Sassandra-Marahoué',
        'San-Pédro'    => 'Bas-Sassandra',
        'Man'          => 'Montagnes',
        'Abengourou'   => 'Comoé',
    ];

    /**
     * Repli sur la circonscription sanitaire / région stockée dans
     * `localities.district` lorsque le nom de la localité n'est pas connu.
     */
    private const FALLBACK_DISTRICTS = [
        'Abidjan'           => 'Abidjan',
        'Lacs'              => 'Lacs',
        'Gbêkê'             => 'Vallée du Bandama',
        'Vallée du Bandama' => 'Vallée du Bandama',
        'Poro'              => 'Savanes',
        'Savanes'           => 'Savanes',
        'Haut-Sassandra'    => 'Sassandra-Marahoué',
        'Sassandra-Marahoué' => 'Sassandra-Marahoué',
        'San-Pédro'         => 'Bas-Sassandra',
        'Bas-Sassandra'     => 'Bas-Sassandra',
        'Montagnes'         => 'Montagnes',
        'Indénié-Djuablin'  => 'Comoé',
        'Comoé'             => 'Comoé',
        'Denguélé'          => 'Denguélé',
        'Gôh-Djiboua'       => 'Gôh-Djiboua',
        'Lagunes'           => 'Lagunes',
        'Woroba'            => 'Woroba',
        'Zanzan'            => 'Zanzan',
    ];

    /**
     * Villes principales affichées comme points de repère sur la carte.
     * Les coordonnées sont remplacées par celles de la base lorsqu'elles existent.
     */
    public const CITIES = [
        ['name' => 'Korhogo',    'latitude' => 9.4578,  'longitude' => -5.6294],
        ['name' => 'Bouaké',     'latitude' => 7.6906,  'longitude' => -5.0303],
        ['name' => 'Daloa',      'latitude' => 6.8774,  'longitude' => -6.4502],
        ['name' => 'Man',        'latitude' => 7.4125,  'longitude' => -7.5536],
        ['name' => 'San-Pédro',  'latitude' => 4.7485,  'longitude' => -6.6363],
        ['name' => 'Abengourou', 'latitude' => 6.7297,  'longitude' => -3.4964],
    ];

    /**
     * @return string[]
     */
    public static function labels(): array
    {
        return self::DISTRICTS;
    }

    public static function forLocality(string $name, ?string $fallback = null): ?string
    {
        $normalized = self::normalize($name);

        foreach (self::LOCALITY_DISTRICTS as $locality => $district) {
            if (self::normalize($locality) === $normalized) {
                return $district;
            }
        }

        if ($fallback !== null && $fallback !== '') {
            $normalizedFallback = self::normalize($fallback);

            foreach (self::FALLBACK_DISTRICTS as $source => $district) {
                if (self::normalize($source) === $normalizedFallback) {
                    return $district;
                }
            }
        }

        return null;
    }

    /**
     * Villes de repère, avec les coordonnées de la base quand elles existent.
     *
     * @param  iterable<int, object{name: string, latitude: float|string|null, longitude: float|string|null}>  $localities
     * @return array<int, array{name: string, latitude: float, longitude: float}>
     */
    public static function cities(iterable $localities): array
    {
        $fromDatabase = [];

        foreach ($localities as $locality) {
            $fromDatabase[self::normalize($locality->name)] = [
                'name' => $locality->name,
                'latitude' => (float) $locality->latitude,
                'longitude' => (float) $locality->longitude,
            ];
        }

        return array_map(function (array $city) use ($fromDatabase) {
            return $fromDatabase[self::normalize($city['name'])] ?? $city;
        }, self::CITIES);
    }

    public static function normalize(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))) ?? '');
    }
}
