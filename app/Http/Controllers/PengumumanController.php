<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\Pengumuman;
use App\Models\PengumumanDibaca;
use App\Models\User;
use App\Policies\PengumumanPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengumumanController extends Controller
{
    public function __construct(public PengumumanPolicy $policy) {}

    public function publikIndex(Request $request): View
    {
        Pengumuman::sinkronkanTerjadwal();

        $tab = (string) $request->query('tab', Pengumuman::STATUS_TERBIT);

        if (! in_array($tab, [Pengumuman::STATUS_TERBIT, Pengumuman::STATUS_ARSIP], true)) {
            $tab = Pengumuman::STATUS_TERBIT;
        }

        $cari = trim((string) $request->query('cari', ''));

        $query = Pengumuman::query()
            ->terlihatOleh(null)
            ->where('status', $tab)
            ->orderByDesc('disematkan')
            ->orderByDesc('dipublikasikan_pada')
            ->orderByDesc('id');

        if ($cari !== '') {
            $query->where(static function (Builder $q) use ($cari): void {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('isi', 'like', "%{$cari}%");
            });
        }

        return view('pengumuman.publik-index', [
            'daftarPengumuman' => $query->get(),
            'tab' => $tab,
            'cari' => $cari,
        ]);
    }

    public function publikShow(Pengumuman $pengumuman): View
    {
        Pengumuman::sinkronkanTerjadwal();
        $pengumuman->refresh();

        if (! $this->policy->lihat(null, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Pengumuman ini hanya untuk kalangan internal.');
        }

        return view('pengumuman.publik-show', [
            'pengumuman' => $pengumuman,
        ]);
    }

    public function publikLampiran(Pengumuman $pengumuman): StreamedResponse
    {
        Pengumuman::sinkronkanTerjadwal();
        $pengumuman->refresh();

        if (! $this->policy->lihat(null, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Lampiran ini tidak tersedia untuk akses publik.');
        }

        if ($pengumuman->path_lampiran === null || ! Storage::disk('local')->exists($pengumuman->path_lampiran)) {
            abort(Response::HTTP_NOT_FOUND, 'Berkas lampiran tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $pengumuman->path_lampiran,
            $pengumuman->nama_lampiran_asli ?? basename($pengumuman->path_lampiran),
        );
    }

    public function index(Request $request): View
    {
        Pengumuman::sinkronkanTerjadwal();

        $user = $request->user()->load('divisi');
        $isSuperadmin = $user->peran->isSuperadmin();

        $tab = (string) $request->query('tab', Pengumuman::STATUS_TERBIT);
        $allowedTabs = [Pengumuman::STATUS_TERBIT, Pengumuman::STATUS_DRAFT, Pengumuman::STATUS_ARSIP];

        if ($isSuperadmin) {
            $allowedTabs[] = 'sampah';
        }

        if (! in_array($tab, $allowedTabs, true)) {
            $tab = Pengumuman::STATUS_TERBIT;
        }

        $filterCakupan = trim((string) $request->query('cakupan', ''));
        $cari = trim((string) $request->query('cari', ''));

        if ($tab === 'sampah') {
            $query = Pengumuman::onlyTrashed()->with(['divisi', 'pembuat']);
        } else {
            $query = Pengumuman::query()
                ->with(['divisi', 'pembuat'])
                ->withCount('pembaca')
                ->terlihatOleh($user);

            if ($tab === Pengumuman::STATUS_DRAFT) {
                $query->whereIn('status', [Pengumuman::STATUS_DRAFT, Pengumuman::STATUS_TERJADWAL]);
            } else {
                $query->where('status', $tab);
            }
        }

        if (in_array($filterCakupan, [Pengumuman::CAKUPAN_UMUM, Pengumuman::CAKUPAN_INTERNAL, Pengumuman::CAKUPAN_DIVISI], true)) {
            $query->where('cakupan', $filterCakupan);
        }

        if ($cari !== '') {
            $query->where(static function (Builder $q) use ($cari): void {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('isi', 'like', "%{$cari}%");
            });
        }

        $daftarPengumuman = $query
            ->orderByDesc('disematkan')
            ->orderByDesc('dipublikasikan_pada')
            ->orderByDesc('id')
            ->get();

        $sudahDibacaIds = PengumumanDibaca::query()
            ->where('user_id', $user->id)
            ->whereIn('pengumuman_id', $daftarPengumuman->pluck('id'))
            ->pluck('pengumuman_id')
            ->all();

        [$opsiCakupan, $opsiDivisi] = $this->opsiTargetUntuk($user);

        $jumlahSampah = $isSuperadmin ? Pengumuman::onlyTrashed()->count() : 0;

        $jumlahDraftTerjadwal = Pengumuman::query()
            ->terlihatOleh($user)
            ->whereIn('status', [Pengumuman::STATUS_DRAFT, Pengumuman::STATUS_TERJADWAL])
            ->count();

        return view('pengumuman.index', [
            'user' => $user,
            'daftarPengumuman' => $daftarPengumuman,
            'sudahDibacaIds' => $sudahDibacaIds,
            'tab' => $tab,
            'filterCakupan' => $filterCakupan,
            'cari' => $cari,
            'bisaBuat' => $user->bisaBuatPengumuman(),
            'bisaTerbitkanLangsung' => ! $user->adalahAnggotaPublika() && $user->bisaBuatPengumuman(),
            'adalahAnggotaPublika' => $user->adalahAnggotaPublika(),
            'adalahPersonelPublika' => $user->adalahPersonelPublika(),
            'adalahPimpinan' => $user->adalahPimpinanLintasDivisi(),
            'isSuperadmin' => $isSuperadmin,
            'opsiCakupan' => $opsiCakupan,
            'opsiDivisi' => $opsiDivisi,
            'jumlahDraftTerjadwal' => $jumlahDraftTerjadwal,
            'jumlahSampah' => $jumlahSampah,
        ]);
    }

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

    public function show(Request $request, int $id): View
    {
        Pengumuman::sinkronkanTerjadwal();

        $user = $request->user()->load('divisi');

        $pengumuman = Pengumuman::withTrashed()
            ->with(['divisi', 'pembuat', 'penerbit'])
            ->findOrFail($id);

        if (! $this->policy->lihat($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses untuk melihat pengumuman ini.');
        }

        if ($pengumuman->deleted_at === null && $pengumuman->status === Pengumuman::STATUS_TERBIT) {
            PengumumanDibaca::query()->firstOrCreate(
                [
                    'pengumuman_id' => $pengumuman->id,
                    'user_id' => $user->id,
                ],
                [
                    'dibaca_pada' => now(),
                ],
            );
        }

        $bisaLihatReadReceipt = $this->policy->lihatReadReceipt($user, $pengumuman);
        $daftarPembaca = collect();
        $totalTargetAnggota = 0;

        if ($bisaLihatReadReceipt) {
            $daftarPembaca = $pengumuman->pembaca()
                ->with('user.divisi')
                ->orderByDesc('dibaca_pada')
                ->get();

            $targetQuery = User::query()->where('aktif', true);

            if ($pengumuman->cakupan === Pengumuman::CAKUPAN_DIVISI && $pengumuman->divisi_id !== null) {
                $targetQuery->where('divisi_id', $pengumuman->divisi_id);
            }

            $totalTargetAnggota = $targetQuery->count();
        }

        $auditLogs = $user->adalahPimpinanLintasDivisi()
            ? LogAktivitas::query()
                ->where('entitas_tipe', Pengumuman::class)
                ->where('entitas_id', $pengumuman->id)
                ->orderByDesc('dibuat_pada')
                ->get()
            : collect();

        [$opsiCakupan, $opsiDivisi] = $this->opsiTargetUntuk($user);

        return view('pengumuman.show', [
            'user' => $user,
            'pengumuman' => $pengumuman,
            'bisaSunting' => $this->policy->sunting($user, $pengumuman),
            'bisaTerbitkanAtauArsip' => $this->policy->terbitkanAtauArsipkan($user, $pengumuman),
            'bisaPulihkan' => $pengumuman->deleted_at !== null && $this->policy->pulihkan($user),
            'bisaLihatReadReceipt' => $bisaLihatReadReceipt,
            'daftarPembaca' => $daftarPembaca,
            'totalTargetAnggota' => $totalTargetAnggota,
            'auditLogs' => $auditLogs,
            'opsiCakupan' => $opsiCakupan,
            'opsiDivisi' => $opsiDivisi,
        ]);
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

        if ($request->boolean('hapus_lampiran') && $pengumuman->path_lampiran !== null) {
            Storage::disk('local')->delete($pengumuman->path_lampiran);
            $lampiranData = [
                'path_lampiran' => null,
                'nama_lampiran_asli' => null,
                'mime_lampiran' => null,
                'ukuran_lampiran_byte' => null,
            ];
        }

        if ($request->hasFile('lampiran')) {
            if ($pengumuman->path_lampiran !== null) {
                Storage::disk('local')->delete($pengumuman->path_lampiran);
            }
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

    public function terbitkan(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $request->user()->load('divisi');

        if (! $this->policy->terbitkanAtauArsipkan($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki izin menerbitkan atau menjadwalkan pengumuman ini.');
        }

        $validated = $request->validate([
            'aksi_terbit' => ['nullable', 'string', Rule::in([Pengumuman::STATUS_TERBIT, Pengumuman::STATUS_TERJADWAL])],
            'dijadwalkan_pada' => ['nullable', 'required_if:aksi_terbit,terjadwal', 'date', 'after:now'],
        ]);

        $aksi = (string) ($validated['aksi_terbit'] ?? Pengumuman::STATUS_TERBIT);

        if ($aksi === Pengumuman::STATUS_TERJADWAL) {
            $pengumuman->update([
                'status' => Pengumuman::STATUS_TERJADWAL,
                'dijadwalkan_pada' => $validated['dijadwalkan_pada'],
                'diterbitkan_oleh' => $user->id,
                'nama_penerbit_snapshot' => $user->name,
                'diarsipkan_pada' => null,
            ]);

            LogAktivitas::catat(
                pelaku: $user,
                aksi: 'announcement_scheduled',
                modul: 'pengumuman',
                ringkasan: "Menjadwalkan pengumuman '{$pengumuman->judul}'.",
                entitas: $pengumuman,
                dataBaru: ['dijadwalkan_pada' => $pengumuman->dijadwalkan_pada?->toDateTimeString()],
                request: $request,
            );

            return back()->with('status', 'Pengumuman berhasil dijadwalkan.');
        }

        $pengumuman->update([
            'status' => Pengumuman::STATUS_TERBIT,
            'dipublikasikan_pada' => now(),
            'dijadwalkan_pada' => null,
            'diarsipkan_pada' => null,
            'diterbitkan_oleh' => $user->id,
            'nama_penerbit_snapshot' => $user->name,
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_published',
            modul: 'pengumuman',
            ringkasan: "Menerbitkan pengumuman '{$pengumuman->judul}' (cakupan: {$pengumuman->cakupan}).",
            entitas: $pengumuman,
            request: $request,
        );

        return back()->with('status', 'Pengumuman resmi diterbitkan.');
    }

    public function arsipkan(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $request->user()->load('divisi');

        if (! $this->policy->terbitkanAtauArsipkan($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki izin mengarsipkan pengumuman ini.');
        }

        $pengumuman->update([
            'status' => Pengumuman::STATUS_ARSIP,
            'diarsipkan_pada' => now(),
            'disematkan' => false,
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_archived',
            modul: 'pengumuman',
            ringkasan: "Mengarsipkan pengumuman '{$pengumuman->judul}'.",
            entitas: $pengumuman,
            request: $request,
        );

        return back()->with('status', 'Pengumuman dipindahkan ke arsip.');
    }

    public function destroy(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $request->user()->load('divisi');

        if (! $this->policy->terbitkanAtauArsipkan($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki izin menghapus pengumuman ini.');
        }

        $judul = $pengumuman->judul;
        $pengumuman->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_deleted',
            modul: 'pengumuman',
            ringkasan: "Menghapus sementara (soft delete) pengumuman '{$judul}'.",
            entitas: $pengumuman,
            request: $request,
        );

        return redirect()
            ->route('pengumuman.index')
            ->with('status', "Pengumuman '{$judul}' telah dihapus sementara.");
    }

    public function pulihkan(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        if (! $this->policy->pulihkan($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Superadmin yang dapat memulihkan pengumuman yang terhapus.');
        }

        $pengumuman = Pengumuman::withTrashed()->findOrFail($id);
        $pengumuman->restore();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_restored',
            modul: 'pengumuman',
            ringkasan: "Superadmin memulihkan pengumuman '{$pengumuman->judul}'.",
            entitas: $pengumuman,
            request: $request,
        );

        return redirect()
            ->route('pengumuman.show', $pengumuman)
            ->with('status', 'Pengumuman berhasil dipulihkan.');
    }

    public function unduhLampiran(Request $request, int $id): StreamedResponse
    {
        $user = $request->user()->load('divisi');
        $pengumuman = Pengumuman::withTrashed()->findOrFail($id);

        if (! $this->policy->lihat($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengunduh lampiran pengumuman ini.');
        }

        if ($pengumuman->path_lampiran === null || ! Storage::disk('local')->exists($pengumuman->path_lampiran)) {
            abort(Response::HTTP_NOT_FOUND, 'Berkas lampiran tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $pengumuman->path_lampiran,
            $pengumuman->nama_lampiran_asli ?? basename($pengumuman->path_lampiran),
        );
    }

    /**
     * Menghasilkan opsi cakupan dan divisi yang ketat sesuai peran (Publika tidak pernah melihat divisi lain).
     *
     * @return array{0: list<string>, 1: Collection<int, Divisi>}
     */
    private function opsiTargetUntuk(User $user): array
    {
        if ($user->adalahPimpinanLintasDivisi()) {
            return [
                [Pengumuman::CAKUPAN_UMUM, Pengumuman::CAKUPAN_INTERNAL, Pengumuman::CAKUPAN_DIVISI],
                Divisi::query()->where('aktif', true)->orderBy('nama')->get(),
            ];
        }

        if ($user->adalahPersonelPublika()) {
            return [
                [Pengumuman::CAKUPAN_UMUM, Pengumuman::CAKUPAN_INTERNAL, Pengumuman::CAKUPAN_DIVISI],
                Divisi::query()->where('id', $user->divisi_id)->where('aktif', true)->get(),
            ];
        }

        if ($user->peran === Peran::KetuaDivisi && $user->divisi_id !== null) {
            return [
                [Pengumuman::CAKUPAN_DIVISI],
                Divisi::query()->where('id', $user->divisi_id)->where('aktif', true)->get(),
            ];
        }

        return [[], collect()];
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

        return [
            'path_lampiran' => $path,
            'nama_lampiran_asli' => $file->getClientOriginalName(),
            'mime_lampiran' => $file->getClientMimeType(),
            'ukuran_lampiran_byte' => $file->getSize(),
        ];
    }
}
