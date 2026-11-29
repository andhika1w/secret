<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Mengelola halaman Profil Saya untuk pembaruan kontak dan kata sandi mandiri.
 */
class ProfilController extends Controller
{
    /**
     * Menampilkan halaman profil pengguna yang sedang masuk.
     */
    public function edit(Request $request): View
    {
        $user = $request->user()->loadMissing('divisi');

        return view('profil.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Memperbarui nomor HP dan alamat milik pengguna sendiri secara terbatas.
     */
    public function updateKontak(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate(
            [
                'no_hp' => ['nullable', 'string', 'max:20'],
                'alamat' => ['nullable', 'string', 'max:500'],
            ],
            [
                'no_hp.max' => 'Nomor HP maksimal 20 karakter.',
                'alamat.max' => 'Alamat maksimal 500 karakter.',
            ],
        );

        $dataLama = [
            'no_hp' => $user->no_hp,
            'alamat' => $user->alamat,
        ];

        $user->update([
            'no_hp' => $validated['no_hp'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'profile_contact_updated',
            modul: 'profil',
            ringkasan: "Memperbarui kontak dan alamat profil sendiri ({$user->name}).",
            entitas: $user,
            dataLama: $dataLama,
            dataBaru: [
                'no_hp' => $user->no_hp,
                'alamat' => $user->alamat,
            ],
            request: $request,
        );

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Data kontak dan alamat berhasil diperbarui.');
    }

    /**
     * Memperbarui kata sandi pengguna setelah verifikasi kata sandi saat ini.
     */
    public function updateSandi(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate(
            [
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
            ],
            [
                'current_password.required' => 'Kata sandi saat ini wajib diisi.',
                'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
                'password.required' => 'Kata sandi baru wajib diisi.',
                'password.min' => 'Kata sandi baru minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
                'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            ],
        );

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'profile_password_updated',
            modul: 'profil',
            ringkasan: "Mengubah kata sandi akun sendiri ({$user->name}).",
            entitas: $user,
            request: $request,
        );

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Kata sandi akun berhasil diperbarui.');
    }
}
