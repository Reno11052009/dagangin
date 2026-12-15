<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SellerApiController extends Controller
{
    public function register(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama_toko' => 'required|string|max:255',
            'alamat' => 'required|string',
            'city_id' => 'required|integer|exists:cities,id',
            'no_telp' => 'required|string|max:20',
            'email' => 'required|email|max:255|unique:sellers,email',
        ]);

        $seller = DB::transaction(function () use ($user, $validated) {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($lockedUser->seller()->exists()) {
                return null;
            }

            $city = City::with('province')->findOrFail($validated['city_id']);
            $validated['city_name'] = $city->full_name;

            return $lockedUser->seller()->create($validated);
        });

        if (! $seller) {
            return response()->json([
                'success' => false,
                'message' => 'User sudah menjadi seller.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mendaftar sebagai seller.',
            'data' => $seller,
        ], 201);
    }
}
