<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\Kontak;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(Kontak::bersihkan($request->only(['email', 'no_hp'])));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            // Cukup salah satu: email atau nomor HP (boleh keduanya).
            'email' => [
                ...Kontak::aturan()['email'],
                'unique:users,email',
            ],

            'no_hp' => [
                ...Kontak::aturan()['no_hp'],
                'unique:users,no_hp',
            ],

            'no_identitas' => ['required', 'digits:16'],

            'status_pernikahan' => Kontak::aturanStatusPernikahan(),

            'password' => [
                'required',
                'confirmed',
                Password::min(8)->numbers()->symbols(),
                'regex:/[A-Z]/',
                'max:72',
            ],
        ], [
            'password.regex' => 'Kata sandi harus mengandung minimal 1 huruf kapital.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'no_hp.unique' => 'Nomor HP ini sudah terdaftar.',
            ...Kontak::pesan(),
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'] ?? null,
                'no_hp' => $validated['no_hp'] ?? null,
                'password' => $validated['password'],
            ]);

            // Role selalu tamu untuk pendaftaran umum.
            $user->assignRole('tamu');

            // Membuat profil tamu yang terhubung dengan akun.
            $user->tamu()->create([
                'nama' => $validated['name'],
                'no_identitas' => $validated['no_identitas'],
                'status_pernikahan' => $validated['status_pernikahan'],
                'no_hp' => $validated['no_hp'] ?? null,
                'email' => $validated['email'] ?? null,
            ]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Pendaftaran berhasil. Selamat datang di '.config('hotel.nama').'!');
    }

    public function showLogin(Request $request)
    {
        if ($request->query('tujuan') === 'ketersediaan') {
            $request->session()->put('url.intended', route(
                'katalog.tersedia', $request->only('tipe_kamar_id')
            ));
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $request->authenticate();
        $request->session()->regenerate();

       return redirect()->intended(route('dashboard'))
        ->with('success', 'Berhasil masuk. Selamat datang!');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Anda berhasil logout.');
    }
}