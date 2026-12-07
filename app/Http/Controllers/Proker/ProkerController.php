<?php

declare(strict_types=1);

namespace App\Http\Controllers\Proker;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\Proker;
use App\Services\ExcelExporter;
use App\Services\PersetujuanBerjenjangService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProkerController extends Controller
{
    public function __construct(
        private readonly PersetujuanBerjenjangService $persetujuanService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('divisi');

        $filterDivisi = trim((string) $request->query('divisi_id', ''));
        $filterStatus = trim((string) $request->query('status', ''));
        $filterPeriode = trim((string) $request->query('periode', ''));
        $cari = trim((string) $request->query('cari', ''));
        $hanyaGiliranSaya = $request->boolean('giliran_saya');

        $statusGiliran = $this->persetujuanService->statusGiliranUntuk($user);

        $semuaTerlihat = Proker::query()
            ->with('lpj:id,proker_id,status')
            ->terlihatOleh($user)
            ->get(['id', 'status', 'periode', 'anggaran_rencana']);

        $menungguGiliranCount = 0;
        if ($statusGiliran !== null) {
            $menungguGiliranCount = $semuaTerlihat->filter(
                static fn (Proker $p): bool => $p->status === $statusGiliran || $p->lpj?->status === $statusGiliran
            )->count();
        }

        $ringkasan = [
            'total' => $semuaTerlihat->count(),
            'giliran_saya' => $menungguGiliranCount,
            'disetujui' => $semuaTerlihat->where('status', Proker::STATUS_DISETUJUI_KAPRODI)->count(),
            'revisi' => $semuaTerlihat->where('status', Proker::STATUS_PERLU_REVISI)->count(),
        ];

        $daftarPeriode = $semuaTerlihat
            ->pluck('periode')
            ->filter()
            ->merge([$user->periode_aktif ?: '2026/2027'])
            ->unique()
            ->sortDesc()
            ->values();

        $query = $this->queryTerfilter($user, $filterDivisi, $filterStatus, $filterPeriode, $cari, $hanyaGiliranSaya, $statusGiliran);

        $daftarProker = $query
            ->with(['divisi:id,kode,nama', 'lpj:id,proker_id,status,realisasi_anggaran'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $daftarDivisi = $user->adalahPimpinanLintasDivisi()
            ? Divisi::query()->where('aktif', true)->orderBy('nama')->get(['id', 'kode', 'nama'])
            : collect();

        $bisaBuatProker = $user->peran === Peran::KetuaDivisi && $user->divisi_id !== null;

        return view('proker.index', [
            'user' => $user,
            'daftarProker' => $daftarProker,
            'daftarDivisi' => $daftarDivisi,
            'daftarPeriode' => $daftarPeriode,
            'ringkasan' => $ringkasan,
            'statusGiliran' => $statusGiliran,
            'bisaBuatProker' => $bisaBuatProker,
            'filterDivisi' => $filterDivisi,
            'filterStatus' => $filterStatus,
            'filterPeriode' => $filterPeriode,
            'cari' => $cari,
            'hanyaGiliranSaya' => $hanyaGiliranSaya,
        ]);
    }

    public function show(Request $request, Proker $proker): View
    {
        $user = $request->user()->loadMissing('divisi');

        if (! $proker->bisaDilihatOleh($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses untuk melihat program kerja ini.');
        }

        $proker->load([
            'divisi:id,kode,nama',
            'pembuat:id,name',
            'persetujuan',
            'lpj.persetujuan',
        ]);

        $bisaPutuskanProker = $this->persetujuanService->bisaDiputuskanOleh($proker, $user);
        $tahapAktifProker = $this->persetujuanService->tahapAktifUntukStatus($proker->status);

        $lpj = $proker->lpj;

        // Anggota tidak boleh melihat LPJ yang masih dalam proses (draf/revisi/ditolak).
        $lpjDalamProses = false;
        if ($lpj !== null && ! $lpj->bisaDilihatOleh($user, $proker)) {
            $lpj = null;
            $lpjDalamProses = true;
        }

        $bisaPutuskanLpj = $lpj !== null && $this->persetujuanService->bisaDiputuskanOleh($lpj, $user);
        $tahapAktifLpj = $lpj !== null ? $this->persetujuanService->tahapAktifUntukStatus($lpj->status) : null;

        $bisaUnggahLpj = $proker->sudahFinal()
            && $lpj === null
            && ! $lpjDalamProses
            && $user->peran === Peran::KetuaDivisi
            && $user->divisi_id !== null
            && $proker->divisi_id === $user->divisi_id;

        return view('proker.show', [
            'user' => $user,
            'proker' => $proker,
            'lpj' => $lpj,
            'lpjDalamProses' => $lpjDalamProses,
            'bisaUbahProker' => $proker->bisaDiubahOleh($user),
            'bisaHapusProker' => $proker->bisaDihapusOleh($user),
            'bisaPutuskanProker' => $bisaPutuskanProker,
            'tahapAktifProker' => $tahapAktifProker,
            'bisaUnggahLpj' => $bisaUnggahLpj,
            'bisaUbahLpj' => $lpj !== null && $lpj->bisaDiubahOleh($user),
            'bisaPutuskanLpj' => $bisaPutuskanLpj,
            'tahapAktifLpj' => $tahapAktifLpj,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->peran !== Peran::KetuaDivisi || $user->divisi_id === null) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Ketua Divisi yang dapat mengajukan program kerja divisi.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:200'],
                'periode' => ['required', 'string', 'max:20'],
                'deskripsi' => ['required', 'string', 'max:4000'],
                'anggaran_rencana' => ['required', 'integer', 'min:0', 'max:999999999999'],
                'tanggal_mulai' => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                'berkas_proposal' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
                'langsung_ajukan' => ['nullable', 'boolean'],
            ],
            [
                'judul.required' => 'Judul program kerja wajib diisi.',
                'periode.required' => 'Periode kepengurusan wajib diisi.',
                'deskripsi.required' => 'Deskripsi program kerja wajib diisi.',
                'anggaran_rencana.required' => 'Rencana anggaran wajib diisi.',
                'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
                'berkas_proposal.mimes' => 'Berkas proposal harus berformat PDF, DOC, DOCX, XLS, atau XLSX.',
                'berkas_proposal.max' => 'Ukuran berkas proposal maksimal 10 MB.',
            ],
        );

        $pathProposal = $request->hasFile('berkas_proposal')
            ? $request->file('berkas_proposal')->store('proker-proposal', 'local')
            : null;

        try {
            $proker = Proker::query()->create([
                'divisi_id' => $user->divisi_id,
                'dibuat_oleh' => $user->id,
                'nama_pembuat_snapshot' => $user->name,
                'periode' => trim($validated['periode']),
                'judul' => trim($validated['judul']),
                'deskripsi' => trim($validated['deskripsi']),
                'anggaran_rencana' => (int) $validated['anggaran_rencana'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'berkas_proposal' => $pathProposal,
                'status' => Proker::STATUS_DRAF,
            ]);
        } catch (Throwable $e) {
            // Simpan data gagal: buang berkas yang telanjur terunggah agar tidak menjadi yatim.
            if ($pathProposal !== null) {
                Storage::disk('local')->delete($pathProposal);
            }

            throw $e;
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'proker_created',
            modul: 'proker_lpj',
            ringkasan: "Membuat draf program kerja \"{$proker->judul}\".",
            entitas: $proker,
            request: $request,
        );

        if ($request->boolean('langsung_ajukan')) {
            $this->persetujuanService->ajukan($proker, $user, $request, 'Proker');

            return redirect()
                ->route('proker.show', $proker)
                ->with('status', "Program kerja \"{$proker->judul}\" berhasil diajukan ke tahap Verifikasi BHP.");
        }

        return redirect()
            ->route('proker.show', $proker)
            ->with('status', "Draf program kerja \"{$proker->judul}\" berhasil disimpan.");
    }

    public function update(Request $request, Proker $proker): RedirectResponse
    {
        $user = $request->user();

        if (! $proker->bisaDiubahOleh($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah program kerja ini pada status saat ini.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:200'],
                'periode' => ['required', 'string', 'max:20'],
                'deskripsi' => ['required', 'string', 'max:4000'],
                'anggaran_rencana' => ['required', 'integer', 'min:0', 'max:999999999999'],
                'tanggal_mulai' => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
                'berkas_proposal' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx', 'max:10240'],
            ],
            [
                'judul.required' => 'Judul program kerja wajib diisi.',
                'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
                'berkas_proposal.mimes' => 'Berkas proposal harus berformat PDF, DOC, DOCX, XLS, atau XLSX.',
                'berkas_proposal.max' => 'Ukuran berkas proposal maksimal 10 MB.',
            ],
        );

        $pathBaru = $request->hasFile('berkas_proposal')
            ? $request->file('berkas_proposal')->store('proker-proposal', 'local')
            : null;

        try {
            $pathLama = DB::transaction(function () use ($proker, $user, $validated, $pathBaru): ?string {
                // Kunci & periksa ulang: Proker yang baru saja diajukan tidak boleh diubah lagi.
                $terkunci = Proker::query()->whereKey($proker->getKey())->lockForUpdate()->first();

                if ($terkunci === null || ! $terkunci->bisaDiubahOleh($user)) {
                    abort(Response::HTTP_FORBIDDEN, 'Program kerja ini sudah diajukan dan tidak dapat diubah lagi.');
                }

                $pathLama = $terkunci->berkas_proposal;

                $terkunci->update([
                    'judul' => trim($validated['judul']),
                    'periode' => trim($validated['periode']),
                    'deskripsi' => trim($validated['deskripsi']),
                    'anggaran_rencana' => (int) $validated['anggaran_rencana'],
                    'tanggal_mulai' => $validated['tanggal_mulai'],
                    'tanggal_selesai' => $validated['tanggal_selesai'],
                    'berkas_proposal' => $pathBaru ?? $pathLama,
                ]);

                $proker->setRawAttributes($terkunci->getAttributes(), true);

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
            aksi: 'proker_updated',
            modul: 'proker_lpj',
            ringkasan: "Memperbarui program kerja \"{$proker->judul}\".",
            entitas: $proker,
            request: $request,
        );

        return redirect()
            ->route('proker.show', $proker)
            ->with('status', 'Perubahan program kerja berhasil disimpan.');
    }

    public function ajukan(Request $request, Proker $proker): RedirectResponse
    {
        $user = $request->user();

        if (! $proker->bisaDiubahOleh($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengajukan program kerja ini.');
        }

        $this->persetujuanService->ajukan($proker, $user, $request, 'Proker');

        return redirect()
            ->route('proker.show', $proker)
            ->with('status', "Program kerja \"{$proker->judul}\" berhasil diajukan ke tahap Verifikasi BHP.");
    }

    public function destroy(Request $request, Proker $proker): RedirectResponse
    {
        $user = $request->user();

        $judul = $proker->judul;
        $proposal = $proker->berkas_proposal;

        DB::transaction(function () use ($proker, $user): void {
            // Kunci & periksa ulang di dalam transaksi agar tidak bisa menghapus Proker yang baru saja diajukan.
            $terkunci = Proker::query()->whereKey($proker->getKey())->lockForUpdate()->first();

            if ($terkunci === null || ! $terkunci->bisaDihapusOleh($user)) {
                abort(Response::HTTP_FORBIDDEN, 'Hanya draf program kerja yang belum pernah diajukan yang dapat dihapus.');
            }

            $terkunci->delete();
        });

        if ($proposal) {
            Storage::disk('local')->delete($proposal);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'proker_deleted',
            modul: 'proker_lpj',
            ringkasan: "Menghapus draf program kerja \"{$judul}\".",
            request: $request,
        );

        return redirect()
            ->route('proker.index')
            ->with('status', "Program kerja \"{$judul}\" berhasil dihapus.");
    }

    public function unduhProposal(Request $request, Proker $proker): StreamedResponse
    {
        $user = $request->user();

        if (! $proker->bisaDilihatOleh($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses untuk mengunduh proposal ini.');
        }

        if (! $proker->berkas_proposal || ! Storage::disk('local')->exists($proker->berkas_proposal)) {
            abort(Response::HTTP_NOT_FOUND, 'Berkas proposal tidak ditemukan.');
        }

        $ekstensi = pathinfo($proker->berkas_proposal, PATHINFO_EXTENSION) ?: 'pdf';
        $namaUnduh = 'proposal-proker-'.$proker->id.'.'.$ekstensi;

        return Storage::disk('local')->download($proker->berkas_proposal, $namaUnduh);
    }

    public function ekspor(Request $request, ExcelExporter $exporter): StreamedResponse
    {
        $user = $request->user()->loadMissing('divisi');

        if (! $user->peran->bisaEksporLaporan()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengekspor rekap program kerja.');
        }

        $filterDivisi = trim((string) $request->query('divisi_id', ''));
        $filterStatus = trim((string) $request->query('status', ''));
        $filterPeriode = trim((string) $request->query('periode', ''));
        $cari = trim((string) $request->query('cari', ''));
        $hanyaGiliranSaya = $request->boolean('giliran_saya');
        $statusGiliran = $this->persetujuanService->statusGiliranUntuk($user);

        $daftarProker = $this->queryTerfilter($user, $filterDivisi, $filterStatus, $filterPeriode, $cari, $hanyaGiliranSaya, $statusGiliran)
            ->with(['divisi:id,nama', 'lpj:id,proker_id,status,realisasi_anggaran'])
            ->orderByDesc('updated_at')
            ->get();

        $rows = [];
        foreach ($daftarProker as $index => $item) {
            $rows[] = [
                $index + 1,
                $item->judul,
                $item->divisi?->nama ?? '-',
                $item->periode,
                $item->nama_pembuat_snapshot,
                $item->tanggal_mulai?->format('d/m/Y') ?? '-',
                $item->tanggal_selesai?->format('d/m/Y') ?? '-',
                'Rp '.number_format((int) $item->anggaran_rencana, 0, ',', '.'),
                $item->labelStatus(),
                $item->lpj ? $item->lpj->labelStatus() : 'Belum Ada LPJ',
            ];
        }

        $filename = 'rekap-proker-lpj-'.now()->format('Ymd-His').'.xlsx';

        return $exporter->downloadReport($filename, [
            'sheetName' => 'Rekap Proker & LPJ',
            'title' => 'REKAPITULASI PROGRAM KERJA & LPJ BIRO TI',
            'subtitle' => 'Daftar Pengajuan Program Kerja dan Status Persetujuan Berjenjang',
            'metaLeft' => [
                ['label' => 'Judul Laporan', 'value' => 'Rekapitulasi Program Kerja & LPJ'],
                ['label' => 'Tanggal Cetak', 'value' => now()->format('d M Y, H:i').' WIB'],
                ['label' => 'Dicetak Oleh', 'value' => "{$user->name} ({$user->labelJabatan()})"],
            ],
            'metaRight' => [
                ['label' => 'Filter Periode', 'value' => $filterPeriode !== '' ? $filterPeriode : 'Semua Periode'],
                ['label' => 'Filter Status', 'value' => $filterStatus !== '' ? (Proker::STATUS_LABELS[$filterStatus] ?? $filterStatus) : 'Semua Status'],
                ['label' => 'Total Proker', 'value' => $daftarProker->count().' proker', 'highlight' => true],
            ],
            'sectionTitle' => 'DAFTAR PROGRAM KERJA & STATUS LPJ',
            'columns' => [
                ['header' => 'No', 'width' => 6, 'align' => 'center'],
                ['header' => 'Judul Program Kerja', 'width' => 34, 'align' => 'left'],
                ['header' => 'Divisi', 'width' => 18, 'align' => 'left'],
                ['header' => 'Periode', 'width' => 14, 'align' => 'center'],
                ['header' => 'Pengusul', 'width' => 22, 'align' => 'left'],
                ['header' => 'Mulai', 'width' => 13, 'align' => 'center'],
                ['header' => 'Selesai', 'width' => 13, 'align' => 'center'],
                ['header' => 'Anggaran Rencana', 'width' => 20, 'align' => 'right'],
                ['header' => 'Status Proker', 'width' => 26, 'align' => 'center'],
                ['header' => 'Status LPJ', 'width' => 26, 'align' => 'center'],
            ],
            'rows' => $rows,
            'minEmptyRows' => 10,
            'autoNumberFirstCol' => true,
            'autoNumberCheckCol' => 'B',
        ]);
    }

    /**
     * @return Builder<Proker>
     */
    private function queryTerfilter(
        \App\Models\User $user,
        string $filterDivisi,
        string $filterStatus,
        string $filterPeriode,
        string $cari,
        bool $hanyaGiliranSaya,
        ?string $statusGiliran,
    ): Builder {
        $query = Proker::query()->terlihatOleh($user);

        if ($user->adalahPimpinanLintasDivisi() && $filterDivisi !== '' && ctype_digit($filterDivisi)) {
            $query->where('divisi_id', (int) $filterDivisi);
        }

        if ($filterStatus !== '' && array_key_exists($filterStatus, Proker::STATUS_LABELS)) {
            $query->where('status', $filterStatus);
        }

        if ($filterPeriode !== '') {
            $query->where('periode', $filterPeriode);
        }

        if ($cari !== '') {
            $query->where(static function (Builder $q) use ($cari): void {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('deskripsi', 'like', "%{$cari}%")
                    ->orWhere('nama_pembuat_snapshot', 'like', "%{$cari}%");
            });
        }

        if ($hanyaGiliranSaya && $statusGiliran !== null) {
            $query->where(static function (Builder $q) use ($statusGiliran): void {
                $q->where('status', $statusGiliran)
                    ->orWhereHas('lpj', static fn (Builder $lq) => $lq->where('status', $statusGiliran));
            });
        }

        return $query;
    }
}
