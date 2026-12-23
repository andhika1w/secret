<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\BukuPeriode;
use App\Models\BukuPeriodeAnggota;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mengelola edisi Buku Divisi / Buku Periode secara lengkap di Panel Konten Publik.
 */
class BukuPeriodeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengelola buku divisi.');
        }

        $daftarDivisi = Divisi::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'deskripsi']);

        $deskripsiPerLabel = [];
        foreach ($daftarDivisi as $div) {
            $ket = $div->deskripsi ?: "Unit kerja fungsional Divisi {$div->nama} Biro TI.";
            $deskripsiPerLabel[mb_strtolower('Divisi '.$div->nama)] = $ket;
            $deskripsiPerLabel[mb_strtolower($div->nama)] = $ket;
        }

        $daftarBukuPeriode = BukuPeriode::query()
            ->with('anggota')
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderByDesc('periode')
            ->orderByDesc('id')
            ->get();

        $daftarAkunPilihan = User::query()
            ->with('divisi:id,nama,deskripsi')
            ->orderByDesc('aktif')
            ->orderBy('name')
            ->get(['id', 'divisi_id', 'name', 'email', 'peran', 'jabatan', 'nim', 'periode_aktif', 'aktif']);

        $bukuTerbukaId = (int) $request->query('buku', $daftarBukuPeriode->first()?->id ?? 0);

        $flipbookPreviewById = $daftarBukuPeriode
            ->mapWithKeys(static fn (BukuPeriode $b): array => [
                (int) $b->id => $b->toFlipbookPayload($deskripsiPerLabel),
            ])
            ->all();

        return view('konten-publik.buku', [
            'daftarDivisi' => $daftarDivisi,
            'daftarBukuPeriode' => $daftarBukuPeriode,
            'daftarAkunPilihan' => $daftarAkunPilihan,
            'bukuTerbukaId' => $bukuTerbukaId,
            'flipbookPreviewById' => $flipbookPreviewById,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah edisi buku.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:120'],
                'periode' => ['required', 'string', 'max:30'],
                'subjudul' => ['nullable', 'string', 'max:160'],
                'deskripsi' => ['nullable', 'string', 'max:600'],
                'tema_sampul' => ['nullable', 'string', Rule::in(array_keys(BukuPeriode::TEMA_SAMPUL))],
                'gambar_sampul' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
                'impor_anggota_aktif' => ['nullable', 'boolean'],
            ],
            [
                'judul.required' => 'Judul buku wajib diisi.',
                'periode.required' => 'Label sampul utama / periode wajib diisi.',
                'gambar_sampul.image' => 'Berkas sampul harus berupa gambar (JPG, PNG, atau WEBP).',
                'gambar_sampul.max' => 'Ukuran gambar sampul maksimal 4 MB.',
            ],
        );

        $periode = trim($validated['periode']);
        $pathSampul = $request->hasFile('gambar_sampul')
            ? $request->file('gambar_sampul')->store('buku-sampul', 'public')
            : null;

        try {
            $buku = BukuPeriode::query()->create([
                'judul' => trim($validated['judul']),
                'periode' => $periode,
                'subjudul' => ! empty($validated['subjudul'])
                    ? trim((string) $validated['subjudul'])
                    : 'Edisi Periode '.$periode,
                'deskripsi' => ! empty($validated['deskripsi']) ? trim((string) $validated['deskripsi']) : null,
                'tema_sampul' => $validated['tema_sampul'] ?? 'navy',
                'gambar_sampul' => $pathSampul,
                'urutan' => (int) ($validated['urutan'] ?? 0),
                'aktif' => $request->boolean('aktif', true),
                'dibuat_oleh' => $user->id,
            ]);
        } catch (Throwable $e) {
            $this->hapusBerkasSampul($pathSampul);

            throw $e;
        }

        $jumlahDiimpor = 0;
        if ($request->boolean('impor_anggota_aktif')) {
            $jumlahDiimpor = $this->salinAnggotaAktifKeBuku($buku);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_created',
            modul: 'konten_publik',
            ringkasan: "Menambahkan buku \"{$buku->judul}\" ({$buku->periode}) dengan {$jumlahDiimpor} anggota awal.",
            entitas: $buku,
            request: $request,
        );

        $pesan = "Buku \"{$buku->judul}\" ({$buku->periode}) berhasil ditambahkan.";
        if ($jumlahDiimpor > 0) {
            $pesan .= " {$jumlahDiimpor} ketua & anggota divisi aktif otomatis disalin ke dalam buku.";
        }

        return $this->redirectBuku($buku->id)->with('status', $pesan);
    }

    public function update(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah edisi buku.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:120'],
                'periode' => ['required', 'string', 'max:30'],
                'subjudul' => ['nullable', 'string', 'max:160'],
                'deskripsi' => ['nullable', 'string', 'max:600'],
                'tema_sampul' => ['nullable', 'string', Rule::in(array_keys(BukuPeriode::TEMA_SAMPUL))],
                'gambar_sampul' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'hapus_gambar_sampul' => ['nullable', 'boolean'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'judul.required' => 'Judul buku wajib diisi.',
                'periode.required' => 'Label sampul utama / periode wajib diisi.',
                'gambar_sampul.image' => 'Berkas sampul harus berupa gambar (JPG, PNG, atau WEBP).',
                'gambar_sampul.max' => 'Ukuran gambar sampul maksimal 4 MB.',
            ],
        );

        $periode = trim($validated['periode']);
        $sampulLama = $buku->gambar_sampul;
        $sampulBaru = $sampulLama;
        $diunggahBaru = false;
        $hapusSampulLama = false;

        if ($request->hasFile('gambar_sampul')) {
            $sampulBaru = $request->file('gambar_sampul')->store('buku-sampul', 'public');
            $diunggahBaru = true;
            $hapusSampulLama = true;
        } elseif ($request->boolean('hapus_gambar_sampul')) {
            $sampulBaru = null;
            $hapusSampulLama = true;
        }

        try {
            $buku->update([
                'judul' => trim($validated['judul']),
                'periode' => $periode,
                'subjudul' => ! empty($validated['subjudul'])
                    ? trim((string) $validated['subjudul'])
                    : 'Edisi Periode '.$periode,
                'deskripsi' => ! empty($validated['deskripsi']) ? trim((string) $validated['deskripsi']) : null,
                'tema_sampul' => $validated['tema_sampul'] ?? ($buku->tema_sampul ?: 'navy'),
                'gambar_sampul' => $sampulBaru,
                'urutan' => (int) ($validated['urutan'] ?? 0),
                'aktif' => $request->boolean('aktif'),
            ]);
        } catch (Throwable $e) {
            if ($diunggahBaru) {
                $this->hapusBerkasSampul($sampulBaru);
            }

            throw $e;
        }

        if ($hapusSampulLama && $sampulLama !== $sampulBaru) {
            $this->hapusBerkasSampul($sampulLama);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui buku \"{$buku->judul}\" ({$buku->periode}).",
            entitas: $buku,
            request: $request,
        );

        return $this->redirectBuku($buku->id)->with('status', "Buku \"{$buku->judul}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus buku.');
        }

        $buku->loadMissing('anggota');
        $fotoUntukDihapus = $buku->anggota
            ->pluck('foto_profil')
            ->filter()
            ->values()
            ->all();
        $sampulLama = $buku->gambar_sampul;

        $judul = $buku->judul;
        $buku->delete();

        $this->hapusBerkasSampul($sampulLama);
        foreach ($fotoUntukDihapus as $pathFoto) {
            $this->hapusBerkasFotoKhususBuku($pathFoto);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus buku \"{$judul}\".",
            request: $request,
        );

        return $this->redirectBuku()->with('status', "Buku \"{$judul}\" berhasil dihapus.");
    }

    public function imporAktif(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengimpor anggota ke buku.');
        }

        $jumlahBaru = $this->salinAnggotaAktifKeBuku($buku);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_imported_active',
            modul: 'konten_publik',
            ringkasan: "Mengimpor {$jumlahBaru} anggota divisi aktif ke buku \"{$buku->judul}\".",
            entitas: $buku,
            request: $request,
        );

        $pesan = $jumlahBaru > 0
            ? "{$jumlahBaru} ketua & anggota divisi aktif baru berhasil disalin ke buku \"{$buku->judul}\"."
            : "Seluruh ketua & anggota divisi aktif saat ini sudah terdaftar di buku \"{$buku->judul}\".";

        return $this->redirectBuku($buku->id)->with('status', $pesan);
    }

    /**
     * Menambahkan banyak anggota sekaligus (checklist massal) ke dalam buku.
     */
    public function storeAnggotaMassal(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah anggota pada buku.');
        }

        $validated = $request->validate(
            [
                'user_ids' => ['required', 'array', 'min:1', 'max:200'],
                'user_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            ],
            [
                'user_ids.required' => 'Pilih minimal satu anggota untuk dimasukkan ke buku.',
                'user_ids.min' => 'Pilih minimal satu anggota untuk dimasukkan ke buku.',
            ],
        );

        $ids = array_map('intval', $validated['user_ids']);

        $jumlahDitambahkan = DB::transaction(function () use ($buku, $ids): int {
            $bukuTerkunci = BukuPeriode::query()
                ->whereKey($buku->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $sudahAdaUserIds = $bukuTerkunci->anggota()
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $urutanPerDivisi = BukuPeriodeAnggota::query()
                ->where('buku_periode_id', $bukuTerkunci->id)
                ->selectRaw('divisi, MAX(urutan) as max_urutan')
                ->groupBy('divisi')
                ->pluck('max_urutan', 'divisi')
                ->map(static fn ($nilai): int => (int) $nilai)
                ->all();

            $daftarAkun = User::query()
                ->with('divisi:id,nama,deskripsi')
                ->whereIn('id', $ids)
                ->orderBy('divisi_id')
                ->orderByRaw("CASE WHEN peran = 'ketua_divisi' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get();

            $ditambah = 0;

            foreach ($daftarAkun as $akun) {
                if (in_array((int) $akun->id, $sudahAdaUserIds, true)) {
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

                $ditambah++;
            }

            return $ditambah;
        });

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_members_bulk_added',
            modul: 'konten_publik',
            ringkasan: "Menambahkan {$jumlahDitambahkan} anggota secara massal ke buku \"{$buku->judul}\".",
            entitas: $buku,
            request: $request,
        );

        $pesan = $jumlahDitambahkan > 0
            ? "{$jumlahDitambahkan} anggota terpilih berhasil ditambahkan ke buku \"{$buku->judul}\"."
            : 'Seluruh anggota yang dipilih sudah terdaftar di buku ini.';

        return $this->redirectBuku($buku->id)->with('status', $pesan);
    }

    /**
     * Menggeser cepat urutan halaman anggota (naik / turun) di dalam bab divisinya.
     */
    public function geserAnggota(Request $request, BukuPeriode $buku, BukuPeriodeAnggota $anggota): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menggeser urutan halaman buku.');
        }

        if ($anggota->buku_periode_id !== $buku->id) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $validated = $request->validate([
            'arah' => ['required', 'string', Rule::in(['naik', 'turun'])],
        ]);

        DB::transaction(function () use ($buku, $anggota, $validated): void {
            BukuPeriode::query()
                ->whereKey($buku->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $saudara = BukuPeriodeAnggota::query()
                ->where('buku_periode_id', $buku->id)
                ->where('divisi', $anggota->divisi)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->values();

            $indeks = $saudara->search(static fn (BukuPeriodeAnggota $item): bool => $item->id === $anggota->id);
            if ($indeks === false) {
                return;
            }

            $targetIndeks = $validated['arah'] === 'naik' ? $indeks - 1 : $indeks + 1;
            if ($targetIndeks < 0 || $targetIndeks >= $saudara->count()) {
                return;
            }

            // Tukar posisi dalam daftar terurut lalu rapikan nomor halaman 1..N agar bebas bentrok.
            $daftarArray = $saudara->all();
            $sementara = $daftarArray[$indeks];
            $daftarArray[$indeks] = $daftarArray[$targetIndeks];
            $daftarArray[$targetIndeks] = $sementara;

            foreach ($daftarArray as $posisi => $item) {
                $urutanBaru = $posisi + 1;
                if ($item->urutan !== $urutanBaru) {
                    $item->update(['urutan' => $urutanBaru]);
                }
            }
        });

        return $this->redirectBuku($buku->id)->with('status', "Urutan halaman {$anggota->nama} berhasil diperbarui.");
    }

    /**
     * Memperbarui pengaturan halaman pembatas bab/divisi (urutan bab, judul bab, deskripsi, tampil/sembunyi).
     */
    public function updateBab(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengatur halaman pembatas bab.');
        }

        $validated = $request->validate([
            'bab' => ['required', 'array', 'min:1', 'max:50'],
            'bab.*.kunci' => ['required', 'string', 'max:120'],
            'bab.*.urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'bab.*.judul_tampil' => ['nullable', 'string', 'max:120'],
            'bab.*.deskripsi' => ['nullable', 'string', 'max:400'],
            'bab.*.tampil_pembatas' => ['nullable', 'boolean'],
        ]);

        $konfigurasiBaru = [];
        foreach ($validated['bab'] as $idx => $baris) {
            $kunci = trim((string) $baris['kunci']);
            if ($kunci === '') {
                continue;
            }

            $konfigurasiBaru[$kunci] = [
                'urutan' => (int) $baris['urutan'],
                'judul_tampil' => trim((string) ($baris['judul_tampil'] ?? '')),
                'deskripsi' => trim((string) ($baris['deskripsi'] ?? '')),
                'tampil_pembatas' => $request->boolean("bab.{$idx}.tampil_pembatas"),
            ];
        }

        $buku->update([
            'konfigurasi_bab' => $konfigurasiBaru,
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_book_chapters_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui pengaturan bab pada buku \"{$buku->judul}\".",
            entitas: $buku,
            request: $request,
        );

        return $this->redirectBuku($buku->id)->with('status', "Pengaturan halaman pembatas bab pada buku \"{$buku->judul}\" berhasil disimpan.");
    }

    public function storeAnggota(Request $request, BukuPeriode $buku): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah anggota pada buku.');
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
                'user_id.unique' => 'Anggota tersebut sudah terdaftar di dalam buku ini.',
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
                        'user_id' => 'Anggota tersebut sudah terdaftar di dalam buku ini.',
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

        return $this->redirectBuku($buku->id)
            ->with('status', "{$entri->nama} berhasil ditambahkan ke buku \"{$buku->judul}\".");
    }

    public function updateAnggota(Request $request, BukuPeriode $buku, BukuPeriodeAnggota $anggota): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah anggota pada buku.');
        }

        if ($anggota->buku_periode_id !== $buku->id) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $tertautAkun = $anggota->user_id !== null;
        $akunTautan = $tertautAkun
            ? User::query()->with('divisi:id,nama,deskripsi')->find($anggota->user_id)
            : null;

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

        return $this->redirectBuku($buku->id)
            ->with('status', "Data {$anggota->nama} di buku \"{$buku->judul}\" berhasil diperbarui.");
    }

    public function destroyAnggota(Request $request, BukuPeriode $buku, BukuPeriodeAnggota $anggota): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus anggota dari buku.');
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

        return $this->redirectBuku($buku->id)
            ->with('status', "{$nama} berhasil dihapus dari buku \"{$buku->judul}\".");
    }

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
                ->whereNotNull('divisi_id')
                ->whereIn('peran', [Peran::KetuaDivisi->value, Peran::Anggota->value])
                ->orderBy('divisi_id')
                ->orderByRaw("CASE WHEN peran = 'ketua_divisi' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get();

            $urutanPerDivisi = BukuPeriodeAnggota::query()
                ->where('buku_periode_id', $bukuTerkunci->id)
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

    private function redirectBuku(?int $bukuId = null): RedirectResponse
    {
        $params = $bukuId !== null ? ['buku' => $bukuId] : [];

        return redirect()->route('konten-publik.buku.index', $params);
    }

    private function hapusBerkasFotoKhususBuku(?string $path): void
    {
        if ($path && str_starts_with($path, 'buku-periode/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function hapusBerkasSampul(?string $path): void
    {
        if ($path && str_starts_with($path, 'buku-sampul/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
