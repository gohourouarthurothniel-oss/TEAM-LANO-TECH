<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Syndrome;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SyndromeController extends Controller
{
    public function index(): View
    {
        $syndromes = Syndrome::orderBy('label')->get();

        return view('admin.syndromes', compact('syndromes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'],
            'code'  => ['nullable', 'string', 'max:30', 'unique:syndromes,code'],
        ]);

        $code = $data['code'] ?: Str::slug($data['label'], '_');

        Syndrome::create([
            'code'      => $code,
            'label'     => $data['label'],
            'is_active' => 1,
        ]);

        return back()->with('status', 'Syndrome ajouté.');
    }

    public function toggleActive(Syndrome $syndrome): RedirectResponse
    {
        $syndrome->update(['is_active' => !$syndrome->is_active]);

        return back()->with('status', 'Statut du syndrome mis à jour.');
    }
}