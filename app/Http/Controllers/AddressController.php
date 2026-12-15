<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest()->get();

        return view('addresses.index', compact('addresses'));
    }

    public function create(): View
    {
        return view('addresses.form', ['address' => new Address()]);
    }

    public function edit(Request $request, int $address): View
    {
        $address = $request->user()->addresses()->findOrFail($address);

        return view('addresses.form', compact('address'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedAddress($request);
        $request->user()->addresses()->create($validated);

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil ditambahkan.');
    }

    public function update(Request $request, int $address): RedirectResponse
    {
        $address = $request->user()->addresses()->findOrFail($address);
        $address->update($this->validatedAddress($request));

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil diperbarui.');
    }

    public function destroy(Request $request, int $address): RedirectResponse
    {
        $address = $request->user()->addresses()->findOrFail($address);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->latest()->first()?->update(['is_default' => true]);
        }

        return redirect()->route('addresses.index')->with('success', 'Alamat berhasil dihapus.');
    }

    public function setDefault(Request $request, int $address): RedirectResponse
    {
        $address = $request->user()->addresses()->findOrFail($address);
        $address->update(['is_default' => true]);

        return redirect()->route('addresses.index')->with('success', 'Alamat utama diperbarui.');
    }

    private function validatedAddress(Request $request): array
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:2000'],
            'province_id' => ['required', 'integer', 'exists:provinces,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $city = City::query()->with('province')
            ->where('province_id', $validated['province_id'])
            ->findOrFail($validated['city_id']);

        $validated['label'] = trim($validated['label'] ?? '') ?: 'Rumah';
        $validated['province_name'] = $city->province?->name;
        $validated['city_name'] = $city->full_name;
        $validated['province_code'] = null;
        $validated['city_code'] = null;
        $validated['is_default'] = $request->boolean('is_default')
            || $request->user()->addresses()->count() === 0;

        return $validated;
    }
}
