<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\VisiMisiPublik;
use App\Services\PengaturanSitusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengelola daftar poin Visi dan Misi yang ditampilkan di halaman Beranda publik.
 */
class VisiMisiController extends Controller
{
    public function index(Request $request): View
    {
        if (! $request->user()->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengelola Visi & Misi.');
        }

        $daftarVisi = VisiMisiPublik::query()
            ->where('jenis', VisiMisiPublik::JENIS_VISI)
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $daftarMisi = VisiMisiPublik::query()
            ->where('jenis', VisiMisiPublik::JENIS_MISI)
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return view('konten-publik.visi-misi', [
            'daftarVisi' => $daftarVisi,
            'daftarMisi' => $daftarMisi,
            'pakaiDefault' => $daftarVisi->isEmpty() && $daftarMisi->isEmpty(),
            'defaults' => PengaturanSitusService::defaultVisiMisi(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menambah poin Visi & Misi.');
        }

        $validated = $request->validate([
            'jenis' => ['required', 'string', Rule::in([VisiMisiPublik::JENIS_VISI, VisiMisiPublik::JENIS_MISI])],
            'isi' => ['required', 'string', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'isi.required' => 'Teks poin Visi/Misi wajib diisi.',
            'isi.max' => 'Teks poin maksimal 500 karakter.',
        ]);

        $urutan = isset($validated['urutan']) && $validated['urutan'] !== null
            ? (int) $validated['urutan']
            : ((int) VisiMisiPublik::query()->where('jenis', $validated['jenis'])->max('urutan') + 1);

        $poin = VisiMisiPublik::query()->create([
            'jenis' => $validated['jenis'],
            'isi' => trim($validated['isi']),
            'urutan' => $urutan,
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_visi_misi_created',
            modul: 'konten_publik',
            ringkasan: 'Menambahkan poin '.strtoupper($poin->jenis).' publik.',
            entitas: $poin,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.visi-misi.index')
            ->with('status', 'Poin '.ucfirst($poin->jenis).' berhasil ditambahkan.');
    }

    public function update(Request $request, VisiMisiPublik $visiMisi): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengubah poin Visi & Misi.');
        }

        $validated = $request->validate([
            'jenis' => ['required', 'string', Rule::in([VisiMisiPublik::JENIS_VISI, VisiMisiPublik::JENIS_MISI])],
            'isi' => ['required', 'string', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $visiMisi->update([
            'jenis' => $validated['jenis'],
            'isi' => trim($validated['isi']),
            'urutan' => (int) ($validated['urutan'] ?? $visiMisi->urutan),
            'aktif' => $request->boolean('aktif'),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_visi_misi_updated',
            modul: 'konten_publik',
            ringkasan: 'Memperbarui poin '.strtoupper($visiMisi->jenis).' publik.',
            entitas: $visiMisi,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.visi-misi.index')
            ->with('status', 'Poin '.ucfirst($visiMisi->jenis).' berhasil diperbarui.');
    }

    public function destroy(Request $request, VisiMisiPublik $visiMisi): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menghapus poin Visi & Misi.');
        }

        $jenis = ucfirst($visiMisi->jenis);
        $visiMisi->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_visi_misi_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus poin {$jenis} publik.",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.visi-misi.index')
            ->with('status', "Poin {$jenis} berhasil dihapus.");
    }
}
