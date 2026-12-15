<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CartSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->filled('remember');

        if (Auth::attempt($credentials, $remember)) {
            if ($request->user()->is_blocked) {
                Auth::logout();

                throw ValidationException::withMessages(['email' => ['Akun ini sedang diblokir.']]);
            }
            $request->session()->regenerate();
            $hadSessionCart = ! empty(session('cart'));
            app(CartSyncService::class)->mergeSessionToDatabase($request->user());

            $intended = $request->session()->pull('url.intended', route('products.index'));

            if ($hadSessionCart) {
                $intended = route('checkout.show');
            }

            return redirect($intended)
                ->with('success', 'Selamat datang kembali.');
        }

        throw ValidationException::withMessages([
            'email' => ['Email atau password salah.'],
        ]);
    }

    public function showRegisterForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            report($exception);
        }

        Auth::login($user);
        $request->session()->regenerate();
        app(CartSyncService::class)->mergeSessionToDatabase($user);

        return redirect()->route('products.index')
            ->with('success', 'Akun berhasil dibuat. Selamat berbelanja!');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('products.index')
            ->with('success', 'Kamu sudah keluar dari akun.');
    }
}
