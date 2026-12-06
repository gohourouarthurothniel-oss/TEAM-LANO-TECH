<?php

namespace Tests\Feature;

use App\Models\Locality;
use App\Models\Report;
use App\Models\Syndrome;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupervisorLiveDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed();
    }

    public function test_live_data_includes_today_reports_and_attaches_new_localities_to_a_district(): void
    {
        $entry = collect(config('civ_localities'))->firstWhere('name', 'Adzopé');

        $locality = Locality::create([
            'name' => $entry['name'],
            'district' => $entry['district'],
            'latitude' => $entry['latitude'],
            'longitude' => $entry['longitude'],
            'is_active' => 1,
        ]);

        $syndrome = Syndrome::where('code', 'fievre_toux')->firstOrFail();

        $report = Report::create([
            'public_token' => (string) Str::uuid(),
            'locality_id' => $locality->id,
            'syndrome_id' => $syndrome->id,
            'onset_date' => now()->toDateString(),
            'reported_on' => now()->toDateString(),
            'age_group' => '15-49',
            'sex' => 'F',
            'household_count' => 1,
            'source' => 'citoyen',
            'severity_signs' => [],
            'vigilance_level' => 'modere',
            'is_demo' => 0,
        ]);

        $report->syndromes()->sync([$syndrome->id]);

        $supervisor = User::where('email', 'superviseur@sentinelle-sante.ci')->firstOrFail();

        $response = $this->actingAs($supervisor)
            ->getJson('/superviseur/live-data?period=30')
            ->assertOk();

        $response->assertJsonPath('kpis.period_days', 30);
        $response->assertJsonPath('map.period.days', 7);
        $response->assertJsonPath('map.period.to', now()->toDateString());

        $localities = collect($response->json('map.localities'))->keyBy('name');
        $this->assertTrue($localities->has('Adzopé'));
        $this->assertSame('Lagunes', $localities['Adzopé']['district_key']);
        $this->assertGreaterThanOrEqual(1, $localities['Adzopé']['reports_7d']);
        $this->assertSame('amber', $localities['Adzopé']['level']);

        $districts = collect($response->json('map.districts'))->keyBy('key');
        $this->assertCount(14, $districts);
        $this->assertSame('amber', $districts['Lagunes']['status']);

        $chartLocalities = collect($response->json('charts.by_locality'))->keyBy('locality');
        $this->assertTrue($chartLocalities->has('Adzopé'));
        $this->assertGreaterThanOrEqual(1, $chartLocalities['Adzopé']['total']);

        $labels = $response->json('charts.by_day.labels');
        $values = $response->json('charts.by_day.values');
        $todayIndex = array_search(now()->toDateString(), $labels, true);

        $this->assertNotFalse($todayIndex);
        $this->assertGreaterThanOrEqual(1, $values[$todayIndex]);
    }
}
