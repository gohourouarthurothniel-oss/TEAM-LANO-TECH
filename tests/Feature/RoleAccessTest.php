<?php

namespace Tests\Feature;

use App\Mail\AuthVerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed();
    }

    public function test_guests_are_redirected_to_the_professional_login(): void
    {
        $this->get('/superviseur')->assertRedirect('/pro/login');
        $this->get('/admin/users')->assertRedirect('/pro/login');
        $this->get('/asc/signaler')->assertRedirect('/pro/login');
    }

    public function test_an_asc_cannot_access_supervisor_or_admin_routes(): void
    {
        $asc = User::where('email', 'asc.yamoussoukro@sentinelle-sante.ci')->firstOrFail();

        $this->actingAs($asc)->get('/superviseur')->assertForbidden();
        $this->actingAs($asc)->get('/admin/users')->assertForbidden();
        $this->actingAs($asc)->post('/superviseur/messages', [])->assertForbidden();
    }

    public function test_an_admin_cannot_access_supervisor_routes(): void
    {
        $admin = User::where('email', 'admin@sentinelle-sante.ci')->firstOrFail();

        $this->actingAs($admin)->get('/superviseur')->assertForbidden();
    }

    public function test_a_supervisor_can_open_the_detection_settings(): void
    {
        $supervisor = User::where('email', 'superviseur@sentinelle-sante.ci')->firstOrFail();

        $this->actingAs($supervisor)->get('/superviseur/parametres')->assertOk();
    }

    public function test_an_authenticated_user_is_redirected_to_his_own_space_from_the_login_page(): void
    {
        $admin = User::where('email', 'admin@sentinelle-sante.ci')->firstOrFail();
        $supervisor = User::where('email', 'superviseur@sentinelle-sante.ci')->firstOrFail();
        $asc = User::where('email', 'asc.yamoussoukro@sentinelle-sante.ci')->firstOrFail();

        $this->actingAs($admin)->get('/pro/login')->assertRedirect('/admin/users');
        $this->actingAs($supervisor)->get('/pro/login')->assertRedirect('/superviseur');
        $this->actingAs($asc)->get('/pro/login')->assertRedirect('/asc/signaler');
    }

    public function test_the_pending_outbreak_alert_is_visible_to_the_supervisor(): void
    {
        $supervisor = User::where('email', 'superviseur@sentinelle-sante.ci')->firstOrFail();

        $this->actingAs($supervisor)
            ->get('/superviseur/alertes')
            ->assertOk()
            ->assertSee('Yamoussoukro')
            ->assertSee('Fièvre avec éruption')
            ->assertSee('En attente');
    }

    public function test_the_seeded_professional_accounts_can_authenticate(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        $accounts = [
            'admin@sentinelle-sante.ci' => ['Admin@2026', '/admin/users'],
            'superviseur@sentinelle-sante.ci' => ['Superviseur@2026', '/superviseur'],
            'aicha.kone@sentinelle-sante.ci' => ['Superviseur@2026', '/superviseur'],
            'asc.yamoussoukro@sentinelle-sante.ci' => ['Asc@2026', '/asc/signaler'],
            'asc.bouake@sentinelle-sante.ci' => ['Asc@2026', '/asc/signaler'],
        ];

        foreach ($accounts as $email => [$password, $expectedRedirect]) {
            Mail::fake();

            $user = User::where('email', $email)->firstOrFail();

            $this->post('/pro/login', [
                'email' => $email,
                'password' => $password,
            ])->assertRedirect(route('login.verify'));

            $this->assertGuest();

            $code = Mail::sent(AuthVerificationCodeMail::class)->last()?->code;
            $this->assertNotNull($code, "Aucun code OTP envoyé pour {$email}.");

            $this->post('/pro/verify-otp', ['code' => $code])
                ->assertRedirect($expectedRedirect);

            $this->assertAuthenticatedAs($user);

            $this->post('/logout');
        }
    }
}
