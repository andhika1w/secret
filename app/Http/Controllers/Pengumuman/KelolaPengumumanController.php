<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pengumuman;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Pengumuman;
use App\Policies\PengumumanPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class KelolaPengumumanController extends Controller
{
    public function __construct(public PengumumanPolicy $policy) {}

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user()->load('divisi');

        if (! $user->bisaBuatPengumuman()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki izin membuat pengumuman.');
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'isi' => ['required', 'string', 'max:20000'],
            'cakupan' => ['required', 'string', Rule::in([Pengumuman::CAKUPAN_UMUM, Pengumuman::CAKUPAN_INTERNAL, Pengumuman::CAKUPAN_DIVISI])],
            'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
            'aksi_simpan' => ['nullable', 'string', Rule::in([Pengumuman::STATUS_DRAFT, Pengumuman::STATUS_TERBIT, Pengumuman::STATUS_TERJADWAL])],
            'dijadwalkan_pada' => ['nullable', 'required_if:aksi_simpan,terjadwal', 'date', 'after:now'],
            'disematkan' => ['nullable', 'boolean'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
        ], [
            'dijadwalkan_pada.required_if' => 'Waktu penjadwalan wajib diisi saat memilih mode Terjadwal.',
            'dijadwalkan_pada.after' => 'Waktu penjadwalan harus di masa mendatang.',
            'lampiran.max' => 'Ukuran berkas lampiran maksimal 10 MB.',
        ]);

        $cakupan = $validated['cakupan'];
        $divisiId = $cakupan === Pengumuman::CAKUPAN_DIVISI ? (isset($validated['divisi_id']) ? (int) $validated['divisi_id'] : null) : null;

        if ($cakupan === Pengumuman::CAKUPAN_DIVISI && $divisiId === null) {
            throw ValidationException::withMessages([
                'divisi_id' => 'Pilih divisi tujuan untuk pengumuman khusus divisi.',
            ]);
        }

        if (! $this->policy->kelolaTarget($user, $cakupan, $divisiId)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang membuat pengumuman untuk target cakupan atau divisi tersebut.');
        }

        $aksi = (string) ($validated['aksi_simpan'] ?? Pengumuman::STATUS_DRAFT);
        $disematkan = $request->boolean('disematkan');

        if ($user->adalahAnggotaPublika() && ($aksi !== Pengumuman::STATUS_DRAFT || $disematkan)) {
            abort(Response::HTTP_FORBIDDEN, 'Anggota Divisi Publika hanya dapat menyimpan Draft; penerbitan dilakukan oleh Ketua Divisi Publika, BPH, atau Ketua Biro.');
        }

        if ($disematkan && $aksi === Pengumuman::STATUS_TERBIT) {
            $jumlahPinned = Pengumuman::query()
                ->where('status', Pengumuman::STATUS_TERBIT)
                ->where('disematkan', true)
                ->count();

            if ($jumlahPinned >= 3) {
                throw ValidationException::withMessages([
                    'disematkan' => 'Maksimal 3 pengumuman aktif yang dapat disematkan secara bersamaan.',
                ]);
            }
        }

        $lampiranMeta = $this->simpanLampiran($request);

        $sekarang = now();
        $terbitLangsung = $aksi === Pengumuman::STATUS_TERBIT;
        $terjadwal = $aksi === Pengumuman::STATUS_TERJADWAL;

        $pengumuman = Pengumuman::query()->create([
            'divisi_id' => $divisiId,
            'dibuat_oleh' => $user->id,
            'nama_pembuat_snapshot' => $user->name,
            'diterbitkan_oleh' => $terbitLangsung ? $user->id : null,
            'nama_penerbit_snapshot' => $terbitLangsung ? $user->name : null,
            'judul' => trim($validated['judul']),
            'isi' => trim($validated['isi']),
            'cakupan' => $cakupan,
            'status' => $aksi,
            'disematkan' => $disematkan,
            'dipublikasikan_pada' => $terbitLangsung ? $sekarang : null,
            'dijadwalkan_pada' => $terjadwal ? $validated['dijadwalkan_pada'] : null,
            ...$lampiranMeta,
        ]);

        $aksiLog = match ($aksi) {
            Pengumuman::STATUS_TERBIT => 'announcement_published',
            Pengumuman::STATUS_TERJADWAL => 'announcement_scheduled',
            default => 'announcement_draft_created',
        };

        LogAktivitas::catat(
            pelaku: $user,
            aksi: $aksiLog,
            modul: 'pengumuman',
            ringkasan: "Membuat pengumuman '{$pengumuman->judul}' (cakupan: {$cakupan}, status: {$aksi}).",
            entitas: $pengumuman,
            dataBaru: [
                'cakupan' => $pengumuman->cakupan,
                'divisi_id' => $pengumuman->divisi_id,
                'status' => $pengumuman->status,
                'disematkan' => $pengumuman->disematkan,
            ],
            request: $request,
        );

        return redirect()
            ->route('pengumuman.show', $pengumuman)
            ->with('status', 'Pengumuman berhasil disimpan dengan status '.$pengumuman->labelStatus().'.');
    }

    /**
     * @throws ValidationException
     */
    public function update(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $request->user()->load('divisi');

        if (! $this->policy->sunting($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menyunting pengumuman ini.');
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'isi' => ['required', 'string', 'max:20000'],
            'cakupan' => ['required', 'string', Rule::in([Pengumuman::CAKUPAN_UMUM, Pengumuman::CAKUPAN_INTERNAL, Pengumuman::CAKUPAN_DIVISI])],
            'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
            'disematkan' => ['nullable', 'boolean'],
            'hapus_lampiran' => ['nullable', 'boolean'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:10240'],
        ]);

        $cakupan = $validated['cakupan'];
        $divisiId = $cakupan === Pengumuman::CAKUPAN_DIVISI ? (isset($validated['divisi_id']) ? (int) $validated['divisi_id'] : null) : null;

        if ($cakupan === Pengumuman::CAKUPAN_DIVISI && $divisiId === null) {
            throw ValidationException::withMessages([
                'divisi_id' => 'Pilih divisi tujuan untuk pengumuman khusus divisi.',
            ]);
        }

        if (! $this->policy->kelolaTarget($user, $cakupan, $divisiId)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menargetkan cakupan atau divisi tersebut.');
        }

        $disematkan = $request->boolean('disematkan');

        if ($user->adalahAnggotaPublika() && $disematkan) {
            abort(Response::HTTP_FORBIDDEN, 'Anggota Divisi Publika tidak dapat menyematkan pengumuman.');
        }

        if ($disematkan && ! $pengumuman->disematkan && $pengumuman->status === Pengumuman::STATUS_TERBIT) {
            $jumlahPinned = Pengumuman::query()
                ->where('status', Pengumuman::STATUS_TERBIT)
                ->where('disematkan', true)
                ->count();

            if ($jumlahPinned >= 3) {
                throw ValidationException::withMessages([
                    'disematkan' => 'Maksimal 3 pengumuman aktif yang dapat disematkan secara bersamaan.',
                ]);
            }
        }

        $dataLama = [
            'judul' => $pengumuman->judul,
            'cakupan' => $pengumuman->cakupan,
            'divisi_id' => $pengumuman->divisi_id,
            'disematkan' => $pengumuman->disematkan,
        ];

        $lampiranData = [];
        $pathLampiranLama = $pengumuman->path_lampiran;
        $hapusLampiranLama = false;

        if ($request->boolean('hapus_lampiran') && $pathLampiranLama !== null) {
            $hapusLampiranLama = true;
            $lampiranData = [
                'path_lampiran' => null,
                'nama_lampiran_asli' => null,
                'mime_lampiran' => null,
                'ukuran_lampiran_byte' => null,
            ];
        }

        if ($request->hasFile('lampiran')) {
            $hapusLampiranLama = $pathLampiranLama !== null;
            $lampiranData = $this->simpanLampiran($request);
        }

        $pengumuman->update([
            'judul' => trim($validated['judul']),
            'isi' => trim($validated['isi']),
            'cakupan' => $cakupan,
            'divisi_id' => $divisiId,
            'disematkan' => $this->policy->terbitkanAtauArsipkan($user, $pengumuman) ? $disematkan : $pengumuman->disematkan,
            ...$lampiranData,
        ]);

        if ($hapusLampiranLama && $pathLampiranLama !== null && $pathLampiranLama !== $pengumuman->path_lampiran) {
            Storage::disk('local')->delete($pathLampiranLama);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_updated',
            modul: 'pengumuman',
            ringkasan: "Menyunting pengumuman '{$pengumuman->judul}'.",
            entitas: $pengumuman,
            dataLama: $dataLama,
            dataBaru: [
                'judul' => $pengumuman->judul,
                'cakupan' => $pengumuman->cakupan,
                'divisi_id' => $pengumuman->divisi_id,
                'disematkan' => $pengumuman->disematkan,
            ],
            request: $request,
        );

        return back()->with('status', 'Perubahan pengumuman berhasil disimpan.');
    }

    /**
     * @return array<string, int|string|null>
     */
    private function simpanLampiran(Request $request): array
    {
        if (! $request->hasFile('lampiran')) {
            return [];
        }

        $file = $request->file('lampiran');
        $path = Storage::disk('local')->putFile('pengumuman', $file);

        $ekstensiDiizinkan = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
        $ekstensiDeteksi = strtolower((string) $file->extension());
        $ekstensiPath = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
        $ekstensi = in_array($ekstensiDeteksi, $ekstensiDiizinkan, true)
            ? $ekstensiDeteksi
            : (in_array($ekstensiPath, $ekstensiDiizinkan, true) ? $ekstensiPath : 'pdf');
        $namaDasar = pathinfo(basename($file->getClientOriginalName()), PATHINFO_FILENAME);
        $namaBersih = trim((string) preg_replace('/[^\p{L}\p{N}._\- ]+/u', '-', $namaDasar), ' .-');
        if ($namaBersih === '') {
            $namaBersih = 'lampiran-pengumuman';
        }
        $namaLampiranAman = mb_substr($namaBersih, 0, 120).'.'.$ekstensi;

        return [
            'path_lampiran' => $path,
            'nama_lampiran_asli' => $namaLampiranAman,
            'mime_lampiran' => $file->getMimeType() ?: 'application/octet-stream',
            'ukuran_lampiran_byte' => $file->getSize(),
        ];
    }
}
