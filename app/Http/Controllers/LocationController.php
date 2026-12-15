<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Province;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function provinces()
    {
        return response()->json(Province::query()->orderBy('name')->get(['id', 'name']));
    }

    public function cities(Request $request)
    {
        $validated = $request->validate(['province_id' => ['required', 'integer', 'exists:provinces,id']]);
        $cities = City::query()->where('province_id', $validated['province_id'])->orderBy('name')->get();

        return response()->json($cities->map(fn (City $city) => [
            'id' => $city->id,
            'name' => $city->name,
            'type' => $city->type,
            'full_name' => $city->full_name,
            'postal_code' => $city->postal_code,
        ]));
    }
}
