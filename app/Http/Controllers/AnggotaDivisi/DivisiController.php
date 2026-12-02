<?php

declare(strict_types=1);

namespace App\Http\Controllers\AnggotaDivisi;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class DivisiController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengelola divisi.');
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:divisi,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $divisi = Divisi::query()->create([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'division_created',
            modul: 'anggota_divisi',
            ringkasan: "Menambahkan divisi baru '{$divisi->nama}' ({$divisi->kode}).",
            entitas: $divisi,
            dataBaru: $divisi->toArray(),
            request: $request,
        );

        return back()->with('status', "Divisi {$divisi->nama} berhasil ditambahkan.");
    }

    public function update(Request $request, Divisi $divisi): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengubah divisi.');
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('divisi', 'kode')->ignore($divisi->id)],
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $dataLama = $divisi->toArray();

        $divisi->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'aktif' => $request->boolean('aktif'),
        ]);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'division_updated',
            modul: 'anggota_divisi',
            ringkasan: "Memperbarui data divisi '{$divisi->nama}'.",
            entitas: $divisi,
            dataLama: $dataLama,
            dataBaru: $divisi->fresh()?->toArray(),
            request: $request,
        );

        return back()->with('status', "Data divisi {$divisi->nama} berhasil diperbarui.");
    }

    /**
     * @throws ValidationException
     */
    public function destroy(Request $request, Divisi $divisi): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menghapus divisi.');
        }

        if ($divisi->users()->exists()) {
            throw ValidationException::withMessages([
                'divisi' => "Divisi {$divisi->nama} tidak dapat dihapus karena masih memiliki anggota aktif/terdaftar.",
            ]);
        }

        $dataLama = $divisi->toArray();
        $namaDivisi = $divisi->nama;
        $divisi->delete();

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'division_deleted',
            modul: 'anggota_divisi',
            ringkasan: "Menghapus divisi '{$namaDivisi}'.",
            dataLama: $dataLama,
            request: $request,
        );

        return back()->with('status', "Divisi {$namaDivisi} berhasil dihapus.");
    }
}
