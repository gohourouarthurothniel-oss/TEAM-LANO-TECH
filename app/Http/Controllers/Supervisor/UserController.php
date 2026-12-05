<?php

namespace App\Http\Controllers\Supervisor;

use App\Http\Controllers\Controller;
use App\Models\Locality;
use App\Models\User;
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

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'email'       => ['required', 'email', 'max:120', 'unique:users,email'],
            'password'    => ['required', 'string', 'min:6'],
            'role'        => ['required', Rule::in(['asc', 'superviseur', 'admin'])],
            'locality_id' => ['nullable', 'integer', Rule::exists('localities', 'id')],
        ]);

        User::create([
            'name'        => $data['name'],
            'email'       => $data['email'],
            'password'    => Hash::make($data['password']),
            'role'        => $data['role'],
            'locality_id' => $data['role'] === 'asc' ? ($data['locality_id'] ?? null) : null,
            'is_active'   => 1,
        ]);

        return back()->with('status', 'Compte créé.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $user->update(['is_active' => !$user->is_active]);

        return back()->with('status', 'Statut du compte mis à jour.');
    }
}