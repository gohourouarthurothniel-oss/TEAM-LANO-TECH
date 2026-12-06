<?php

namespace Tests\Feature;

use App\Models\Locality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalityCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed();
    }

    public function test_the_catalog_contains_the_required_localities(): void
    {
        $catalog = collect(config('civ_localities'));

        $this->assertGreaterThanOrEqual(45, $catalog->count());
        $this->assertSame($catalog->count(), $catalog->pluck('name')->unique()->count());

        foreach ([
            'Abobo', 'Cocody', 'Yopougon',
            'Yamoussoukro', 'Bouaké', 'Korhogo', 'Daloa', 'San-Pédro',
            'Man', 'Guiglo', 'Gagnoa', 'Abengourou', 'Bondoukou', 'Bouna',
            'San-Pédro', 'Grand-Bassam', 'Aboisso',
        ] as $name) {
            $this->assertTrue($catalog->contains('name', $name), "Localité absente du catalogue : {$name}");
        }
    }

    public function test_store_derives_district_and_coordinates_from_the_catalog(): void
    {
        $admin = User::where('email', 'admin@sentinelle-sante.ci')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/localities', [
                'name'      => 'Guiglo',
                'district'  => 'District falsifié',
                'latitude'  => 0,
                'longitude' => 0,
            ])
            ->assertRedirect();

        $locality = Locality::where('name', 'Guiglo')->firstOrFail();

        $this->assertSame('Montagnes', $locality->district);
        $this->assertEqualsWithDelta(6.544, $locality->latitude, 0.000001);
        $this->assertEqualsWithDelta(-7.494, $locality->longitude, 0.000001);
    }

    public function test_store_rejects_a_name_outside_the_catalog_and_duplicates(): void
    {
        $admin = User::where('email', 'admin@sentinelle-sante.ci')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/localities', ['name' => 'Atlantis'])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('localities', ['name' => 'Atlantis']);

        $countBefore = Locality::count();

        $this->actingAs($admin)
            ->post('/admin/localities', ['name' => 'Abobo'])
            ->assertSessionHasErrors('name');

        $this->assertSame($countBefore, Locality::count());
    }

    public function test_update_also_derives_coordinates_from_the_catalog(): void
    {
        $admin = User::where('email', 'admin@sentinelle-sante.ci')->firstOrFail();
        $locality = Locality::where('name', 'Abobo')->firstOrFail();

        $this->actingAs($admin)
            ->put("/admin/localities/{$locality->id}", [
                'name'      => 'Adjamé',
                'district'  => 'District falsifié',
                'latitude'  => 0,
                'longitude' => 0,
            ])
            ->assertRedirect();

        $locality->refresh();

        $this->assertSame('Adjamé', $locality->name);
        $this->assertSame('Abidjan', $locality->district);
        $this->assertEqualsWithDelta(5.359, $locality->latitude, 0.000001);
        $this->assertEqualsWithDelta(-4.0199, $locality->longitude, 0.000001);
    }
}
