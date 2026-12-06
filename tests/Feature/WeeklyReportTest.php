<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DistrictReportService;
use Mockery\MockInterface;
use Tests\TestCase;

class WeeklyReportTest extends TestCase
{
    private function supervisor(): User
    {
        return new User([
            'name' => 'Test Superviseur',
            'email' => 'test@example.com',
            'role' => 'superviseur',
            'is_active' => true,
        ]);
    }

    public function test_the_weekly_csv_is_downloaded_with_a_utf8_bom_and_aggregated_columns(): void
    {
        $report = [
            'filename' => 'rapport_hebdomadaire_district_2026-12-05.csv',
            'date' => '2026-12-05',
            'headers' => [
                'Localité',
                'Syndrome',
                'Cas_7_derniers_jours',
                'Moyenne_hebdo_4_semaines',
                'Ratio_vs_reference',
                'Seuil_minimum',
                'Statut_alerte',
                'Messages_prevention_publies',
            ],
            'rows' => [
                ['Yamoussoukro', 'Diarrhée aiguë', 12, '1,00', '12,00', '5,00', 'En attente', 1],
            ],
        ];

        $this->actingAs($this->supervisor());

        $this->mock(DistrictReportService::class, function (MockInterface $mock) use ($report) {
            $mock->shouldReceive('csv')->once()->andReturn($report);
        });

        $response = $this->get(route('supervisor.report.csv'));

        $response->assertOk();
        $response->assertDownload('rapport_hebdomadaire_district_2026-12-05.csv');
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Localité;Syndrome;Cas_7_derniers_jours', $content);
        $this->assertStringContainsString('Yamoussoukro', $content);
    }

    public function test_the_weekly_report_print_page_contains_the_institutional_sections(): void
    {
        $report = [
            'period' => [
                'from' => now()->subDays(7),
                'to' => now()->subDay(),
                'from_date' => '2026-11-28',
                'to_date' => '2026-12-04',
                'label' => '28/11/2026 au 04/12/2026',
            ],
            'generated_at' => '05/12/2026 à 10:00',
            'kpis' => [
                'reports' => 66,
                'localities' => 8,
                'alerts' => 1,
                'validated' => 0,
                'rejected' => 0,
                'pending' => 1,
            ],
            'alerts' => [
                [
                    'id' => 1,
                    'locality' => 'Yamoussoukro',
                    'syndrome' => 'Diarrhée aiguë',
                    'recent_cases' => 12,
                    'ref_mean' => 1.0,
                    'threshold' => 5.0,
                    'status' => 'detectee',
                    'status_label' => 'En attente',
                    'comment' => 'En attente de décision.',
                    'detected_at' => '05/12/2026 à 08:00',
                    'decided_at' => null,
                ],
            ],
            'messages' => [
                [
                    'id' => 1,
                    'title' => 'Gestes barrières essentiels',
                    'syndrome' => 'Général',
                    'localities' => 'Cocody, Yamoussoukro',
                    'published_at' => '03/12/2026',
                    'author' => 'Aïcha Koné',
                ],
            ],
            'filename_date' => '2026-12-05',
        ];

        $this->actingAs($this->supervisor());

        $this->mock(DistrictReportService::class, function (MockInterface $mock) use ($report) {
            $mock->shouldReceive('summary')->once()->andReturn($report);
        });

        $response = $this->get(route('supervisor.report.print'));

        $response->assertOk();
        $response->assertSee('Rapport Hebdomadaire de Surveillance Épidémiologique');
        $response->assertSee('Yamoussoukro');
        $response->assertSee('Document d’aide à la décision');
    }

    public function test_the_map_api_returns_locality_alert_statuses(): void
    {
        $map = [
            'period' => [
                'from' => '2026-11-28',
                'to' => '2026-12-04',
                'label' => '28/11/2026 au 04/12/2026',
                'days' => 7,
            ],
            'syndrome_id' => null,
            'localities' => [
                [
                    'id' => 4,
                    'name' => 'Yamoussoukro',
                    'district' => 'Lacs',
                    'latitude' => 6.8276,
                    'longitude' => -5.2893,
                    'reports_7d' => 15,
                    'ref_mean' => 1.0,
                    'threshold' => 5.0,
                    'ratio' => 12.0,
                    'dominant_syndrome' => 'Diarrhée aiguë',
                    'dominant_level' => 'eleve',
                    'status' => 'amber',
                    'status_label' => 'Alerte en attente',
                    'alert_id' => 1,
                    'alert_status' => 'detectee',
                    'alert_url' => 'http://localhost/superviseur/alertes/1',
                    'messages' => 1,
                ],
            ],
            'totals' => [
                'reports_7d' => 15,
                'localities' => 1,
                'alert_localities' => 1,
                'pending' => 1,
                'validated' => 0,
            ],
        ];

        $this->actingAs($this->supervisor());

        $this->mock(DistrictReportService::class, function (MockInterface $mock) use ($map) {
            $mock->shouldReceive('map')->once()->with(null, null)->andReturn($map);
        });

        $response = $this->getJson(route('supervisor.api.map'));

        $response->assertOk();
        $response->assertJsonPath('totals.localities', 1);
        $response->assertJsonPath('localities.0.name', 'Yamoussoukro');
        $response->assertJsonPath('localities.0.status', 'amber');
    }
}
