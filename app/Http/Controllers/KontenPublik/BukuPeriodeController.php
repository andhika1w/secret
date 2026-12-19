<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\BukuPeriode;
use App\Models\BukuPeriodeAnggota;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengelola edisi Buku Periode (arsip tahunan pengurus & anggota) secara manual di Panel Konten Publik.
 */
class BukuPeriodeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah edisi buku periode.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:120'],
                'periode' => ['required', 'string', 'max:30'],
                'subjudul' => ['nullable', 'string', 'max:160'],
                'deskripsi' => ['nullable', 'string', 'max:600'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
                'impor_anggota_aktif' => ['nullable', 'boolean'],
            ],
            [
                'judul.required' => 'Judul buku wajib diisi.',
                'periode.required' => 'Label periode (contoh: 2026/2027) wajib diisi.',
            ],
        );

        $periode = trim($validated['periode']);

        $buku = BukuPeriode::query()->create([
            'judul' => trim($validated['judul']),
            'periode' => $periode,
            'subjudul' => ! empty($validated['subjudul'])
                ? trim((string) $validated['subjudul'])
                : 'Edisi Periode '.$periode,
            'deskripsi' => ! empty($validated['deskripsi']) ? trim((string) $validated['deskripsi']) : null,
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
            'dibuat_oleh' => $user->id,
        ]);

        $jumlahDiimpor = 0;
        if ($request->boolean('impor_anggota_aktif')) {
            $jumlahDiimpor = $this->salinAnggotaAktifKeBuku($buku);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_created',
            modul: 'konten_publik',
            ringkasan: "Menambahkan edisi buku \"{$buku->judul}\" ({$buku->periode}) dengan {$jumlahDiimpor} anggota awal.",
            entitas: $buku,
            request: $request,
        );

        $pesan = "Edisi buku \"{$buku->judul}\" ({$buku->periode}) berhasil ditambahkan.";
        if ($jumlahDiimpor > 0) {
            $pesan .= " {$jumlahDiimpor} pengurus & anggota aktif otomatis disalin ke dalam buku.";
        }

        return redirect()
            ->route('konten-publik.index', ['tab' => 'buku', 'buku' => $buku->id])
            ->with('status', $pesan);
    }

    public function update(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah edisi buku periode.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:120'],
                'periode' => ['required', 'string', 'max:30'],
                'subjudul' => ['nullable', 'string', 'max:160'],
                'deskripsi' => ['nullable', 'string', 'max:600'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'judul.required' => 'Judul buku wajib diisi.',
                'periode.required' => 'Label periode wajib diisi.',
            ],
        );

        $periode = trim($validated['periode']);

        $buku->update([
            'judul' => trim($validated['judul']),
            'periode' => $periode,
            'subjudul' => ! empty($validated['subjudul'])
                ? trim((string) $validated['subjudul'])
                : 'Edisi Periode '.$periode,
            'deskripsi' => ! empty($validated['deskripsi']) ? trim((string) $validated['deskripsi']) : null,
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif'),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui edisi buku \"{$buku->judul}\" ({$buku->periode}).",
            entitas: $buku,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'buku', 'buku' => $buku->id])
            ->with('status', "Edisi buku \"{$buku->judul}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus edisi buku periode.');
        }

        $buku->loadMissing('anggota');
        foreach ($buku->anggota as $item) {
            $this->hapusBerkasFotoKhususBuku($item->foto_profil);
        }

        $judul = $buku->judul;
        $buku->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus edisi buku \"{$judul}\".",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'buku'])
            ->with('status', "Edisi buku \"{$judul}\" berhasil dihapus.");
    }

    public function imporAktif(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengimpor anggota ke buku periode.');
        }

        $jumlahBaru = $this->salinAnggotaAktifKeBuku($buku);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_imported_active',
            modul: 'konten_publik',
            ringkasan: "Mengimpor {$jumlahBaru} anggota aktif ke edisi buku \"{$buku->judul}\".",
            entitas: $buku,
            request: $request,
        );

        $pesan = $jumlahBaru > 0
            ? "{$jumlahBaru} pengurus & anggota aktif baru berhasil disalin ke buku \"{$buku->judul}\"."
            : "Seluruh pengurus & anggota aktif saat ini sudah terdaftar di buku \"{$buku->judul}\".";

        return redirect()
            ->route('konten-publik.index', ['tab' => 'buku', 'buku' => $buku->id])
            ->with('status', $pesan);
    }

    public function storeAnggota(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah anggota pada buku periode.');
        }

        $validated = $request->validate(
            [
                'user_id' => [
                    'nullable',
                    'integer',
                    'exists:users,id',
                    Rule::unique('buku_periode_anggota', 'user_id')
                        ->where(static fn ($query) => $query->where('buku_periode_id', $buku->id)),
                ],
                'nama' => ['required', 'string', 'max:150'],
                'jabatan' => ['required', 'string', 'max:120'],
                'divisi' => ['required', 'string', 'max:120'],
                'angkatan' => ['nullable', 'string', 'max:20'],
                'email' => ['nullable', 'string', 'max:150'],
                'keterangan' => ['nullable', 'string', 'max:600'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ],
            [
                'user_id.unique' => 'Anggota tersebut sudah terdaftar di dalam buku periode ini.',
                'nama.required' => 'Nama anggota wajib diisi.',
                'jabatan.required' => 'Jabatan anggota wajib diisi.',
                'divisi.required' => 'Bagian / divisi wajib diisi.',
                'foto_profil.image' => 'Berkas foto harus berupa gambar.',
                'foto_profil.max' => 'Ukuran foto maksimal 2 MB.',
            ],
        );

        $pathFoto = null;
        if ($request->hasFile('foto_profil')) {
            $pathFoto = $request->file('foto_profil')->store('buku-periode', 'public');
        } elseif (! empty($validated['user_id'])) {
            $akun = User::query()->find((int) $validated['user_id']);
            $pathFoto = $akun?->foto_profil;
        }

        $urutan = isset($validated['urutan']) && $validated['urutan'] !== null
            ? (int) $validated['urutan']
            : ((int) $buku->anggota()->max('urutan') + 1);

        $entri = $buku->anggota()->create([
            'user_id' => ! empty($validated['user_id']) ? (int) $validated['user_id'] : null,
            'nama' => trim($validated['nama']),
            'jabatan' => trim($validated['jabatan']),
            'divisi' => trim($validated['divisi']),
            'angkatan' => ! empty($validated['angkatan']) ? trim((string) $validated['angkatan']) : null,
            'email' => ! empty($validated['email']) ? trim((string) $validated['email']) : null,
            'foto_profil' => $pathFoto,
            'keterangan' => ! empty($validated['keterangan']) ? trim((string) $validated['keterangan']) : null,
            'urutan' => $urutan,
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_member_added',
            modul: 'konten_publik',
            ringkasan: "Menambahkan {$entri->nama} ({$entri->jabatan}) ke buku \"{$buku->judul}\".",
            entitas: $entri,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'buku', 'buku' => $buku->id])
            ->with('status', "{$entri->nama} berhasil ditambahkan ke buku \"{$buku->judul}\".");
    }

    public function updateAnggota(Request $request, BukuPeriode $buku, BukuPeriodeAnggota $anggota): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah anggota pada buku periode.');
        }

        if ($anggota->buku_periode_id !== $buku->id) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validate(
            [
                'nama' => ['required', 'string', 'max:150'],
                'jabatan' => ['required', 'string', 'max:120'],
                'divisi' => ['required', 'string', 'max:120'],
                'angkatan' => ['nullable', 'string', 'max:20'],
                'email' => ['nullable', 'string', 'max:150'],
                'keterangan' => ['nullable', 'string', 'max:600'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'hapus_foto' => ['nullable', 'boolean'],
            ],
            [
                'nama.required' => 'Nama anggota wajib diisi.',
                'jabatan.required' => 'Jabatan anggota wajib diisi.',
                'divisi.required' => 'Bagian / divisi wajib diisi.',
                'foto_profil.image' => 'Berkas foto harus berupa gambar.',
                'foto_profil.max' => 'Ukuran foto maksimal 2 MB.',
            ],
        );

        $fotoLama = $anggota->foto_profil;
        $fotoBaru = $fotoLama;
        $hapusFotoLama = false;

        if ($request->hasFile('foto_profil')) {
            $fotoBaru = $request->file('foto_profil')->store('buku-periode', 'public');
            $hapusFotoLama = true;
        } elseif ($request->boolean('hapus_foto')) {
            $hapusFotoLama = true;
            $fotoBaru = null;
        }

        $anggota->update([
            'nama' => trim($validated['nama']),
            'jabatan' => trim($validated['jabatan']),
            'divisi' => trim($validated['divisi']),
            'angkatan' => ! empty($validated['angkatan']) ? trim((string) $validated['angkatan']) : null,
            'email' => ! empty($validated['email']) ? trim((string) $validated['email']) : null,
            'foto_profil' => $fotoBaru,
            'keterangan' => ! empty($validated['keterangan']) ? trim((string) $validated['keterangan']) : null,
            'urutan' => (int) ($validated['urutan'] ?? $anggota->urutan),
        ]);

        if ($hapusFotoLama && $fotoLama !== $fotoBaru) {
            $this->hapusBerkasFotoKhususBuku($fotoLama);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_member_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui data {$anggota->nama} pada buku \"{$buku->judul}\".",
            entitas: $anggota,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'buku', 'buku' => $buku->id])
            ->with('status', "Data {$anggota->nama} di buku \"{$buku->judul}\" berhasil diperbarui.");
    }

    public function destroyAnggota(Request $request, BukuPeriode $buku, BukuPeriodeAnggota $anggota): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus anggota dari buku periode.');
        }

        if ($anggota->buku_periode_id !== $buku->id) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $nama = $anggota->nama;
        $this->hapusBerkasFotoKhususBuku($anggota->foto_profil);
        $anggota->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_member_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus {$nama} dari buku \"{$buku->judul}\".",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'buku', 'buku' => $buku->id])
            ->with('status', "{$nama} berhasil dihapus dari buku \"{$buku->judul}\".");
    }

    /**
     * Menyalin seluruh pengurus & anggota aktif saat ini sebagai snapshot ke buku periode.
     */
    private function salinAnggotaAktifKeBuku(BukuPeriode $buku): int
    {
        $sudahAdaUserIds = $buku->anggota()
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->all();

        $daftarUser = User::query()
            ->with('divisi:id,nama,deskripsi')
            ->where('aktif', true)
            ->orderByRaw("CASE peran
                WHEN 'ketua' THEN 1
                WHEN 'bhp_sekretaris' THEN 2
                WHEN 'bhp_bendahara' THEN 3
                WHEN 'ketua_divisi' THEN 4
                WHEN 'anggota' THEN 5
                WHEN 'superadmin_pembimbing' THEN 6
                WHEN 'superadmin_kaprodi' THEN 7
                ELSE 8 END")
            ->orderBy('divisi_id')
            ->orderBy('name')
            ->get();

        $urutan = (int) $buku->anggota()->max('urutan');
        $jumlahBaru = 0;

        foreach ($daftarUser as $akun) {
            if (in_array($akun->id, $sudahAdaUserIds, true)) {
                continue;
            }

            $urutan++;
            $isPembina = $akun->peran->isSuperadmin();
            $isBph = in_array($akun->peran, [Peran::Ketua, Peran::BhpSekretaris, Peran::BhpBendahara], true);

            if ($isPembina) {
                $namaDivisi = 'Pembina & Penasihat';
                $keterangan = 'Pembimbing dan pengawas akademik yang membina arah kelembagaan Biro TI.';
            } elseif ($isBph || $akun->divisi === null) {
                $namaDivisi = 'Badan Pengurus Harian';
                $keterangan = 'Jajaran pengurus harian yang memimpin koordinasi dan tata kelola Biro TI.';
            } else {
                $namaDivisi = 'Divisi '.$akun->divisi->nama;
                $keterangan = $akun->divisi->deskripsi ?: "Unit kerja fungsional Divisi {$akun->divisi->nama} Biro TI.";
            }

            $buku->anggota()->create([
                'user_id' => $akun->id,
                'nama' => $akun->name,
                'jabatan' => $akun->labelJabatan(),
                'divisi' => $namaDivisi,
                'angkatan' => $akun->tahunAngkatan(),
                'email' => $akun->email,
                'foto_profil' => $akun->foto_profil,
                'keterangan' => $keterangan,
                'urutan' => $urutan,
            ]);

            $jumlahBaru++;
        }

        return $jumlahBaru;
    }

    /**
     * Hanya menghapus file yang memang diunggah khusus di folder buku-periode/ agar foto profil akun tidak ikut terhapus.
     */
    private function hapusBerkasFotoKhususBuku(?string $path): void
    {
        if ($path && str_starts_with($path, 'buku-periode/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
