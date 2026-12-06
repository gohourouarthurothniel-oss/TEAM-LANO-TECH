<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ProfessionalOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private ProfessionalOtpService $otp,
    ) {
    }

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Étape 1 : vérifie les identifiants et prépare le code OTP.
     *
     * Si un code valide a déjà été envoyé (par exemple lors de la création
     * du compte par l'administrateur), il est réutilisé : l'utilisateur n'a
     * pas besoin de recevoir un second e-mail. Sinon, un nouveau code est
     * généré et envoyé.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');

        if (!Auth::validate($credentials + ['is_active' => 1])) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Identifiants invalides ou compte inactif.']);
        }

        $user = User::where('email', $credentials['email'])
            ->where('is_active', 1)
            ->first();

        if (!$user) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Identifiants invalides ou compte inactif.']);
        }

        $reused = $this->otp->hasValidOtp($user);

        if ($reused) {
            $code = $this->otp->demoCode($user);
            $sent = true;
        } else {
            $code = $this->otp->issue($user);
            $sent = $this->otp->send($user, $code);
        }

        // Nouvelle session : l'ID en attente ne peut pas être fixé à l'avance.
        $request->session()->regenerate();
        $request->session()->put('pending_2fa_user_id', $user->id);
        $request->session()->put('pending_2fa_remember', $remember);

        if ($this->otp->isOfflineDemo()) {
            $demo = $code ?? $this->otp->demoCode($user);

            if ($demo) {
                $request->session()->put('demo_last_otp', $demo);
            } else {
                $request->session()->forget('demo_last_otp');
            }
        } else {
            $request->session()->forget('demo_last_otp');
        }

        if (!$sent) {
            $request->session()->flash(
                'otp_mail_warning',
                'L’envoi de l’e-mail a échoué. Vous pouvez demander un nouveau code ci-dessous.'
            );
        }

        return redirect()->route('login.verify');
    }

    /**
     * Étape 2 : formulaire de saisie du code à 6 chiffres.
     */
    public function showVerifyOtp(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (!$user) {
            return $this->restartLogin();
        }

        $demoCode = $this->otp->isOfflineDemo()
            ? ($request->session()->get('demo_last_otp') ?: $this->otp->demoCode($user))
            : null;

        return view('auth.verify-otp', [
            'email'            => $user->email,
            'demoCode'         => $demoCode,
            'expiresInMinutes' => ProfessionalOtpService::TTL_MINUTES,
        ]);
    }

    /**
     * Étape 3 : vérifie le code, marque l'e-mail comme vérifié et ouvre la
     * session complète. Cinq essais maximum par compte et par fenêtre.
     */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = $this->pendingUser($request);

        if (!$user) {
            return $this->restartLogin();
        }

        $key = 'pro-otp:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, ProfessionalOtpService::MAX_ATTEMPTS)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));

            return back()->withErrors([
                'code' => "Trop de tentatives. Réessayez dans {$minutes} minute(s).",
            ]);
        }

        $code = $request->string('code')->toString();
        $validOtp = $this->otp->hasValidOtp($user);
        $matches = $validOtp
            && $user->otp_code_hash
            && Hash::check($code, $user->otp_code_hash);

        if (!$matches) {
            RateLimiter::hit($key, ProfessionalOtpService::TTL_MINUTES * 60);

            $message = $validOtp
                ? 'Code incorrect. Vérifiez le code reçu par e-mail.'
                : 'Ce code a expiré. Demandez un nouveau code.';

            return back()
                ->withInput($request->only('code'))
                ->withErrors(['code' => $message]);
        }

        RateLimiter::clear($key);
        $remember = (bool) $request->session()->pull('pending_2fa_remember', false);

        $user->forceFill(['email_verified_at' => now()])->save();
        $this->otp->clear($user);

        $request->session()->forget([
            'pending_2fa_user_id',
            'pending_2fa_remember',
            'demo_last_otp',
            'otp_mail_warning',
        ]);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended($this->homeFor($user));
    }

    /**
     * Renvoie un nouveau code à l'adresse du compte en attente.
     */
    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (!$user) {
            return $this->restartLogin();
        }

        $key = 'pro-otp-resend:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, ProfessionalOtpService::RESEND_MAX)) {
            return back()->withErrors([
                'code' => 'Trop de demandes de code. Patientez quelques minutes avant de réessayer.',
            ]);
        }

        RateLimiter::hit($key, ProfessionalOtpService::RESEND_DECAY_SECONDS);

        $code = $this->otp->issue($user);
        $sent = $this->otp->send($user, $code);

        if ($this->otp->isOfflineDemo()) {
            $request->session()->put('demo_last_otp', $code);
        }

        if (!$sent) {
            return back()->withErrors([
                'code' => 'Le nouveau code n’a pas pu être envoyé. Réessayez dans un instant.',
            ]);
        }

        return back()->with('status', 'Un nouveau code de vérification a été envoyé.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('pending_2fa_user_id');

        if (!$id) {
            return null;
        }

        $user = User::whereKey($id)->where('is_active', 1)->first();

        if (!$user) {
            $this->forgetPending($request);
        }

        return $user;
    }

    private function restartLogin(): RedirectResponse
    {
        session()->forget([
            'pending_2fa_user_id',
            'pending_2fa_remember',
            'demo_last_otp',
            'otp_mail_warning',
        ]);

        return redirect()
            ->route('login')
            ->withErrors(['email' => 'Votre session de vérification a expiré. Reconnectez-vous.']);
    }

    private function forgetPending(Request $request): void
    {
        $request->session()->forget([
            'pending_2fa_user_id',
            'pending_2fa_remember',
            'demo_last_otp',
            'otp_mail_warning',
        ]);
    }

    private function homeFor(User $user): string
    {
        return match ($user->role) {
            'asc'         => route('asc.report.create'),
            'superviseur' => route('supervisor.dashboard'),
            'admin'       => route('admin.users.index'),
            default       => route('citizen.home'),
        };
    }
}
