<?php

namespace Tests\Feature;

use App\Mail\AuthVerificationCodeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProfessionalOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->seed();
    }

    public function test_valid_credentials_send_an_otp_without_opening_the_session(): void
    {
        Mail::fake();

        $user = $this->supervisor();

        $this->post('/pro/login', [
            'email'    => $user->email,
            'password' => 'Secret@2026',
        ])->assertRedirect(route('login.verify'));

        $this->assertGuest();
        $this->assertNotNull($user->fresh()->otp_code_hash);
        $this->assertNotNull($user->fresh()->otp_expires_at);
        $this->assertTrue($user->fresh()->otp_expires_at->isFuture());

        Mail::assertSent(AuthVerificationCodeMail::class, function (AuthVerificationCodeMail $mail) use ($user) {
            return $mail->user->is($user) && preg_match('/^\d{6}$/', $mail->code) === 1;
        });

        $this->get(route('login.verify'))
            ->assertOk()
            ->assertSee('Vérification de sécurité')
            ->assertSee($user->email);
    }

    public function test_the_otp_authenticates_the_user_and_marks_the_email_as_verified(): void
    {
        Mail::fake();

        $user = $this->supervisor();
        $code = $this->loginAndGetCode($user);

        $this->post('/pro/verify-otp', ['code' => $code])
            ->assertRedirect('/superviseur');

        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->otp_code_hash);
        $this->assertNull($user->otp_expires_at);
    }

    public function test_an_invalid_code_is_rejected_and_attempts_are_limited_to_five(): void
    {
        Mail::fake();

        $user = $this->supervisor();
        $code = $this->loginAndGetCode($user);
        $wrong = $this->wrongCode($code);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/pro/verify-otp', ['code' => $wrong])
                ->assertSessionHasErrors('code');
            $this->assertGuest();
        }

        // Le sixième essai, même avec le bon code, doit être bloqué.
        $this->post('/pro/verify-otp', ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
        $this->assertNotNull($user->fresh()->otp_code_hash);
    }

    public function test_an_expired_code_can_be_replaced_by_a_new_one(): void
    {
        Mail::fake();

        $user = $this->supervisor();
        $code = $this->loginAndGetCode($user);

        $user->forceFill(['otp_expires_at' => now()->subMinute()])->save();

        $this->post('/pro/verify-otp', ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();

        $this->post('/pro/verify-otp/resend')
            ->assertSessionHas('status');

        Mail::assertSent(AuthVerificationCodeMail::class, 2);

        $newCode = Mail::sent(AuthVerificationCodeMail::class)->last()?->code;
        $this->assertNotNull($newCode);

        $this->post('/pro/verify-otp', ['code' => $newCode])
            ->assertRedirect('/superviseur');

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_offline_demo_code_is_displayed_when_the_mailer_is_log(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $user = $this->supervisor();
        $code = $this->loginAndGetCode($user);

        $this->get(route('login.verify'))
            ->assertOk()
            ->assertSee('Mode démonstration')
            ->assertSee($code);

        $this->post('/pro/verify-otp', ['code' => $code])
            ->assertRedirect('/superviseur');

        $this->assertAuthenticatedAs($user);
    }

    public function test_an_account_created_by_the_admin_receives_a_code_and_verifies_at_first_login(): void
    {
        Mail::fake();

        $admin = User::where('email', 'admin@sentinelle-sante.ci')->firstOrFail();

        $this->actingAs($admin)->post('/admin/users', [
            'name'     => 'Nouveau Superviseur',
            'email'    => 'nouveau.superviseur@example.test',
            'password' => 'Nouveau@2026',
            'role'     => 'superviseur',
        ])->assertRedirect()->assertSessionHas('status');

        $created = User::where('email', 'nouveau.superviseur@example.test')->firstOrFail();
        $this->assertNull($created->email_verified_at);

        Mail::assertSent(AuthVerificationCodeMail::class, function (AuthVerificationCodeMail $mail) use ($created) {
            return $mail->user->is($created) && preg_match('/^\d{6}$/', $mail->code) === 1;
        });

        $creationCode = Mail::sent(AuthVerificationCodeMail::class)->last()?->code;
        $this->assertNotNull($creationCode);

        $this->post('/logout');

        // Le code envoyé à la création est encore valide : la première
        // connexion le réutilise et n'envoie pas un second e-mail.
        $this->post('/pro/login', [
            'email'    => $created->email,
            'password' => 'Nouveau@2026',
        ])->assertRedirect(route('login.verify'));

        $this->assertGuest();
        Mail::assertSent(AuthVerificationCodeMail::class, 1);

        $this->post('/pro/verify-otp', ['code' => $creationCode])
            ->assertRedirect('/superviseur');

        $this->assertAuthenticatedAs($created);
        $this->assertNotNull($created->fresh()->email_verified_at);
    }

    public function test_the_citizen_reporting_page_never_asks_for_an_email(): void
    {
        $this->get('/signaler')
            ->assertOk()
            ->assertDontSee('name="email"', false)
            ->assertDontSee('Code de vérification');
    }

    private function supervisor(): User
    {
        return User::create([
            'name'              => 'Superviseur Test',
            'email'             => 'otp.superviseur@example.test',
            'password'          => 'Secret@2026',
            'email_verified_at' => null,
            'role'              => 'superviseur',
            'locality_id'       => null,
            'is_active'         => 1,
        ]);
    }

    private function loginAndGetCode(User $user, string $password = 'Secret@2026'): string
    {
        $this->post('/pro/login', [
            'email'    => $user->email,
            'password' => $password,
        ])->assertRedirect(route('login.verify'));

        $this->assertGuest();

        $code = Mail::sent(AuthVerificationCodeMail::class)->last()?->code;
        $this->assertNotNull($code, 'Aucun code OTP n’a été envoyé.');

        return $code;
    }

    private function wrongCode(string $code): string
    {
        return str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);
    }
}
