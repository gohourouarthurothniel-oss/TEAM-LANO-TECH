<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Locality;
use App\Models\User;
use App\Services\ProfessionalOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with('locality')->orderBy('role')->orderBy('name')->get();
        $localities = Locality::orderBy('name')->get();

        return view('admin.users', compact('users', 'localities'));
    }

    public function store(Request $request, ProfessionalOtpService $otp): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'email'       => ['required', 'email', 'max:120', 'unique:users,email'],
            'password'    => ['required', 'string', 'min:6'],
            'role'        => ['required', Rule::in(['asc', 'superviseur', 'admin'])],
            'locality_id' => ['nullable', 'integer', Rule::exists('localities', 'id')],
        ]);

        $user = User::create([
            'name'              => $data['name'],
            'email'             => $data['email'],
            'email_verified_at' => null,
            'password'          => Hash::make($data['password']),
            'otp_code_hash'     => null,
            'otp_expires_at'    => null,
            'role'              => $data['role'],
            'locality_id'       => $data['role'] === 'asc' ? ($data['locality_id'] ?? null) : null,
            'is_active'         => 1,
        ]);

        $code = $otp->issue($user);
        $sent = $otp->send($user, $code);

        if (!$sent) {
            // L'utilisateur n'a pas reçu le code : la première connexion
            // générera et enverra un nouveau code.
            $otp->clear($user);
        }

        return back()->with(
            'status',
            $sent
                ? "Compte créé. Un code de vérification a été envoyé à {$user->email}."
                : 'Compte créé, mais l’e-mail de vérification n’a pas pu être envoyé. L’utilisateur pourra demander un nouveau code à sa première connexion.'
        );
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $user->update(['is_active' => !$user->is_active]);

        return back()->with('status', 'Statut du compte mis à jour.');
    }
}