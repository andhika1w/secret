<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FaqPublikController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menambah FAQ publik.');
        }

        $validated = $request->validate(
            [
                'pertanyaan' => ['required', 'string', 'max:255'],
                'jawaban' => ['required', 'string', 'max:2000'],
                'kategori' => ['nullable', 'string', 'max:80'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'pertanyaan.required' => 'Pertanyaan wajib diisi.',
                'jawaban.required' => 'Jawaban wajib diisi.',
            ],
        );

        $faq = Faq::query()->create([
            'pertanyaan' => trim($validated['pertanyaan']),
            'jawaban' => trim($validated['jawaban']),
            'kategori' => ! empty($validated['kategori']) ? trim((string) $validated['kategori']) : null,
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_faq_created',
            modul: 'konten_publik',
            ringkasan: "Menambahkan FAQ publik \"{$faq->pertanyaan}\".",
            entitas: $faq,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'faq'])
            ->with('status', 'Pertanyaan umum (FAQ) berhasil ditambahkan.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah FAQ publik.');
        }

        $validated = $request->validate(
            [
                'pertanyaan' => ['required', 'string', 'max:255'],
                'jawaban' => ['required', 'string', 'max:2000'],
                'kategori' => ['nullable', 'string', 'max:80'],
                'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
                'aktif' => ['nullable', 'boolean'],
            ],
            [
                'pertanyaan.required' => 'Pertanyaan wajib diisi.',
                'jawaban.required' => 'Jawaban wajib diisi.',
            ],
        );

        $faq->update([
            'pertanyaan' => trim($validated['pertanyaan']),
            'jawaban' => trim($validated['jawaban']),
            'kategori' => ! empty($validated['kategori']) ? trim((string) $validated['kategori']) : null,
            'urutan' => (int) ($validated['urutan'] ?? 0),
            'aktif' => $request->boolean('aktif'),
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_faq_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui FAQ publik \"{$faq->pertanyaan}\".",
            entitas: $faq,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'faq'])
            ->with('status', 'Pertanyaan umum (FAQ) berhasil diperbarui.');
    }

    public function destroy(Request $request, Faq $faq): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus FAQ publik.');
        }

        $pertanyaan = $faq->pertanyaan;
        $faq->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_faq_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus FAQ publik \"{$pertanyaan}\".",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'faq'])
            ->with('status', 'Pertanyaan umum (FAQ) berhasil dihapus.');
    }
}
