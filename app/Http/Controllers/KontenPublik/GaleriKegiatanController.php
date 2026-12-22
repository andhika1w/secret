<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\Controller;
use App\Models\GaleriKegiatan;
use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mengelola galeri foto kegiatan / dokumentasi publik pada landing page.
 */
class GaleriKegiatanController extends Controller
{
    public function index(Request $request): View
    {
        if (! $request->user()->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengelola galeri kegiatan.');
        }

        $daftarGaleri = GaleriKegiatan::query()
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderByDesc('tanggal_kegiatan')
            ->orderByDesc('id')
            ->get();

        return view('konten-publik.galeri', [
            'daftarGaleri' => $daftarGaleri,
            'totalAktif' => $daftarGaleri->where('aktif', true)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menambah foto galeri.');
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:400'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['nullable', 'boolean'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'judul.required' => 'Judul dokumentasi wajib diisi.',
            'foto.required' => 'Berkas foto wajib dipilih.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        $pathFoto = $request->file('foto')->store('galeri', 'public');
        $urutan = isset($validated['urutan']) && $validated['urutan'] !== null
            ? (int) $validated['urutan']
            : ((int) GaleriKegiatan::query()->max('urutan') + 1);

        try {
            $item = GaleriKegiatan::query()->create([
                'judul' => trim($validated['judul']),
                'kategori' => filled($validated['kategori'] ?? null) ? trim((string) $validated['kategori']) : null,
                'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
                'tanggal_kegiatan' => $validated['tanggal_kegiatan'] ?? null,
                'path_foto' => $pathFoto,
                'urutan' => $urutan,
                'aktif' => $request->boolean('aktif', true),
                'diunggah_oleh' => $user->id,
            ]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($pathFoto);
            throw $e;
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_gallery_created',
            modul: 'konten_publik',
            ringkasan: "Menambahkan foto galeri \"{$item->judul}\".",
            entitas: $item,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.galeri.index')
            ->with('status', "Foto \"{$item->judul}\" berhasil ditambahkan ke galeri publik.");
    }

    public function update(Request $request, GaleriKegiatan $galeri): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengubah foto galeri.');
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:60'],
            'keterangan' => ['nullable', 'string', 'max:400'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $fotoLama = $galeri->path_foto;
        $fotoBaru = null;

        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')->store('galeri', 'public');
        }

        try {
            $galeri->update([
                'judul' => trim($validated['judul']),
                'kategori' => filled($validated['kategori'] ?? null) ? trim((string) $validated['kategori']) : null,
                'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
                'tanggal_kegiatan' => $validated['tanggal_kegiatan'] ?? null,
                'path_foto' => $fotoBaru ?? $fotoLama,
                'urutan' => (int) ($validated['urutan'] ?? $galeri->urutan),
                'aktif' => $request->boolean('aktif'),
            ]);
        } catch (Throwable $e) {
            if ($fotoBaru !== null) {
                Storage::disk('public')->delete($fotoBaru);
            }
            throw $e;
        }

        if ($fotoBaru !== null && $fotoLama !== '' && $fotoLama !== $fotoBaru && Storage::disk('public')->exists($fotoLama)) {
            Storage::disk('public')->delete($fotoLama);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_gallery_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui foto galeri \"{$galeri->judul}\".",
            entitas: $galeri,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.galeri.index')
            ->with('status', "Foto \"{$galeri->judul}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, GaleriKegiatan $galeri): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menghapus foto galeri.');
        }

        $judul = $galeri->judul;
        $path = $galeri->path_foto;

        $galeri->delete();

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_gallery_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus foto galeri \"{$judul}\".",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.galeri.index')
            ->with('status', "Foto \"{$judul}\" berhasil dihapus dari galeri.");
    }
}
