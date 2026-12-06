<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Locality;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocalityController extends Controller
{
    public function index(): View
    {
        $localities = Locality::orderBy('name')->get();

        // Référentiel unique : l'administration choisit un nom, le district
        // et les coordonnées sont dérivés de la configuration.
        $catalog = collect(config('civ_localities', []))->sortBy('name')->values();
        $existingNames = $localities->pluck('name')->all();

        return view('admin.localities', compact('localities', 'catalog', 'existingNames'));
    }

    public function store(Request $request): RedirectResponse
    {
        $catalog = collect(config('civ_localities', []))->keyBy('name');

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::in($catalog->keys()->all()),
                'unique:localities,name',
            ],
        ]);

        $entry = $catalog->get($data['name']);

        Locality::create([
            'name'      => $entry['name'],
            'district'  => $entry['district'],
            'latitude'  => $entry['latitude'],
            'longitude' => $entry['longitude'],
            'is_active' => 1,
        ]);

        return back()->with('status', 'Localité ajoutée.');
    }

    public function update(Request $request, Locality $locality): RedirectResponse
    {
        $catalog = collect(config('civ_localities', []))->keyBy('name');

        // Une localité historique absente du référentiel peut conserver son
        // nom, mais ses coordonnées ne sont jamais modifiables à la main.
        $allowedNames = $catalog->keys()->all();
        if (!$catalog->has($locality->name) && $locality->name === $request->input('name')) {
            $allowedNames = [$locality->name];
        }

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::in($allowedNames),
                'unique:localities,name,' . $locality->id,
            ],
        ]);

        $entry = $catalog->get($data['name']);

        if ($entry) {
            $locality->update([
                'name'      => $entry['name'],
                'district'  => $entry['district'],
                'latitude'  => $entry['latitude'],
                'longitude' => $entry['longitude'],
            ]);
        } else {
            // Nom historique inchangé : on ne touche pas aux coordonnées.
            $locality->update(['name' => $data['name']]);
        }

        return back()->with('status', 'Localité mise à jour.');
    }

    public function toggleActive(Locality $locality): RedirectResponse
    {
        $locality->update(['is_active' => !$locality->is_active]);

        return back()->with('status', 'Statut de la localité mis à jour.');
    }
}
