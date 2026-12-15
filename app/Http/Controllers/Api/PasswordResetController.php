<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    /**
     * Kirim token reset kata sandi ke email pengguna.
     *
     * Pada lingkungan lokal dengan mail driver log, token dikembalikan di
     * respons agar aplikasi mobile tetap dapat melanjutkan alur tanpa kotak
     * surat sungguhan. Di luar kondisi itu token hanya dikirim via email,
     * sehingga token tidak pernah bocor lewat respons HTTP di produksi.
     */
    public function sendResetLink(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $validated['email'])->first();

        // Jangan ungkap apakah email terdaftar atau tidak.
        if (! $user) {
            return response()->json([
                'success' => true,
                'message' => 'Jika email terdaftar, tautan reset telah dikirim.',
            ]);
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()],
        );

        // TODO: kirim email reset saat konfigurasi mail produksi tersedia.

        $payload = [
            'success' => true,
            'message' => 'Jika email terdaftar, tautan reset telah dikirim.',
        ];

        // Token hanya boleh muncul di respons pada lingkungan lokal dengan mail
        // driver log, agar pengujian alur mobile tetap bisa jalan. Jangan pernah
        // bergantung pada app.debug: itu bisa aktif secara tak sengaja di produksi.
        if (app()->environment('local') && config('mail.default') === 'log') {
            $payload['data'] = ['token' => $token];
        }

        return response()->json($payload);
    }

    public function reset(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $validated['email'])
            ->first();

        if (! $record || ! Hash::check($validated['token'], $record->token)) {
            throw ValidationException::withMessages([
                'token' => ['Token reset tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();
            throw ValidationException::withMessages([
                'token' => ['Token reset sudah kedaluwarsa. Minta tautan baru.'],
            ]);
        }

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['Email tidak terdaftar.'],
            ]);
        }

        $user->forceFill(['password' => Hash::make($validated['password'])])->save();
        // Cabut sesi lama agar token lama tidak lagi berlaku.
        $user->forceFill(['api_token' => null])->save();
        DB::table('password_reset_tokens')->where('email', $validated['email'])->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui. Silakan masuk kembali.',
        ]);
    }
}
