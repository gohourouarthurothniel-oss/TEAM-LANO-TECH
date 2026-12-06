<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Locality;
use App\Models\Report;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDatasetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_dataset_satisfies_p_o8_and_triggers_the_outbreak_alert(): void
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(320, Report::count());
        $this->assertGreaterThanOrEqual(8, Report::distinct('locality_id')->count());
        $this->assertSame(8, Locality::where('is_active', true)->count());

        $oldest = Report::min('reported_on');
        $newest = Report::max('reported_on');

        $this->assertGreaterThanOrEqual(now()->subDays(46)->toDateString(), $oldest);
        $this->assertLessThanOrEqual(now()->subDays(35)->toDateString(), $oldest);
        $this->assertLessThanOrEqual(now()->subDay()->toDateString(), $newest);

        $alert = Alert::with(['locality', 'syndrome'])->sole();

        $this->assertSame('detectee', $alert->status);
        $this->assertSame('Yamoussoukro', $alert->locality->name);
        $this->assertSame('Fièvre avec éruption', $alert->syndrome->label);
        $this->assertGreaterThanOrEqual(5, $alert->recent_cases);
        $this->assertGreaterThan(0, $alert->ref_mean);
        $this->assertGreaterThanOrEqual((float) $alert->threshold, (float) $alert->recent_cases);
    }
}
