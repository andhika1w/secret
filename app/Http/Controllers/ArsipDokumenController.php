<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\ArsipDokumen;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengelola pustaka arsip dokumen dan surat resmi dengan kontrol visibilitas per peran/divisi.
 */
class ArsipDokumenController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('divisi');

        $filterKategori = trim((string) $request->query('kategori', ''));
        $filterVisibilitas = trim((string) $request->query('visibilitas', ''));
        $rawDivisi = trim((string) $request->query('divisi_id', ''));
        $filterPeriode = trim((string) $request->query('periode', ''));
        $cari = trim((string) $request->query('cari', ''));

        $arsipVisible = ArsipDokumen::query()
            ->terlihatOleh($user)
            ->get(['id', 'visibilitas', 'periode']);

        $ringkasan = [
            'total' => $arsipVisible->count(),
            'publik' => $arsipVisible->where('visibilitas', ArsipDokumen::VISIBILITAS_PUBLIK)->count(),
            'divisi' => $arsipVisible->where('visibilitas', ArsipDokumen::VISIBILITAS_DIVISI)->count(),
            'internal' => $arsipVisible->where('visibilitas', ArsipDokumen::VISIBILITAS_INTERNAL)->count(),
        ];

        $daftarPeriode = $arsipVisible
            ->pluck('periode')
            ->filter()
            ->merge([$user->periode_aktif ?: '2026/2027'])
            ->unique()
            ->sortDesc()
            ->values();

        $arsipQuery = ArsipDokumen::query()
            ->with(['divisi:id,nama,kode', 'pengunggah:id,name'])
            ->terlihatOleh($user);

        if ($filterKategori !== '' && array_key_exists($filterKategori, ArsipDokumen::KATEGORI_OPTIONS)) {
            $arsipQuery->where('kategori', $filterKategori);
        }

        if ($filterVisibilitas !== '' && array_key_exists($filterVisibilitas, ArsipDokumen::VISIBILITAS_OPTIONS)) {
            $arsipQuery->where('visibilitas', $filterVisibilitas);
        }

        if ($rawDivisi === 'global') {
            $arsipQuery->whereNull('divisi_id');
        } elseif ($rawDivisi !== '' && ctype_digit($rawDivisi)) {
            $arsipQuery->where('divisi_id', (int) $rawDivisi);
        }

        if ($filterPeriode !== '') {
            $arsipQuery->where('periode', $filterPeriode);
        }

        if ($cari !== '') {
            $arsipQuery->where(static function (Builder $q) use ($cari): void {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('nama_berkas_asli', 'like', "%{$cari}%");
            });
        }

        $daftarArsip = $arsipQuery->orderByDesc('created_at')->get();

        $bisaUnggah = $user->peran->bisaUnggahArsip();
        $bisaKelolaSemua = $user->peran->bisaKelolaSemuaArsip();
        $bisaLintasDivisi = $bisaKelolaSemua || $user->peran === Peran::BhpBendahara;

        $daftarDivisi = $bisaLintasDivisi
            ? Divisi::query()->where('aktif', true)->orderBy('nama')->get(['id', 'nama', 'kode'])
            : ($user->divisi_id !== null
                ? Divisi::query()->where('id', $user->divisi_id)->get(['id', 'nama', 'kode'])
                : collect());

        $opsiVisibilitasUnggah = $user->peran === Peran::KetuaDivisi
            ? [
                ArsipDokumen::VISIBILITAS_DIVISI => ArsipDokumen::VISIBILITAS_OPTIONS[ArsipDokumen::VISIBILITAS_DIVISI],
                ArsipDokumen::VISIBILITAS_INTERNAL => ArsipDokumen::VISIBILITAS_OPTIONS[ArsipDokumen::VISIBILITAS_INTERNAL],
            ]
            : ArsipDokumen::VISIBILITAS_OPTIONS;

        $opsiVisibilitasFilter = $user->peran === Peran::Anggota
            ? [
                ArsipDokumen::VISIBILITAS_PUBLIK => ArsipDokumen::VISIBILITAS_OPTIONS[ArsipDokumen::VISIBILITAS_PUBLIK],
                ArsipDokumen::VISIBILITAS_DIVISI => ArsipDokumen::VISIBILITAS_OPTIONS[ArsipDokumen::VISIBILITAS_DIVISI],
            ]
            : ArsipDokumen::VISIBILITAS_OPTIONS;

        return view('arsip-dokumen.index', [
            'user' => $user,
            'daftarArsip' => $daftarArsip,
            'ringkasan' => $ringkasan,
            'daftarPeriode' => $daftarPeriode,
            'daftarDivisi' => $daftarDivisi,
            'opsiVisibilitasUnggah' => $opsiVisibilitasUnggah,
            'opsiVisibilitasFilter' => $opsiVisibilitasFilter,
            'bisaUnggah' => $bisaUnggah,
            'bisaKelolaSemua' => $bisaKelolaSemua,
            'bisaLintasDivisi' => $bisaLintasDivisi,
            'filterKategori' => $filterKategori,
            'filterVisibilitas' => $filterVisibilitas,
            'rawDivisi' => $rawDivisi,
            'filterPeriode' => $filterPeriode,
            'cari' => $cari,
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaUnggahArsip()) {
            abort(Response::HTTP_FORBIDDEN, 'Anggota tidak memiliki wewenang mengunggah arsip dokumen.');
        }

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:200'],
                'periode' => ['required', 'string', 'max:20'],
                'kategori' => ['required', 'string', Rule::in(array_keys(ArsipDokumen::KATEGORI_OPTIONS))],
                'visibilitas' => ['required', 'string', Rule::in(array_keys(ArsipDokumen::VISIBILITAS_OPTIONS))],
                'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
                'berkas' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
            ],
            [
                'judul.required' => 'Judul dokumen wajib diisi.',
                'periode.required' => 'Periode kepengurusan wajib diisi.',
                'kategori.required' => 'Kategori dokumen wajib dipilih.',
                'visibilitas.required' => 'Visibilitas dokumen wajib dipilih.',
                'berkas.required' => 'Berkas dokumen wajib diunggah.',
                'berkas.mimes' => 'Format berkas harus PDF, DOC/DOCX, XLS/XLSX, atau JPG/PNG.',
                'berkas.max' => 'Ukuran berkas maksimal 10 MB.',
            ],
        );

        $visibilitas = (string) $validated['visibilitas'];

        if ($pelaku->peran === Peran::KetuaDivisi) {
            if ($pelaku->divisi_id === null) {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi harus terdaftar pada divisi terlebih dahulu.');
            }

            if ($visibilitas === ArsipDokumen::VISIBILITAS_PUBLIK) {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi hanya dapat mengunggah arsip khusus divisi atau internal pengurus.');
            }

            if (! empty($validated['divisi_id']) && (int) $validated['divisi_id'] !== $pelaku->divisi_id) {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi hanya dapat mengunggah dokumen untuk divisinya sendiri.');
            }

            $divisiId = $pelaku->divisi_id;
        } else {
            $divisiId = ! empty($validated['divisi_id']) ? (int) $validated['divisi_id'] : null;
        }

        if ($visibilitas === ArsipDokumen::VISIBILITAS_DIVISI && $divisiId === null) {
            throw ValidationException::withMessages([
                'divisi_id' => 'Pilih divisi tujuan untuk arsip berlabel Khusus Divisi.',
            ]);
        }

        /** @var UploadedFile $file */
        $file = $request->file('berkas');
        $path = Storage::disk('local')->putFile('arsip-dokumen', $file);

        if ($path === false) {
            throw ValidationException::withMessages([
                'berkas' => 'Gagal menyimpan berkas dokumen ke penyimpanan lokal.',
            ]);
        }

        $ekstensiDiizinkan = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
        $ekstensiDeteksi = strtolower((string) $file->extension());
        $ekstensiPath = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $ekstensi = in_array($ekstensiDeteksi, $ekstensiDiizinkan, true)
            ? $ekstensiDeteksi
            : (in_array($ekstensiPath, $ekstensiDiizinkan, true) ? $ekstensiPath : 'pdf');
        $namaDasar = pathinfo(basename($file->getClientOriginalName()), PATHINFO_FILENAME);
        $namaBersih = trim((string) preg_replace('/[^\p{L}\p{N}._\- ]+/u', '-', $namaDasar), ' .-');
        if ($namaBersih === '') {
            $namaBersih = 'dokumen-arsip';
        }
        $namaBerkasAman = mb_substr($namaBersih, 0, 120).'.'.$ekstensi;

        $arsip = ArsipDokumen::query()->create([
            'divisi_id' => $divisiId,
            'diunggah_oleh' => $pelaku->id,
            'nama_pengunggah_snapshot' => $pelaku->name,
            'periode' => trim((string) $validated['periode']),
            'judul' => trim((string) $validated['judul']),
            'kategori' => (string) $validated['kategori'],
            'visibilitas' => $visibilitas,
            'path_berkas' => $path,
            'nama_berkas_asli' => $namaBerkasAman,
            'tipe_mime' => $file->getMimeType() ?: 'application/octet-stream',
            'ukuran_byte' => (int) ($file->getSize() ?: 0),
        ]);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'archive_uploaded',
            modul: 'arsip',
            ringkasan: "Mengunggah arsip '{$arsip->judul}' ({$arsip->labelVisibilitas()}).",
            entitas: $arsip,
            dataBaru: [
                'judul' => $arsip->judul,
                'kategori' => $arsip->kategori,
                'visibilitas' => $arsip->visibilitas,
                'divisi_id' => $arsip->divisi_id,
                'periode' => $arsip->periode,
            ],
            request: $request,
        );

        return redirect()
            ->route('arsip-dokumen.index')
            ->with('status', "Dokumen arsip '{$arsip->judul}' berhasil diunggah.");
    }

    public function unduh(Request $request, ArsipDokumen $arsip): StreamedResponse
    {
        $user = $request->user();

        $bolehLihat = ArsipDokumen::query()
            ->terlihatOleh($user)
            ->whereKey($arsip->id)
            ->exists();

        if (! $bolehLihat) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses untuk mengunduh dokumen arsip ini.');
        }

        if (! Storage::disk('local')->exists($arsip->path_berkas)) {
            abort(Response::HTTP_NOT_FOUND, 'Berkas dokumen tidak ditemukan di penyimpanan.');
        }

        $namaUnduh = basename((string) $arsip->nama_berkas_asli);
        $namaUnduh = preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', '-', $namaUnduh) ?: basename($arsip->path_berkas);

        return Storage::disk('local')->download($arsip->path_berkas, $namaUnduh);
    }

    public function destroy(Request $request, ArsipDokumen $arsip): RedirectResponse
    {
        $pelaku = $request->user();

        $bolehHapus = $pelaku->peran->bisaKelolaSemuaArsip()
            || ($pelaku->peran === Peran::KetuaDivisi && $arsip->divisi_id === $pelaku->divisi_id)
            || ($pelaku->peran === Peran::BhpBendahara && $arsip->diunggah_oleh === $pelaku->id);

        if (! $bolehHapus) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus dokumen arsip ini.');
        }

        $judul = $arsip->judul;
        $dataLama = [
            'id' => $arsip->id,
            'judul' => $judul,
            'kategori' => $arsip->kategori,
            'visibilitas' => $arsip->visibilitas,
            'divisi_id' => $arsip->divisi_id,
        ];

        if ($arsip->path_berkas !== '' && Storage::disk('local')->exists($arsip->path_berkas)) {
            Storage::disk('local')->delete($arsip->path_berkas);
        }

        $arsip->delete();

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'archive_deleted',
            modul: 'arsip',
            ringkasan: "Menghapus arsip dokumen '{$judul}'.",
            dataLama: $dataLama,
            request: $request,
        );

        return redirect()
            ->route('arsip-dokumen.index')
            ->with('status', "Dokumen arsip '{$judul}' berhasil dihapus.");
    }
}
