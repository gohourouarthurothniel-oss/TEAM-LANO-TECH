<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\Locality;
use App\Models\Syndrome;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $localities = Locality::where('is_active', true)->orderBy('name')->get();
        $syndromes = Syndrome::where('is_active', true)->orderBy('label')->get();

        return view('citizen.home', compact('localities', 'syndromes'));
    }

    public function localitiesApi(): JsonResponse
    {
        return response()->json(
            Locality::where('is_active', true)->orderBy('name')->get(['id', 'name', 'district', 'latitude', 'longitude'])
        );
    }

    public function syndromesApi(): JsonResponse
    {
        return response()->json(
            Syndrome::where('is_active', true)->orderBy('label')->get(['id', 'code', 'label'])
        );
    }
}