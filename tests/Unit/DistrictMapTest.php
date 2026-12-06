<?php

namespace Tests\Unit;

use App\Support\DistrictMap;
use Tests\TestCase;

class DistrictMapTest extends TestCase
{
    public function test_localities_are_mapped_to_the_official_districts(): void
    {
        $this->assertCount(14, DistrictMap::labels());

        $expectations = [
            'Abobo' => 'Abidjan',
            'Cocody' => 'Abidjan',
            'Yopougon' => 'Abidjan',
            'Yamoussoukro' => 'Yamoussoukro',
            'Bouaké' => 'Vallée du Bandama',
            'Korhogo' => 'Savanes',
            'Daloa' => 'Sassandra-Marahoué',
            'San-Pédro' => 'Bas-Sassandra',
            'Man' => 'Montagnes',
            'Abengourou' => 'Comoé',
            'Adzopé' => 'Lagunes',
            'Guiglo' => 'Montagnes',
        ];

        foreach ($expectations as $locality => $district) {
            $this->assertSame($district, DistrictMap::forLocality($locality), $locality);
        }

        $this->assertSame('Vallée du Bandama', DistrictMap::forLocality('Bouaké', 'Gbêkê'));
        $this->assertNull(DistrictMap::forLocality('Localité inconnue'));
    }

    public function test_coordinates_are_resolved_by_point_in_polygon(): void
    {
        // Adjamé, Abidjan
        $this->assertSame('Abidjan', DistrictMap::districtForCoordinates(5.359, -4.0199));

        // Guiglo, Montagnes
        $this->assertSame('Montagnes', DistrictMap::districtForCoordinates(6.544, -7.494));

        // Agboville, Lagunes
        $this->assertSame('Lagunes', DistrictMap::districtForCoordinates(5.928, -4.213));

        $this->assertNull(DistrictMap::districtForCoordinates(null, null));
    }

    public function test_the_local_geojson_contains_the_fourteen_districts(): void
    {
        $path = dirname(__DIR__, 2) . '/public/static/data/civ_districts.geojson';

        $this->assertFileExists($path);

        $geojson = json_decode((string) file_get_contents($path), true);

        $this->assertSame('FeatureCollection', $geojson['type'] ?? null);
        $this->assertCount(14, $geojson['features'] ?? []);

        $names = array_column(array_column($geojson['features'], 'properties'), 'shapeName');

        $this->assertContains("District Autonome D'Abidjan", $names);
        $this->assertContains('District Autonome De Yamoussoukro', $names);
        $this->assertContains('Valle Du Bandama', $names);
    }
}
