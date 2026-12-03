<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Menampilkan halaman login admin.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && (Auth::user()?->role ?? '') === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    /**
     * Memproses percobaan login admin (menggunakan username atau email).
     */
    public function login(Request $request): RedirectResponse
    {
        if ($request->has('email') && ! $request->has('username')) {
            $request->merge(['username' => $request->input('email')]);
        }

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['username']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors([
                    'username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $remember = $request->boolean('remember');
        $loginValue = $validated['username'];
        $password = $validated['password'];

        $authenticated = Auth::attempt(['name' => $loginValue, 'password' => $password], $remember)
            || Auth::attempt(['email' => $loginValue, 'password' => $password], $remember);

        if ($authenticated) {
            if ((Auth::user()?->role ?? '') !== 'admin') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                RateLimiter::hit($throttleKey, 60);

                return back()
                    ->withInput($request->only('username', 'remember'))
                    ->withErrors([
                        'username' => 'Akun Anda tidak memiliki hak akses Administrator.',
                    ]);
            }

            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        return back()
            ->withInput($request->only('username', 'remember'))
            ->withErrors([
                'username' => 'Username atau password yang dimasukkan tidak sesuai.',
            ]);
    }

    /**
     * Mengeluarkan pengguna dari sesi (logout).
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil keluar dari sistem.');
    }
}
