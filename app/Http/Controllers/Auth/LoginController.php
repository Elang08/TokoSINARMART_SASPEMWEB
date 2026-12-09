<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->dashboardRoute(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Username atau email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $pengguna = Pengguna::query()
            ->where('username', $credentials['login'])
            ->orWhere('email', $credentials['login'])
            ->first();

        if (! $pengguna || ! Hash::check($credentials['password'], $pengguna->password_hash)) {
            throw ValidationException::withMessages([
                'login' => 'Username/email atau password salah.',
            ]);
        }

        if (! $pengguna->aktif) {
            throw ValidationException::withMessages([
                'login' => 'Akun ini sudah dinonaktifkan. Hubungi pemilik toko.',
            ]);
        }

        Auth::login($pengguna);
        $request->session()->regenerate();

        return redirect()->intended(route($this->dashboardRoute($pengguna)))
            ->with('success', 'Selamat datang, '.$pengguna->nama.'.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil logout.');
    }

    public static function dashboardRoute(Pengguna $pengguna): string
    {
        return match ($pengguna->peran) {
            'pemilik' => 'pemilik.dashboard',
            'admin_gudang' => 'gudang.dashboard',
            'kasir' => 'kasir.dashboard',
            'pemasok' => 'pemasok.dashboard',
            default => 'login',
        };
    }
}
