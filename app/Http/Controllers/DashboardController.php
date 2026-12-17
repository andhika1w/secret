<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\Persetujuan;
use App\Models\SesiAbsensi;
use App\Models\User;
use App\Services\DashboardDataService;
use App\Services\PersetujuanBerjenjangService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        public DashboardDataService $dashboardData,
        public PersetujuanBerjenjangService $persetujuanService,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->peran->dashboardRoute());
    }

    public function superadmin(Request $request): View
    {
        $user = $request->user();

        $permintaanHapusQuery = Persetujuan::query()
            ->with('persetujuanable.divisi')
            ->where('persetujuanable_type', User::class)
            ->where('tahap', 'hapus_anggota')
            ->where('keputusan', 'menunggu');

        $sesiAktifQuery = SesiAbsensi::query()
            ->with(['divisi', 'agenda.divisi'])
            ->sedangDibuka();

        return view('dashboard.superadmin', [
            'user' => $user,
            'ketuaAktif' => User::query()
                ->where('peran', Peran::Ketua)
                ->where('aktif', true)
                ->first(['id', 'name', 'nim', 'periode_aktif']),
            'totalAnggota' => $this->dashboardData->totalPersonelNonSuperadmin(),
            'totalDivisi' => Divisi::query()->where('aktif', true)->count(),
            'sesiAktifCount' => (clone $sesiAktifQuery)->count(),
            'sesiAktifTerbuka' => $sesiAktifQuery->orderBy('waktu_tutup')->limit(3)->get(),
            'permintaanHapusPendingCount' => (clone $permintaanHapusQuery)->count(),
            'permintaanHapusPending' => $permintaanHapusQuery->latest()->limit(5)->get(),
            'antreanProker' => $this->persetujuanService->dataBannerAntreanUntuk($user),
            'logAktivitasTerbaru' => LogAktivitas::query()
                ->orderByDesc('dibuat_pada')
                ->orderByDesc('id')
                ->limit(6)
                ->get([
                    'id',
                    'nama_pelaku_snapshot',
                    'peran_pelaku_snapshot',
                    'modul',
                    'aksi',
                    'ringkasan',
                    'dibuat_pada',
                ]),
            'pengumumanTerbaru' => $this->dashboardData->pengumumanTerbaruUntuk($user),
            ...$this->dashboardData->dataKalenderDashboard($request, $user),
        ]);
    }

    public function ketua(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.ketua', [
            'user' => $user,
            'totalAnggota' => $this->dashboardData->totalPersonelNonSuperadmin(),
            'totalDivisi' => Divisi::query()->where('aktif', true)->count(),
            'sesiAktifCount' => SesiAbsensi::query()->sedangDibuka()->count(),
            'permintaanHapusPendingCount' => Persetujuan::query()
                ->where('persetujuanable_type', User::class)
                ->where('tahap', 'hapus_anggota')
                ->where('keputusan', 'menunggu')
                ->count(),
            'daftarDivisiRingkas' => $this->dashboardData->daftarDivisiRingkas(),
            'pengumumanTerbaru' => $this->dashboardData->pengumumanTerbaruUntuk($user),
            'sesiBelumAbsen' => $this->dashboardData->sesiAktifBelumAbsen($user),
            'antreanProker' => $this->persetujuanService->dataBannerAntreanUntuk($user),
            ...$this->dashboardData->dataKalenderDashboard($request, $user),
        ]);
    }

    public function bhp(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.bhp', [
            'user' => $user,
            'isSekretaris' => $user->peran === Peran::BhpSekretaris,
            'isBendahara' => $user->peran === Peran::BhpBendahara,
            'totalAnggota' => $this->dashboardData->totalPersonelNonSuperadmin(),
            'totalDivisi' => Divisi::query()->where('aktif', true)->count(),
            'sesiAktifCount' => SesiAbsensi::query()->sedangDibuka()->count(),
            'riwayatHadirCount' => $this->dashboardData->jumlahHadirPengguna($user),
            'daftarDivisiRingkas' => $this->dashboardData->daftarDivisiRingkas(),
            'pengumumanTerbaru' => $this->dashboardData->pengumumanTerbaruUntuk($user),
            'sesiBelumAbsen' => $this->dashboardData->sesiAktifBelumAbsen($user),
            'antreanProker' => $this->persetujuanService->dataBannerAntreanUntuk($user),
            ...$this->dashboardData->dataKalenderDashboard($request, $user),
        ]);
    }

    public function ketuaDivisi(Request $request): View
    {
        $user = $request->user()->load('divisi');

        $daftarAnggotaDivisi = $user->divisi_id
            ? User::query()
                ->where('divisi_id', $user->divisi_id)
                ->where('aktif', true)
                ->orderByRaw("CASE WHEN peran = 'ketua_divisi' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get(['id', 'name', 'nim', 'jabatan', 'peran'])
            : collect();

        return view('dashboard.ketua-divisi', [
            'user' => $user,
            'anggotaDivisi' => $daftarAnggotaDivisi->count(),
            'daftarAnggotaDivisi' => $daftarAnggotaDivisi,
            'agendaMendatangCount' => Agenda::query()
                ->terlihatOleh($user)
                ->where('waktu_selesai', '>=', now())
                ->count(),
            'riwayatHadirCount' => $this->dashboardData->jumlahHadirPengguna($user),
            'pengumumanAktifCount' => $this->dashboardData->jumlahPengumumanAktifUntuk($user),
            'pengumumanTerbaru' => $this->dashboardData->pengumumanTerbaruUntuk($user),
            'sesiBelumAbsen' => $this->dashboardData->sesiAktifBelumAbsen($user),
            'antreanProker' => $this->persetujuanService->dataBannerAntreanUntuk($user),
            ...$this->dashboardData->dataKalenderDashboard($request, $user),
        ]);
    }

    public function anggota(Request $request): View
    {
        $user = $request->user()->load('divisi');

        return view('dashboard.anggota', [
            'user' => $user,
            'sesiBelumAbsen' => $this->dashboardData->sesiAktifBelumAbsen($user),
            'riwayatHadirCount' => $this->dashboardData->jumlahHadirPengguna($user),
            'agendaDitunjukCount' => Agenda::query()
                ->terlihatOleh($user)
                ->where('waktu_selesai', '>=', now())
                ->whereHas('anggotaDitunjuk', static function (Builder $q) use ($user): void {
                    $q->where('users.id', $user->id);
                })
                ->count(),
            'pengumumanAktifCount' => $this->dashboardData->jumlahPengumumanAktifUntuk($user),
            'pengumumanTerbaru' => $this->dashboardData->pengumumanTerbaruUntuk($user),
            'profilBelumLengkap' => blank($user->no_hp) || blank($user->alamat),
            ...$this->dashboardData->dataKalenderDashboard($request, $user),
        ]);
    }
}
