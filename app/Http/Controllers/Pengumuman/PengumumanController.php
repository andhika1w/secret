<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pengumuman;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\Pengumuman;
use App\Models\PengumumanDibaca;
use App\Models\User;
use App\Policies\PengumumanPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengumumanController extends Controller
{
    public function __construct(public PengumumanPolicy $policy) {}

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

        $namaUnduh = basename((string) ($pengumuman->nama_lampiran_asli ?? basename($pengumuman->path_lampiran)));
        $namaUnduh = preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', '-', $namaUnduh) ?: basename($pengumuman->path_lampiran);

        return Storage::disk('local')->download(
            $pengumuman->path_lampiran,
            $namaUnduh,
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
}
