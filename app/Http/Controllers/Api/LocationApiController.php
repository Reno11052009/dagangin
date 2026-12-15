<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Province;
use Illuminate\Http\Request;

class LocationApiController extends Controller
{
    /**
     * Daftar provinsi. Opsional menyertakan kota bila ?with_cities=1.
     */
    public function provinces(Request $request)
    {
        $withCities = $request->boolean('with_cities');

        $provinces = Province::query()
            ->orderBy('name')
            ->when($withCities, fn ($query) => $query->with(['cities' => fn ($q) => $q->orderBy('name')]))
            ->get(['id', 'name']);

        return response()->json([
            'success' => true,
            'message' => 'List provinsi',
            'data' => $provinces,
        ]);
    }

    /**
     * Daftar kota/kabupaten, dapat difilter memakai ?province_id=.
     */
    public function cities(Request $request)
    {
        $cities = City::query()
            ->when($request->filled('province_id'), fn ($query) => $query->where('province_id', $request->integer('province_id')))
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%'))
            ->orderBy('name')
            ->get(['id', 'province_id', 'name', 'type', 'postal_code'])
            ->map(fn (City $city) => [
                'id' => $city->id,
                'province_id' => $city->province_id,
                'name' => $city->name,
                'type' => $city->type,
                'full_name' => $city->full_name,
                'postal_code' => $city->postal_code,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'List kota',
            'data' => $cities,
        ]);
    }
}
