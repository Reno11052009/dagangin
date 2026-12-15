<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\City;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AddressApiController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar alamat',
            'data' => $addresses,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        $address = $request->user()->addresses()->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil disimpan.',
            'data' => $address,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $address = $request->user()->addresses()->findOrFail($id);
        $validated = $this->validatePayload($request, $address);

        $address->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil diperbarui.',
            'data' => $address->fresh(),
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        DB::transaction(function () use ($request, $id) {
            $addresses = $request->user()->addresses();
            $address = $addresses->lockForUpdate()->findOrFail($id);
            $wasDefault = $address->is_default;

            $address->delete();

            if ($wasDefault) {
                $nextDefault = $addresses->latest('id')->lockForUpdate()->first();
                $nextDefault?->update(['is_default' => true]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Alamat berhasil dihapus.',
        ]);
    }

    public function setDefault(Request $request, int $id)
    {
        $address = DB::transaction(function () use ($request, $id) {
            $addresses = $request->user()->addresses();
            $addresses->lockForUpdate()->get();
            $address = $addresses->findOrFail($id);
            $address->update(['is_default' => true]);

            return $address->fresh();
        });

        return response()->json([
            'success' => true,
            'message' => 'Alamat utama diperbarui.',
            'data' => $address,
        ]);
    }

    private function validatePayload(Request $request, ?Address $address = null): array
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $city = City::with('province')->findOrFail($validated['city_id']);

        $validated['label'] = $validated['label'] ?? 'Rumah';
        $validated['province_id'] = $city->province_id;
        $validated['province_name'] = $city->province?->name;
        $validated['city_name'] = $city->full_name;
        $validated['is_default'] = $request->has('is_default')
            ? $request->boolean('is_default')
            : (bool) $address?->is_default;

        // Alamat pertama otomatis menjadi utama.
        if ($request->user()->addresses()->count() === 0) {
            $validated['is_default'] = true;
        }

        return $validated;
    }
}
