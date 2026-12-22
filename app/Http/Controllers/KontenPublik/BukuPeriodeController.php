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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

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
        $fotoUntukDihapus = $buku->anggota
            ->pluck('foto_profil')
            ->filter()
            ->values()
            ->all();

        $judul = $buku->judul;
        $buku->delete();

        foreach ($fotoUntukDihapus as $pathFoto) {
            $this->hapusBerkasFotoKhususBuku($pathFoto);
        }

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

        $akunTautan = $request->filled('user_id')
            ? User::query()->with('divisi:id,nama,deskripsi')->find((int) $request->input('user_id'))
            : null;

        $divisiInput = $akunTautan !== null
            ? $this->labelDivisiUntukBuku($akunTautan)
            : trim((string) $request->input('divisi', ''));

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
                'jabatan' => [Rule::requiredIf($akunTautan === null), 'nullable', 'string', 'max:120'],
                'divisi' => [Rule::requiredIf($akunTautan === null), 'nullable', 'string', 'max:120'],
                'angkatan' => ['nullable', 'string', 'max:20'],
                'email' => ['nullable', 'email', 'max:150'],
                'keterangan' => ['nullable', 'string', 'max:600'],
                'urutan' => [
                    'nullable',
                    'integer',
                    'min:0',
                    'max:999',
                    Rule::unique('buku_periode_anggota', 'urutan')
                        ->where(static fn ($query) => $query
                            ->where('buku_periode_id', $buku->id)
                            ->where('divisi', $divisiInput)),
                ],
                'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ],
            [
                'user_id.unique' => 'Anggota tersebut sudah terdaftar di dalam buku periode ini.',
                'urutan.unique' => 'Halaman tersebut sudah terisi.',
                'nama.required' => 'Nama anggota wajib diisi.',
                'jabatan.required' => 'Jabatan anggota wajib diisi.',
                'divisi.required' => 'Bagian / divisi wajib diisi.',
                'email.email' => 'Format surel tidak valid.',
                'foto_profil.image' => 'Berkas foto harus berupa gambar.',
                'foto_profil.max' => 'Ukuran foto maksimal 2 MB.',
            ],
        );

        $pathFoto = null;
        $fotoDiunggahBaru = false;
        if ($request->hasFile('foto_profil')) {
            $pathFoto = $request->file('foto_profil')->store('buku-periode', 'public');
            $fotoDiunggahBaru = true;
        } elseif ($akunTautan !== null) {
            $pathFoto = $akunTautan->foto_profil;
        }

        // Saat tertaut ke akun terdaftar, jabatan & divisi selalu mengikuti data akun asli.
        $jabatanFinal = $akunTautan !== null ? $akunTautan->labelJabatan() : trim((string) $validated['jabatan']);
        $divisiBersih = $akunTautan !== null ? $this->labelDivisiUntukBuku($akunTautan) : trim((string) $validated['divisi']);

        try {
            $entri = DB::transaction(function () use ($buku, $akunTautan, $validated, $jabatanFinal, $divisiBersih, $pathFoto): BukuPeriodeAnggota {
                $bukuTerkunci = BukuPeriode::query()
                    ->whereKey($buku->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($akunTautan !== null && $bukuTerkunci->anggota()->where('user_id', $akunTautan->id)->exists()) {
                    throw ValidationException::withMessages([
                        'user_id' => 'Anggota tersebut sudah terdaftar di dalam buku periode ini.',
                    ]);
                }

                $urutan = isset($validated['urutan']) && $validated['urutan'] !== null
                    ? (int) $validated['urutan']
                    : ((int) $bukuTerkunci->anggota()->where('divisi', $divisiBersih)->max('urutan') + 1);

                $bentrokHalaman = $bukuTerkunci->anggota()
                    ->where('divisi', $divisiBersih)
                    ->where('urutan', $urutan)
                    ->exists();

                if ($bentrokHalaman) {
                    throw ValidationException::withMessages([
                        'urutan' => 'Halaman tersebut sudah terisi.',
                    ]);
                }

                return $bukuTerkunci->anggota()->create([
                    'user_id' => $akunTautan?->id,
                    'nama' => trim($validated['nama']),
                    'jabatan' => $jabatanFinal,
                    'divisi' => $divisiBersih,
                    'angkatan' => ! empty($validated['angkatan']) ? trim((string) $validated['angkatan']) : null,
                    'email' => ! empty($validated['email']) ? trim((string) $validated['email']) : null,
                    'foto_profil' => $pathFoto,
                    'keterangan' => ! empty($validated['keterangan']) ? trim((string) $validated['keterangan']) : null,
                    'urutan' => $urutan,
                ]);
            });
        } catch (Throwable $e) {
            if ($fotoDiunggahBaru) {
                $this->hapusBerkasFotoKhususBuku($pathFoto);
            }

            throw $e;
        }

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

        $tertautAkun = $anggota->user_id !== null;
        $akunTautan = $tertautAkun
            ? User::query()->with('divisi:id,nama,deskripsi')->find($anggota->user_id)
            : null;

        // Jika anggota tertaut ke akun, kunci jabatan & divisi ke data kanonik akun (atau nilai arsip bila akun telah dihapus).
        $divisiTerkunci = $akunTautan !== null
            ? $this->labelDivisiUntukBuku($akunTautan)
            : $anggota->divisi;
        $jabatanTerkunci = $akunTautan !== null
            ? $akunTautan->labelJabatan()
            : $anggota->jabatan;
        $divisiInput = $tertautAkun
            ? $divisiTerkunci
            : trim((string) $request->input('divisi', ''));

        $validated = $request->validate(
            [
                'nama' => ['required', 'string', 'max:150'],
                'jabatan' => [Rule::requiredIf(! $tertautAkun), 'nullable', 'string', 'max:120'],
                'divisi' => [Rule::requiredIf(! $tertautAkun), 'nullable', 'string', 'max:120'],
                'angkatan' => ['nullable', 'string', 'max:20'],
                'email' => ['nullable', 'email', 'max:150'],
                'keterangan' => ['nullable', 'string', 'max:600'],
                'urutan' => [
                    'nullable',
                    'integer',
                    'min:0',
                    'max:999',
                    Rule::unique('buku_periode_anggota', 'urutan')
                        ->where(static fn ($query) => $query
                            ->where('buku_periode_id', $buku->id)
                            ->where('divisi', $divisiInput))
                        ->ignore($anggota->id),
                ],
                'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'hapus_foto' => ['nullable', 'boolean'],
            ],
            [
                'urutan.unique' => 'Halaman tersebut sudah terisi.',
                'nama.required' => 'Nama anggota wajib diisi.',
                'jabatan.required' => 'Jabatan anggota wajib diisi.',
                'divisi.required' => 'Bagian / divisi wajib diisi.',
                'email.email' => 'Format surel tidak valid.',
                'foto_profil.image' => 'Berkas foto harus berupa gambar.',
                'foto_profil.max' => 'Ukuran foto maksimal 2 MB.',
            ],
        );

        $jabatanFinal = $tertautAkun ? $jabatanTerkunci : trim((string) $validated['jabatan']);
        $divisiFinal = $tertautAkun ? $divisiTerkunci : trim((string) $validated['divisi']);

        $fotoLama = $anggota->foto_profil;
        $fotoBaru = $fotoLama;
        $fotoDiunggahBaru = false;
        $hapusFotoLama = false;

        if ($request->hasFile('foto_profil')) {
            $fotoBaru = $request->file('foto_profil')->store('buku-periode', 'public');
            $fotoDiunggahBaru = true;
            $hapusFotoLama = true;
        } elseif ($request->boolean('hapus_foto')) {
            $hapusFotoLama = true;
            $fotoBaru = null;
        }

        try {
            DB::transaction(function () use ($buku, $anggota, $validated, $jabatanFinal, $divisiFinal, $fotoBaru): void {
                $bukuTerkunci = BukuPeriode::query()
                    ->whereKey($buku->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $urutanFinal = isset($validated['urutan']) && $validated['urutan'] !== null
                    ? (int) $validated['urutan']
                    : (int) $anggota->urutan;

                $bentrokHalaman = $bukuTerkunci->anggota()
                    ->where('id', '!=', $anggota->id)
                    ->where('divisi', $divisiFinal)
                    ->where('urutan', $urutanFinal)
                    ->exists();

                if ($bentrokHalaman) {
                    throw ValidationException::withMessages([
                        'urutan' => 'Halaman tersebut sudah terisi.',
                    ]);
                }

                $anggota->update([
                    'nama' => trim($validated['nama']),
                    'jabatan' => $jabatanFinal,
                    'divisi' => $divisiFinal,
                    'angkatan' => ! empty($validated['angkatan']) ? trim((string) $validated['angkatan']) : null,
                    'email' => ! empty($validated['email']) ? trim((string) $validated['email']) : null,
                    'foto_profil' => $fotoBaru,
                    'keterangan' => ! empty($validated['keterangan']) ? trim((string) $validated['keterangan']) : null,
                    'urutan' => $urutanFinal,
                ]);
            });
        } catch (Throwable $e) {
            if ($fotoDiunggahBaru) {
                $this->hapusBerkasFotoKhususBuku($fotoBaru);
            }

            throw $e;
        }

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
        $fotoUntukDihapus = $anggota->foto_profil;
        $anggota->delete();

        $this->hapusBerkasFotoKhususBuku($fotoUntukDihapus);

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
        return DB::transaction(function () use ($buku): int {
            $bukuTerkunci = BukuPeriode::query()
                ->whereKey($buku->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $sudahAdaUserIds = $bukuTerkunci->anggota()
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

            // Penomoran halaman dihitung terpisah per divisi agar konsisten dengan storeAnggota().
            $urutanPerDivisi = $bukuTerkunci->anggota()
                ->selectRaw('divisi, MAX(urutan) as max_urutan')
                ->groupBy('divisi')
                ->pluck('max_urutan', 'divisi')
                ->map(static fn ($nilai): int => (int) $nilai)
                ->all();

            $jumlahBaru = 0;

            foreach ($daftarUser as $akun) {
                if (in_array($akun->id, $sudahAdaUserIds, true)) {
                    continue;
                }

                $namaDivisi = $this->labelDivisiUntukBuku($akun);
                $urutanPerDivisi[$namaDivisi] = ($urutanPerDivisi[$namaDivisi] ?? 0) + 1;

                if ($akun->peran->isSuperadmin()) {
                    $keterangan = 'Pembimbing dan pengawas akademik yang membina arah kelembagaan Biro TI.';
                } elseif (in_array($akun->peran, [Peran::Ketua, Peran::BhpSekretaris, Peran::BhpBendahara], true) || $akun->divisi === null) {
                    $keterangan = 'Jajaran pengurus harian yang memimpin koordinasi dan tata kelola Biro TI.';
                } else {
                    $keterangan = $akun->divisi->deskripsi ?: "Unit kerja fungsional Divisi {$akun->divisi->nama} Biro TI.";
                }

                $bukuTerkunci->anggota()->create([
                    'user_id' => $akun->id,
                    'nama' => $akun->name,
                    'jabatan' => $akun->labelJabatan(),
                    'divisi' => $namaDivisi,
                    'angkatan' => $akun->tahunAngkatan(),
                    'email' => $akun->email,
                    'foto_profil' => $akun->foto_profil,
                    'keterangan' => $keterangan,
                    'urutan' => $urutanPerDivisi[$namaDivisi],
                ]);

                $jumlahBaru++;
            }

            return $jumlahBaru;
        });
    }

    /**
     * Menentukan label bab/divisi kanonik untuk sebuah akun pada buku periode.
     */
    private function labelDivisiUntukBuku(User $akun): string
    {
        if ($akun->peran->isSuperadmin()) {
            return 'Pembina & Penasihat';
        }

        if (in_array($akun->peran, [Peran::Ketua, Peran::BhpSekretaris, Peran::BhpBendahara], true) || $akun->divisi === null) {
            return 'Badan Pengurus Harian';
        }

        return 'Divisi '.$akun->divisi->nama;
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
