<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\PengurusIntiPublik;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PengurusIntiPublikController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengelola Pengurus Inti.');
        }

        $daftarPengurus = PengurusIntiPublik::query()
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $daftarAkun = User::query()
            ->where('aktif', true)
            ->whereIn('peran', [
                Peran::Ketua->value,
                Peran::BhpSekretaris->value,
                Peran::BhpBendahara->value,
                Peran::KetuaDivisi->value,
            ])
            ->orderByRaw("CASE peran
                WHEN 'ketua' THEN 1
                WHEN 'bhp_sekretaris' THEN 2
                WHEN 'bhp_bendahara' THEN 3
                WHEN 'ketua_divisi' THEN 4
                ELSE 5 END")
            ->orderBy('name')
            ->get(['id', 'name', 'peran', 'jabatan']);

        return view('konten-publik.pengurus-inti', [
            'daftarPengurus' => $daftarPengurus,
            'daftarAkun' => $daftarAkun,
            'pakaiDefault' => $daftarPengurus->isEmpty(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah Pengurus Inti.');
        }

        $validated = $request->validate(
            [
                'user_id' => ['nullable', 'integer', 'exists:users,id'],
                'nama' => ['required', 'string', 'max:150'],
                'jabatan' => ['required', 'string', 'max:120'],
                'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'nama.required' => 'Nama pengurus wajib diisi.',
                'jabatan.required' => 'Jabatan pengurus wajib diisi.',
                'foto.image' => 'Berkas foto harus berupa gambar (JPG, PNG, atau WEBP).',
                'foto.max' => 'Ukuran foto maksimal 4 MB.',
            ],
        );

        $pathFoto = null;
        if ($request->hasFile('foto')) {
            $pathFoto = $request->file('foto')->store('pengurus-inti', 'public');
        }

        $urutan = isset($validated['urutan']) && $validated['urutan'] !== null
            ? (int) $validated['urutan']
            : ((int) PengurusIntiPublik::query()->max('urutan') + 1);

        try {
            $entri = PengurusIntiPublik::query()->create([
                'user_id' => $validated['user_id'] ?? null,
                'nama' => trim($validated['nama']),
                'jabatan' => trim($validated['jabatan']),
                'foto' => $pathFoto,
                'urutan' => $urutan,
                'aktif' => $request->boolean('aktif', true),
            ]);
        } catch (Throwable $e) {
            $this->hapusBerkasFoto($pathFoto);

            throw $e;
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_leadership_created',
            modul: 'konten_publik',
            ringkasan: "Menambahkan \"{$entri->nama}\" ({$entri->jabatan}) ke daftar Pengurus Inti publik.",
            entitas: $entri,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.pengurus-inti.index')
            ->with('status', "\"{$entri->nama}\" berhasil ditambahkan ke Pengurus Inti.");
    }

    public function imporAktif(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengimpor Pengurus Inti.');
        }

        $sudahAdaUserIds = PengurusIntiPublik::query()
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->all();

        $daftarAkun = User::query()
            ->where('aktif', true)
            ->whereIn('peran', [
                Peran::Ketua->value,
                Peran::BhpSekretaris->value,
                Peran::BhpBendahara->value,
                Peran::KetuaDivisi->value,
            ])
            ->orderByRaw("CASE peran
                WHEN 'ketua' THEN 1
                WHEN 'bhp_sekretaris' THEN 2
                WHEN 'bhp_bendahara' THEN 3
                WHEN 'ketua_divisi' THEN 4
                ELSE 5 END")
            ->orderBy('divisi_id')
            ->orderBy('name')
            ->get();

        $urutan = (int) PengurusIntiPublik::query()->max('urutan');
        $jumlah = 0;

        foreach ($daftarAkun as $akun) {
            if (in_array($akun->id, $sudahAdaUserIds, true)) {
                continue;
            }

            $urutan++;
            PengurusIntiPublik::query()->create([
                'user_id' => $akun->id,
                'nama' => $akun->name,
                'jabatan' => $akun->labelJabatan(),
                'foto' => null,
                'urutan' => $urutan,
                'aktif' => true,
            ]);
            $jumlah++;
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_leadership_imported',
            modul: 'konten_publik',
            ringkasan: "Mengimpor {$jumlah} akun pengurus aktif ke daftar Pengurus Inti publik.",
            request: $request,
        );

        $pesan = $jumlah > 0
            ? "{$jumlah} pengurus inti aktif berhasil disalin (foto dikosongkan agar bisa diunggah manual)."
            : 'Seluruh pengurus inti aktif sudah terdaftar di daftar.';

        return redirect()
            ->route('konten-publik.pengurus-inti.index')
            ->with('status', $pesan);
    }

    public function update(Request $request, PengurusIntiPublik $pengurusInti): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah Pengurus Inti.');
        }

        $validated = $request->validate(
            [
                'nama' => ['required', 'string', 'max:150'],
                'jabatan' => ['required', 'string', 'max:120'],
                'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'hapus_foto' => ['nullable', 'boolean'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'nama.required' => 'Nama pengurus wajib diisi.',
                'jabatan.required' => 'Jabatan pengurus wajib diisi.',
                'foto.image' => 'Berkas foto harus berupa gambar (JPG, PNG, atau WEBP).',
                'foto.max' => 'Ukuran foto maksimal 4 MB.',
            ],
        );

        $fotoLama = $pengurusInti->foto;
        $fotoBaru = $fotoLama;
        $diunggahBaru = false;
        $hapusFotoLama = false;

        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')->store('pengurus-inti', 'public');
            $diunggahBaru = true;
            $hapusFotoLama = true;
        } elseif ($request->boolean('hapus_foto')) {
            $fotoBaru = null;
            $hapusFotoLama = true;
        }

        try {
            $pengurusInti->update([
                'nama' => trim($validated['nama']),
                'jabatan' => trim($validated['jabatan']),
                'foto' => $fotoBaru,
                'urutan' => (int) ($validated['urutan'] ?? $pengurusInti->urutan),
                'aktif' => $request->boolean('aktif'),
            ]);
        } catch (Throwable $e) {
            if ($diunggahBaru) {
                $this->hapusBerkasFoto($fotoBaru);
            }

            throw $e;
        }

        if ($hapusFotoLama && $fotoLama !== $fotoBaru) {
            $this->hapusBerkasFoto($fotoLama);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_leadership_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui data Pengurus Inti publik \"{$pengurusInti->nama}\".",
            entitas: $pengurusInti,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.pengurus-inti.index')
            ->with('status', "Data \"{$pengurusInti->nama}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, PengurusIntiPublik $pengurusInti): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus Pengurus Inti.');
        }

        $nama = $pengurusInti->nama;
        $fotoLama = $pengurusInti->foto;
        $pengurusInti->delete();

        $this->hapusBerkasFoto($fotoLama);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_leadership_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus \"{$nama}\" dari daftar Pengurus Inti publik.",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.pengurus-inti.index')
            ->with('status', "\"{$nama}\" berhasil dihapus dari Pengurus Inti.");
    }

    private function hapusBerkasFoto(?string $path): void
    {
        if ($path && str_starts_with($path, 'pengurus-inti/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
