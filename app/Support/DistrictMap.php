<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Correspondances entre les localités suivies et les 14 districts
 * administratifs de Côte d'Ivoire utilisés par la carte choroplèthe.
 *
 * La résolution est volontairement dynamique :
 *  1. nom exact d'un district (ex. Yamoussoukro) ;
 *  2. catalogue officiel `config/civ_localities.php` (localité -> région) ;
 *  3. région stockée dans `localities.district` ;
 *  4. secours géométrique Point-in-Polygon sur le GeoJSON local.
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
     * Correspondance région / circonscription sanitaire -> district officiel.
     */
    private const REGION_DISTRICTS = [
        'Abidjan'            => 'Abidjan',
        'Lacs'               => 'Lacs',
        'Gbêkê'              => 'Vallée du Bandama',
        'Hambol'             => 'Vallée du Bandama',
        'Vallée du Bandama'  => 'Vallée du Bandama',
        'Poro'               => 'Savanes',
        'Tchologo'           => 'Savanes',
        'Bagoué'             => 'Savanes',
        'Savanes'            => 'Savanes',
        'Haut-Sassandra'     => 'Sassandra-Marahoué',
        'Marahoué'           => 'Sassandra-Marahoué',
        'Sassandra-Marahoué' => 'Sassandra-Marahoué',
        'San-Pédro'          => 'Bas-Sassandra',
        'Nawa'               => 'Bas-Sassandra',
        'Gbôklé'             => 'Bas-Sassandra',
        'Bas-Sassandra'      => 'Bas-Sassandra',
        'Montagnes'          => 'Montagnes',
        'Indénié-Djuablin'   => 'Comoé',
        'Sud-Comoé'          => 'Comoé',
        'Comoé'              => 'Comoé',
        'Denguélé'           => 'Denguélé',
        'Kabadougou'         => 'Denguélé',
        'Gôh-Djiboua'        => 'Gôh-Djiboua',
        'Lagunes'            => 'Lagunes',
        'Agnéby-Tiassa'      => 'Lagunes',
        'La Mé'              => 'Lagunes',
        'Grands-Ponts'       => 'Lagunes',
        'Woroba'             => 'Woroba',
        'Worodougou'         => 'Woroba',
        'Béré'               => 'Woroba',
        'Zanzan'             => 'Zanzan',
        'Gontougo'           => 'Zanzan',
        'Bounkani'           => 'Zanzan',
        'Yamoussoukro'       => 'Yamoussoukro',
    ];

    /**
     * Noms `shapeName` du GeoJSON -> libellés officiels.
     */
    private const GEOJSON_ALIASES = [
        'bas sassandra'                     => 'Bas-Sassandra',
        'comoe'                             => 'Comoé',
        'denguele'                          => 'Denguélé',
        'district autonome d abidjan'       => 'Abidjan',
        'district autonome de yamoussoukro' => 'Yamoussoukro',
        'goh djiboua'                       => 'Gôh-Djiboua',
        'lacs'                              => 'Lacs',
        'lagunes'                           => 'Lagunes',
        'montagnes'                         => 'Montagnes',
        'sassandra marahoue'                => 'Sassandra-Marahoué',
        'savanes'                           => 'Savanes',
        'valle du bandama'                  => 'Vallée du Bandama',
        'woroba'                            => 'Woroba',
        'zanzan'                            => 'Zanzan',
    ];

    /** @var array<int, array{name: string, district: string}>|null */
    private static ?array $catalog = null;

    /** @var array<int, array<string, mixed>>|null */
    private static ?array $geoFeatures = null;

    /**
     * @return string[]
     */
    public static function labels(): array
    {
        return self::DISTRICTS;
    }

    /**
     * Résout le district d'une localité par son nom, sa région ou ses coordonnées.
     */
    public static function resolve(
        string $name,
        ?string $region = null,
        ?float $latitude = null,
        ?float $longitude = null
    ): ?string {
        return self::forLocality($name, $region)
            ?? self::districtForCoordinates($latitude, $longitude);
    }

    public static function forLocality(string $name, ?string $fallback = null): ?string
    {
        $normalized = self::normalize($name);

        // 1. Un nom de localité qui est aussi le nom exact d'un district
        //    (cas de Yamoussoukro, Abidjan, etc.).
        foreach (self::DISTRICTS as $district) {
            if (self::normalize($district) === $normalized) {
                return $district;
            }
        }

        // 2. Catalogue officiel localité -> région.
        foreach (self::catalog() as $entry) {
            if (self::normalize($entry['name']) === $normalized) {
                $district = self::districtFromRegion($entry['district']);
                if ($district !== null) {
                    return $district;
                }
            }
        }

        // 3. Le nom peut lui-même être une région.
        $fromName = self::districtFromRegion($name);
        if ($fromName !== null) {
            return $fromName;
        }

        // 4. Repli sur la région stockée dans localities.district.
        if ($fallback !== null && $fallback !== '') {
            return self::districtFromRegion($fallback);
        }

        return null;
    }

    /**
     * Secours géométrique : Point-in-Polygon sur le GeoJSON local.
     */
    public static function districtForCoordinates(?float $latitude, ?float $longitude): ?string
    {
        if ($latitude === null || $longitude === null) {
            return null;
        }

        foreach (self::geoFeatures() as $feature) {
            $type = $feature['geometry']['type'] ?? null;
            $coordinates = $feature['geometry']['coordinates'] ?? null;

            if (!is_array($coordinates)) {
                continue;
            }

            $polygons = $type === 'Polygon' ? [$coordinates] : ($type === 'MultiPolygon' ? $coordinates : []);

            foreach ($polygons as $polygon) {
                if (self::pointInPolygon($latitude, $longitude, $polygon)) {
                    $shapeName = (string) ($feature['properties']['shapeName'] ?? '');
                    $mapped = self::GEOJSON_ALIASES[self::normalize($shapeName)] ?? $shapeName;

                    return $mapped !== '' ? $mapped : null;
                }
            }
        }

        return null;
    }

    public static function normalize(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))) ?? '');
    }

    private static function districtFromRegion(?string $region): ?string
    {
        if ($region === null || $region === '') {
            return null;
        }

        $normalized = self::normalize($region);

        foreach (self::DISTRICTS as $district) {
            if (self::normalize($district) === $normalized) {
                return $district;
            }
        }

        foreach (self::REGION_DISTRICTS as $key => $district) {
            if (self::normalize($key) === $normalized) {
                return $district;
            }
        }

        return null;
    }

    /**
     * @return array<int, array{name: string, district: string}>
     */
    private static function catalog(): array
    {
        if (self::$catalog === null) {
            self::$catalog = collect(config('civ_localities', []))
                ->map(fn (array $entry) => [
                    'name' => (string) ($entry['name'] ?? ''),
                    'district' => (string) ($entry['district'] ?? ''),
                ])
                ->all();
        }

        return self::$catalog;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function geoFeatures(): array
    {
        if (self::$geoFeatures !== null) {
            return self::$geoFeatures;
        }

        $path = public_path('static/data/civ_districts.geojson');

        if (!is_file($path)) {
            return self::$geoFeatures = [];
        }

        $geojson = json_decode((string) file_get_contents($path), true);

        return self::$geoFeatures = $geojson['features'] ?? [];
    }

    /**
     * @param array<int, array{0: float|int, 1: float|int}> $polygon
     */
    private static function pointInPolygon(float $latitude, float $longitude, array $polygon): bool
    {
        if ($polygon === [] || !isset($polygon[0])) {
            return false;
        }

        if (!self::pointInRing($latitude, $longitude, $polygon[0])) {
            return false;
        }

        for ($i = 1, $count = count($polygon); $i < $count; $i++) {
            if (self::pointInRing($latitude, $longitude, $polygon[$i])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Ray casting. Les anneaux GeoJSON sont au format [longitude, latitude].
     *
     * @param array<int, array{0: float|int, 1: float|int}> $ring
     */
    private static function pointInRing(float $latitude, float $longitude, array $ring): bool
    {
        $inside = false;
        $count = count($ring);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$lngI, $latI] = $ring[$i];
            [$lngJ, $latJ] = $ring[$j];

            $intersects = (($latI > $latitude) !== ($latJ > $latitude))
                && ($longitude < ($lngJ - $lngI) * ($latitude - $latI) / (($latJ - $latI) ?: 1e-12) + $lngI);

            if ($intersects) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}
