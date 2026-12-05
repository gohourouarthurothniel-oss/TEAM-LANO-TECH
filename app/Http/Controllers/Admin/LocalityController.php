<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Locality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocalityController extends Controller
{
    public function index(): View
    {
        $localities = Locality::orderBy('name')->get();

        return view('admin.localities', compact('localities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:80', 'unique:localities,name'],
            'district'  => ['nullable', 'string', 'max:80'],
            'latitude'  => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        Locality::create($data + ['is_active' => 1]);

        return back()->with('status', 'Localité ajoutée.');
    }

    public function toggleActive(Locality $locality): RedirectResponse
    {
        $locality->update(['is_active' => !$locality->is_active]);

        return back()->with('status', 'Statut de la localité mis à jour.');
    }
}