<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Province;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class SellerRegistrationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (auth()->user()->seller) {
            return redirect()->route('seller.dashboard')->with('success', 'Akunmu sudah terdaftar sebagai seller.');
        }

        return view('seller.register', [
            'provinces' => Province::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function provinces()
    {
        return response()->json(Province::query()->orderBy('name')->get(['id', 'name']));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->seller) {
            return redirect()->route('seller.dashboard')->with('success', 'Akunmu sudah terdaftar sebagai seller.');
        }

        $validated = $request->validate([
            'nama_toko' => 'required|string|max:255',
            'alamat' => 'required|string',
            'province_id' => 'required|integer|exists:provinces,id',
            'city_id' => 'required|integer|exists:cities,id',
            'no_telp' => 'required|string|max:20',
            'email' => 'required|email|max:255|unique:sellers,email',
        ]);

        $city = City::query()->with('province')
            ->where('province_id', $validated['province_id'])
            ->findOrFail($validated['city_id']);
        $validated['city_name'] = $city->full_name;
        unset($validated['province_id']);
        $request->user()->seller()->create($validated);

        return redirect()->route('seller.dashboard')->with('success', 'Berhasil mendaftar sebagai seller.');
    }

    public function cities(string $provinceCode)
    {
        abort_unless(ctype_digit($provinceCode), 404);

        return response()->json(City::query()->where('province_id', (int) $provinceCode)->orderBy('name')->get(['id', 'name', 'type']));
    }

    public function districts(string $cityCode)
    {
        abort_unless(preg_match('/^\d{2}\.\d{2}$/', $cityCode), 404);

        return response()->json($this->wilayah("districts/{$cityCode}.json"));
    }

    private function wilayah(string $path)
    {
        $response = Http::timeout(10)->get("https://wilayah.id/api/{$path}");
        abort_unless($response->successful(), 502, 'Data wilayah.id tidak dapat dimuat.');

        return $response->json('data', []);
    }
}
