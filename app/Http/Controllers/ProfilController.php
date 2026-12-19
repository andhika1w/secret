<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
     * Mengunggah atau mengganti foto profil milik pengguna sendiri.
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate(
            [
                'foto_profil' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ],
            [
                'foto_profil.required' => 'Silakan pilih berkas foto profil terlebih dahulu.',
                'foto_profil.image' => 'Berkas yang diunggah harus berupa gambar.',
                'foto_profil.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
                'foto_profil.max' => 'Ukuran foto profil maksimal 2 MB.',
            ],
        );

        $fotoLama = $user->foto_profil;
        $pathBaru = $validated['foto_profil']->store('foto-profil', 'public');

        $user->update([
            'foto_profil' => $pathBaru,
        ]);

        if ($fotoLama && Storage::disk('public')->exists($fotoLama)) {
            Storage::disk('public')->delete($fotoLama);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'profile_photo_updated',
            modul: 'profil',
            ringkasan: "Memperbarui foto profil sendiri ({$user->name}).",
            entitas: $user,
            request: $request,
        );

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Foto profil berhasil diperbarui.');
    }

    /**
     * Menghapus foto profil milik pengguna sendiri.
     */
    public function destroyFoto(Request $request): RedirectResponse
    {
        $user = $request->user();
        $fotoLama = $user->foto_profil;

        if ($fotoLama) {
            if (Storage::disk('public')->exists($fotoLama)) {
                Storage::disk('public')->delete($fotoLama);
            }

            $user->update([
                'foto_profil' => null,
            ]);

            LogAktivitas::catat(
                pelaku: $user,
                aksi: 'profile_photo_deleted',
                modul: 'profil',
                ringkasan: "Menghapus foto profil sendiri ({$user->name}).",
                entitas: $user,
                request: $request,
            );
        }

        return redirect()
            ->route('profil.edit')
            ->with('status', 'Foto profil berhasil dihapus.');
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

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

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
