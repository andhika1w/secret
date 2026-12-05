<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ProgramPublikController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah program publik.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:180'],
                'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
                'kategori' => ['required', 'string', 'max:80'],
                'ringkasan' => ['required', 'string', 'max:1500'],
                'periode' => ['required', 'string', 'max:20'],
                'status' => ['required', 'string', Rule::in(['berjalan', 'terjadwal', 'selesai'])],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'unggulan' => ['nullable', 'boolean'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'judul.required' => 'Judul program wajib diisi.',
                'kategori.required' => 'Kategori program wajib diisi.',
                'ringkasan.required' => 'Ringkasan program wajib diisi.',
                'periode.required' => 'Periode program wajib diisi.',
                'status.in' => 'Status program tidak valid.',
            ],
        );

        $judul = trim($validated['judul']);

        $program = Program::query()->create([
            'divisi_id' => $validated['divisi_id'] ?? null,
            'judul' => $judul,
            'slug' => $this->buatSlugUnik($judul),
            'kategori' => trim($validated['kategori']),
            'ringkasan' => trim($validated['ringkasan']),
            'periode' => trim($validated['periode']),
            'status' => $validated['status'],
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'unggulan' => $request->boolean('unggulan'),
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_program_created',
            modul: 'konten_publik',
            ringkasan: "Menambahkan program publik \"{$program->judul}\".",
            entitas: $program,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'program'])
            ->with('status', "Program \"{$program->judul}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah program publik.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:180'],
                'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
                'kategori' => ['required', 'string', 'max:80'],
                'ringkasan' => ['required', 'string', 'max:1500'],
                'periode' => ['required', 'string', 'max:20'],
                'status' => ['required', 'string', Rule::in(['berjalan', 'terjadwal', 'selesai'])],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'unggulan' => ['nullable', 'boolean'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'judul.required' => 'Judul program wajib diisi.',
                'kategori.required' => 'Kategori program wajib diisi.',
                'ringkasan.required' => 'Ringkasan program wajib diisi.',
                'periode.required' => 'Periode program wajib diisi.',
                'status.in' => 'Status program tidak valid.',
            ],
        );

        $judulBaru = trim($validated['judul']);
        $slug = $judulBaru !== $program->judul
            ? $this->buatSlugUnik($judulBaru, $program->id)
            : $program->slug;

        $program->update([
            'divisi_id' => $validated['divisi_id'] ?? null,
            'judul' => $judulBaru,
            'slug' => $slug,
            'kategori' => trim($validated['kategori']),
            'ringkasan' => trim($validated['ringkasan']),
            'periode' => trim($validated['periode']),
            'status' => $validated['status'],
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'unggulan' => $request->boolean('unggulan'),
            'aktif' => $request->boolean('aktif'),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_program_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui program publik \"{$program->judul}\".",
            entitas: $program,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'program'])
            ->with('status', "Program \"{$program->judul}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Program $program): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus program publik.');
        }

        $judul = $program->judul;
        $program->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_program_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus program publik \"{$judul}\".",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'program'])
            ->with('status', "Program \"{$judul}\" berhasil dihapus.");
    }

    private function buatSlugUnik(string $judul, ?int $abaikanId = null): string
    {
        $dasar = Str::slug($judul) ?: 'program';
        $slug = $dasar;
        $nomor = 2;

        while (
            Program::query()
                ->where('slug', $slug)
                ->when($abaikanId !== null, static fn ($q) => $q->where('id', '!=', $abaikanId))
                ->exists()
        ) {
            $slug = "{$dasar}-{$nomor}";
            $nomor++;
        }

        return $slug;
    }
}
