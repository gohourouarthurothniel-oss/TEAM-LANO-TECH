<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\AlertEvent;
use App\Models\Locality;
use App\Models\Report;
use App\Models\Syndrome;
use App\Models\User;
use App\Services\AlertDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertRealtimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed();
    }

    public function test_a_citizen_report_in_the_recent_window_can_trigger_an_alert(): void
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

        for ($i = 0; $i < 5; $i++) {
            $this->post('/signaler', [
                'locality_id' => $locality->id,
                'syndrome_id' => $syndrome->id,
                'onset_date' => now()->toDateString(),
                'age_group' => '15-49',
                'sex' => 'F',
                'household_count' => 1,
            ])->assertRedirect();
        }

        $this->assertSame(5, Report::where('locality_id', $locality->id)->count());

        // Règle P-O4 : la fenêtre récente va de J-7 à J-1. On replace les
        // cinq signalements la veille pour tester la règle du cahier des charges.
        Report::where('locality_id', $locality->id)
            ->update(['reported_on' => now()->subDay()->toDateString()]);

        app(AlertDetector::class)->sync();

        $computed = collect(app(AlertDetector::class)->compute())
            ->first(fn (array $row) => $row['locality_id'] === $locality->id && $row['syndrome_id'] === $syndrome->id);

        $this->assertNotNull($computed);
        $this->assertTrue($computed['triggered']);

        $alert = Alert::where('locality_id', $locality->id)
            ->where('syndrome_id', $syndrome->id)
            ->firstOrFail();

        $this->assertSame('detectee', $alert->status);
        $this->assertGreaterThanOrEqual(5, $alert->recent_cases);
        $this->assertSame(0.0, $alert->ref_mean);
        $this->assertGreaterThanOrEqual(5.0, $alert->threshold);
        $this->assertSame(7, $alert->params_snapshot['window_days']);
        $this->assertSame(5, $alert->params_snapshot['min_cases']);
        $this->assertSame(2.0, (float) $alert->params_snapshot['multiplier']);
    }

    public function test_live_data_returns_counts_alerts_and_complete_history(): void
    {
        $supervisor = User::where('email', 'superviseur@sentinelle-sante.ci')->firstOrFail();

        $response = $this->actingAs($supervisor)
            ->getJson('/superviseur/alertes/live-data')
            ->assertOk();

        $this->assertGreaterThanOrEqual(1, $response->json('counts.detectee'));
        $this->assertGreaterThanOrEqual(1, $response->json('badge'));

        $alerts = collect($response->json('alerts'));
        $alert = $alerts->firstWhere('locality', 'Yamoussoukro');

        $this->assertNotNull($alert);
        $this->assertSame('detectee', $alert['status']);
        $this->assertGreaterThanOrEqual(5, $alert['recent_cases']);
        $this->assertGreaterThan(0, $alert['ref_mean']);
        $this->assertGreaterThanOrEqual(5, $alert['threshold']);
        $this->assertSame(7, $alert['window_days']);
        $this->assertSame(5, $alert['min_cases']);
        $this->assertSame(2.0, (float) $alert['multiplier']);
        $this->assertContains('valider', $alert['allowed_actions']);

        $events = collect($response->json('events'));
        $detection = $events->firstWhere('to_status', 'detectee');
        $this->assertNotNull($detection);
        $this->assertSame('Yamoussoukro', $detection['locality']);
    }

    public function test_a_supervisor_can_validate_and_receive_the_new_event_and_prevention_link(): void
    {
        $supervisor = User::where('email', 'superviseur@sentinelle-sante.ci')->firstOrFail();
        $alert = Alert::where('status', 'detectee')->firstOrFail();

        $response = $this->actingAs($supervisor)
            ->postJson("/superviseur/alertes/{$alert->id}/decision", [
                'action' => 'valider',
                'comment' => 'Foyer confirmé par le superviseur.',
            ])
            ->assertOk();

        $response->assertJsonPath('alert.status', 'validee');
        $response->assertJsonPath('event.to_status', 'validee');
        $response->assertJsonPath('event.from_status', 'detectee');
        $response->assertJsonPath('badge', 0);
        $this->assertStringContainsString('/superviseur/messages', (string) $response->json('message_url'));

        $alert->refresh();
        $this->assertSame('validee', $alert->status);

        $this->assertDatabaseHas('alert_events', [
            'alert_id' => $alert->id,
            'user_id' => $supervisor->id,
            'from_status' => 'detectee',
            'to_status' => 'validee',
            'comment' => 'Foyer confirmé par le superviseur.',
        ]);
    }

    public function test_an_asc_cannot_access_the_live_data_or_decide(): void
    {
        $asc = User::where('email', 'asc.yamoussoukro@sentinelle-sante.ci')->firstOrFail();
        $alert = Alert::where('status', 'detectee')->firstOrFail();

        $this->actingAs($asc)
            ->getJson('/superviseur/alertes/live-data')
            ->assertForbidden();

        $this->actingAs($asc)
            ->postJson("/superviseur/alertes/{$alert->id}/decision", [
                'action' => 'valider',
                'comment' => 'Tentative ASC.',
            ])
            ->assertForbidden();
    }
}
