<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

class ContactController extends Controller
{
    /**
     * Menampilkan halaman Kontak Kami.
     */
    public function index(): View
    {
        return view('kontak');
    }

    /**
     * Memproses pengiriman pesan dari form Kontak Kami.
     */
    public function store(Request $request): RedirectResponse
    {
        $throttleKey = 'contact-submit:'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput()
                ->withErrors([
                    'message' => "Terlalu banyak pengiriman pesan. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'subject.required' => 'Subjek pesan wajib diisi.',
            'message.required' => 'Isi pesan wajib diisi.',
        ]);

        RateLimiter::hit($throttleKey, 60);

        if (Schema::hasTable('contact_messages')) {
            DB::table('contact_messages')->insert([
                'name' => strip_tags($validated['name']),
                'email' => $validated['email'],
                'phone' => $validated['phone'] ? strip_tags($validated['phone']) : null,
                'subject' => strip_tags($validated['subject']),
                'message' => strip_tags($validated['message']),
                'is_read' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('status', 'Terima kasih! Pesan Anda telah berhasil dikirim ke Unit Penjaminan Mutu FICT.');
    }
}
