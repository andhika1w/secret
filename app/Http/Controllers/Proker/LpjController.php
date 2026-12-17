<?php

declare(strict_types=1);

namespace App\Http\Controllers\Proker;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Lpj;
use App\Models\Proker;
use App\Services\PersetujuanBerjenjangService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LpjController extends Controller
{
    public function __construct(
        private readonly PersetujuanBerjenjangService $persetujuanService,
    ) {}

    public function store(Request $request, Proker $proker): RedirectResponse
    {
        $user = $request->user();

        if ($user->peran !== Peran::KetuaDivisi || $user->divisi_id === null || $proker->divisi_id !== $user->divisi_id) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Ketua Divisi pemilik program kerja yang dapat mengunggah LPJ.');
        }

        // Pemeriksaan awal (cepat) — diulang lagi di dalam transaksi terkunci di bawah.
        $this->pastikanLpjBolehDibuat($proker);

        $validated = $request->validate(
            [
                'realisasi_anggaran' => ['required', 'integer', 'min:0', 'max:999999999999'],
                'ringkasan' => ['required', 'string', 'max:4000'],
                'berkas_lpj' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
                'langsung_ajukan' => ['nullable', 'boolean'],
            ],
            [
                'realisasi_anggaran.required' => 'Realisasi anggaran wajib diisi.',
                'ringkasan.required' => 'Ringkasan laporan pertanggungjawaban wajib diisi.',
                'berkas_lpj.required' => 'Berkas LPJ wajib diunggah.',
                'berkas_lpj.mimes' => 'Berkas LPJ harus berformat PDF, DOC, DOCX, XLS, atau XLSX.',
                'berkas_lpj.max' => 'Ukuran berkas LPJ maksimal 10 MB.',
            ],
        );

        $pathLpj = $request->file('berkas_lpj')->store('proker-lpj', 'local');

        try {
            $lpj = DB::transaction(function () use ($proker, $user, $validated, $pathLpj): Lpj {
                // Kunci baris Proker agar dua pengiriman bersamaan tidak menghasilkan dua LPJ.
                $prokerTerkunci = Proker::query()
                    ->whereKey($proker->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->pastikanLpjBolehDibuat($prokerTerkunci);

                return $prokerTerkunci->lpj()->create([
                    'diunggah_oleh' => $user->id,
                    'nama_pengunggah_snapshot' => $user->name,
                    'realisasi_anggaran' => (int) $validated['realisasi_anggaran'],
                    'ringkasan' => trim($validated['ringkasan']),
                    'berkas_lpj' => $pathLpj,
                    'status' => Lpj::STATUS_DRAF,
                ]);
            });
        } catch (Throwable $e) {
            // Transaksi gagal (termasuk pelanggaran indeks unik): buang berkas yang telanjur tersimpan.
            Storage::disk('local')->delete($pathLpj);

            if ($e instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'lpj' => 'Program kerja ini sudah memiliki LPJ. Silakan perbarui LPJ yang ada bila berstatus Draf atau Perlu Revisi.',
                ]);
            }

            throw $e;
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'lpj_created',
            modul: 'proker_lpj',
            ringkasan: "Mengunggah draf LPJ untuk program kerja \"{$proker->judul}\".",
            entitas: $lpj,
            request: $request,
        );

        if ($request->boolean('langsung_ajukan')) {
            $lpj->setRelation('proker', $proker);
            $tahapTujuan = $this->persetujuanService->ajukan($lpj, $user, $request, 'LPJ');

            return redirect()
                ->route('proker.show', $proker)
                ->with('status', "LPJ berhasil diunggah dan diajukan ke tahap {$tahapTujuan['label']}.");
        }

        return redirect()
            ->route('proker.show', $proker)
            ->with('status', 'Draf LPJ berhasil disimpan.');
    }

    public function update(Request $request, Lpj $lpj): RedirectResponse
    {
        $user = $request->user();
        $lpj->loadMissing('proker');

        if (! $lpj->bisaDiubahOleh($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah LPJ ini pada status saat ini.');
        }

        $validated = $request->validate(
            [
                'realisasi_anggaran' => ['required', 'integer', 'min:0', 'max:999999999999'],
                'ringkasan' => ['required', 'string', 'max:4000'],
                'berkas_lpj' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
            ],
            [
                'realisasi_anggaran.required' => 'Realisasi anggaran wajib diisi.',
                'ringkasan.required' => 'Ringkasan LPJ wajib diisi.',
                'berkas_lpj.mimes' => 'Berkas LPJ harus berformat PDF, DOC, DOCX, XLS, atau XLSX.',
                'berkas_lpj.max' => 'Ukuran berkas LPJ maksimal 10 MB.',
            ],
        );

        $pathBaru = $request->hasFile('berkas_lpj')
            ? $request->file('berkas_lpj')->store('proker-lpj', 'local')
            : null;

        try {
            $pathLama = DB::transaction(function () use ($lpj, $user, $validated, $pathBaru): ?string {
                // Kunci & periksa ulang: LPJ yang baru saja diajukan tidak boleh diubah lagi.
                $terkunci = Lpj::query()->with('proker')->whereKey($lpj->getKey())->lockForUpdate()->first();

                if ($terkunci === null || ! $terkunci->bisaDiubahOleh($user)) {
                    abort(Response::HTTP_FORBIDDEN, 'LPJ ini sudah diajukan dan tidak dapat diubah lagi.');
                }

                $pathLama = $terkunci->berkas_lpj;

                $terkunci->update([
                    'realisasi_anggaran' => (int) $validated['realisasi_anggaran'],
                    'ringkasan' => trim($validated['ringkasan']),
                    'berkas_lpj' => $pathBaru ?? $pathLama,
                ]);

                $lpj->setRawAttributes($terkunci->getAttributes(), true);

                return $pathLama;
            });
        } catch (Throwable $e) {
            // Data gagal disimpan: berkas lama tetap utuh, hanya berkas baru yang dibuang.
            if ($pathBaru !== null) {
                Storage::disk('local')->delete($pathBaru);
            }

            throw $e;
        }

        // Berkas lama baru dihapus setelah data sukses tersimpan.
        if ($pathBaru !== null && $pathLama !== null && $pathLama !== $pathBaru) {
            Storage::disk('local')->delete($pathLama);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'lpj_updated',
            modul: 'proker_lpj',
            ringkasan: "Memperbarui LPJ untuk program kerja \"{$lpj->proker->judul}\".",
            entitas: $lpj,
            request: $request,
        );

        return redirect()
            ->route('proker.show', $lpj->proker)
            ->with('status', 'Perubahan LPJ berhasil disimpan.');
    }

    public function ajukan(Request $request, Lpj $lpj): RedirectResponse
    {
        $user = $request->user();
        $lpj->loadMissing('proker');

        if (! $lpj->bisaDiubahOleh($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengajukan LPJ ini.');
        }

        $tahapTujuan = $this->persetujuanService->ajukan($lpj, $user, $request, 'LPJ');

        return redirect()
            ->route('proker.show', $lpj->proker)
            ->with('status', "LPJ berhasil diajukan ke tahap {$tahapTujuan['label']}.");
    }

    public function unduhBerkas(Request $request, Lpj $lpj): StreamedResponse
    {
        $user = $request->user();
        $lpj->loadMissing('proker');

        if (! $lpj->bisaDilihatOleh($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses untuk mengunduh berkas LPJ ini.');
        }

        if (! $lpj->berkas_lpj || ! Storage::disk('local')->exists($lpj->berkas_lpj)) {
            abort(Response::HTTP_NOT_FOUND, 'Berkas LPJ tidak ditemukan.');
        }

        $ekstensi = pathinfo($lpj->berkas_lpj, PATHINFO_EXTENSION) ?: 'pdf';
        $namaUnduh = 'lpj-proker-'.$lpj->proker_id.'.'.$ekstensi;

        return Storage::disk('local')->download($lpj->berkas_lpj, $namaUnduh);
    }

    /**
     * LPJ hanya boleh dibuat bila Proker sudah final Kaprodi dan belum memiliki LPJ.
     */
    private function pastikanLpjBolehDibuat(Proker $proker): void
    {
        if (! $proker->sudahFinal()) {
            throw ValidationException::withMessages([
                'lpj' => 'LPJ hanya dapat diajukan setelah program kerja terkait mencapai status Disetujui Kaprodi (Final).',
            ]);
        }

        if ($proker->lpj()->exists()) {
            throw ValidationException::withMessages([
                'lpj' => 'Program kerja ini sudah memiliki LPJ. Silakan perbarui LPJ yang ada bila berstatus Draf atau Perlu Revisi.',
            ]);
        }
    }
}
