<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Testimoni;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TestimoniPublikController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah testimoni publik.');
        }

        $validated = $request->validate(
            [
                'nama' => ['required', 'string', 'max:120'],
                'jabatan' => ['required', 'string', 'max:120'],
                'angkatan' => ['nullable', 'string', 'max:10'],
                'isi' => ['required', 'string', 'max:1000'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'nama.required' => 'Nama pemberi testimoni wajib diisi.',
                'jabatan.required' => 'Jabatan atau peran wajib diisi.',
                'isi.required' => 'Isi testimoni wajib diisi.',
            ],
        );

        $testimoni = Testimoni::query()->create([
            'nama' => trim($validated['nama']),
            'jabatan' => trim($validated['jabatan']),
            'angkatan' => ! empty($validated['angkatan']) ? trim((string) $validated['angkatan']) : null,
            'isi' => trim($validated['isi']),
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_testimoni_created',
            modul: 'konten_publik',
            ringkasan: "Menambahkan testimoni publik dari {$testimoni->nama}.",
            entitas: $testimoni,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'testimoni'])
            ->with('status', "Testimoni dari {$testimoni->nama} berhasil ditambahkan.");
    }

    public function update(Request $request, Testimoni $testimoni): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah testimoni publik.');
        }

        $validated = $request->validate(
            [
                'nama' => ['required', 'string', 'max:120'],
                'jabatan' => ['required', 'string', 'max:120'],
                'angkatan' => ['nullable', 'string', 'max:10'],
                'isi' => ['required', 'string', 'max:1000'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'nama.required' => 'Nama pemberi testimoni wajib diisi.',
                'jabatan.required' => 'Jabatan atau peran wajib diisi.',
                'isi.required' => 'Isi testimoni wajib diisi.',
            ],
        );

        $testimoni->update([
            'nama' => trim($validated['nama']),
            'jabatan' => trim($validated['jabatan']),
            'angkatan' => ! empty($validated['angkatan']) ? trim((string) $validated['angkatan']) : null,
            'isi' => trim($validated['isi']),
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif'),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_testimoni_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui testimoni publik dari {$testimoni->nama}.",
            entitas: $testimoni,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'testimoni'])
            ->with('status', "Testimoni dari {$testimoni->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, Testimoni $testimoni): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus testimoni publik.');
        }

        $nama = $testimoni->nama;
        $testimoni->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_testimoni_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus testimoni publik dari {$nama}.",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'testimoni'])
            ->with('status', "Testimoni dari {$nama} berhasil dihapus.");
    }
}
