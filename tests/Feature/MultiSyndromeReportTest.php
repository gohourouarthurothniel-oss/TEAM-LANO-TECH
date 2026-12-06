<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Locality;
use App\Models\Report;
use App\Models\Syndrome;
use App\Services\AlertDetector;
use App\Services\DistrictReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiSyndromeReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed();
    }

    public function test_a_report_can_contain_multiple_syndromes_and_displays_them(): void
    {
        $locality = $this->adzope();
        $syndromes = $this->twoSyndromes();

        $this->post('/signaler', [
            'locality_id' => $locality->id,
            'syndromes' => $syndromes->pluck('id')->all(),
            'onset_date' => now()->toDateString(),
            'age_group' => '15-49',
            'sex' => 'F',
            'household_count' => 1,
        ])->assertRedirect();

        $report = Report::latest('id')->firstOrFail();

        $this->assertSame($syndromes->first()->id, $report->syndrome_id);
        $this->assertEqualsCanonicalizing(
            $syndromes->pluck('id')->all(),
            $report->syndromes()->pluck('syndromes.id')->all()
        );

        $this->get(route('citizen.orientation.show', $report->public_token))
            ->assertOk()
            ->assertSee($syndromes[0]->label)
            ->assertSee($syndromes[1]->label);

        $this->get(route('citizen.result', $report->public_token))
            ->assertOk()
            ->assertSee($syndromes[0]->label)
            ->assertSee($syndromes[1]->label);
    }

    public function test_combined_reports_trigger_an_alert_for_each_syndrome_and_are_counted_by_the_dashboard(): void
    {
        $locality = $this->adzope();
        $syndromes = $this->twoSyndromes();
        $primary = $syndromes->first();
        $secondary = $syndromes->last();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/signaler', [
                'locality_id' => $locality->id,
                'syndromes' => [$primary->id, $secondary->id],
                'onset_date' => now()->toDateString(),
                'age_group' => '15-49',
                'sex' => 'F',
                'household_count' => 1,
            ])->assertRedirect();
        }

        // Règle P-O4 : J-7 à J-1. Les signalements sont replacés la veille.
        \App\Models\Report::where('locality_id', $locality->id)
            ->update(['reported_on' => now()->subDay()->toDateString()]);

        app(AlertDetector::class)->sync();

        $this->assertSame(2, Alert::where('locality_id', $locality->id)->count());

        foreach ([$primary->id, $secondary->id] as $syndromeId) {
            $this->assertDatabaseHas('alerts', [
                'locality_id' => $locality->id,
                'syndrome_id' => $syndromeId,
                'status' => 'detectee',
            ]);
        }

        // Le syndrome secondaire doit compter dans les statistiques P-O3.
        $summary = app(DistrictReportService::class)->localitySummary(
            $secondary->id,
            $locality->id,
            now()->subDays(29)->startOfDay(),
            now()
        );

        $this->assertSame(5, $summary['total']);
        $this->assertSame('Adzopé', $summary['top']['locality']);
    }

    private function adzope(): Locality
    {
        $entry = collect(config('civ_localities'))->firstWhere('name', 'Adzopé');

        return Locality::create([
            'name' => $entry['name'],
            'district' => $entry['district'],
            'latitude' => $entry['latitude'],
            'longitude' => $entry['longitude'],
            'is_active' => 1,
        ]);
    }

    private function twoSyndromes()
    {
        return Syndrome::whereIn('code', ['fievre_toux', 'diarrhee_aigue'])
            ->orderBy('code')
            ->get()
            ->values();
    }
}
