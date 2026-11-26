<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route($request->user()->peran->dashboardRoute());
    }

    public function superadmin(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.superadmin', [
            'user' => $user,
            'ketuaAktif' => User::query()
                ->where('peran', Peran::Ketua)
                ->where('aktif', true)
                ->first(['id', 'name', 'nim', 'periode_aktif']),
            'totalAnggota' => User::query()->where('aktif', true)->count(),
            'totalDivisi' => Divisi::query()->where('aktif', true)->count(),
            'sesiAktifCount' => SesiAbsensi::query()->sedangDibuka()->count(),
        ]);
    }

    public function ketua(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.ketua', [
            'user' => $user,
            'totalAnggota' => User::query()->where('aktif', true)->count(),
            'totalDivisi' => Divisi::query()->where('aktif', true)->count(),
            'sesiBelumAbsen' => $this->sesiAktifBelumAbsen($user),
        ]);
    }

    public function bhp(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.bhp', [
            'user' => $user,
            'isSekretaris' => $user->peran === Peran::BhpSekretaris,
            'isBendahara' => $user->peran === Peran::BhpBendahara,
            'totalAnggota' => User::query()->where('aktif', true)->count(),
            'totalDivisi' => Divisi::query()->where('aktif', true)->count(),
            'sesiBelumAbsen' => $this->sesiAktifBelumAbsen($user),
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
            'sesiBelumAbsen' => $this->sesiAktifBelumAbsen($user),
        ]);
    }

    public function anggota(Request $request): View
    {
        $user = $request->user()->load('divisi');

        return view('dashboard.anggota', [
            'user' => $user,
            'sesiBelumAbsen' => $this->sesiAktifBelumAbsen($user),
            'riwayatHadirCount' => Absensi::query()
                ->where('user_id', $user->id)
                ->where('status', 'hadir')
                ->count(),
        ]);
    }

    /**
     * Mengambil sesi presensi yang sedang dibuka dan belum diisi oleh pengguna ini.
     *
     * @return Collection<int, SesiAbsensi>
     */
    private function sesiAktifBelumAbsen(User $user): Collection
    {
        if (! $user->peran->wajibAbsen()) {
            return collect();
        }

        return SesiAbsensi::query()
            ->with('agenda.divisi')
            ->sedangDibuka()
            ->whereHas('agenda', static function (Builder $q) use ($user): void {
                if (in_array($user->peran, [Peran::KetuaDivisi, Peran::Anggota], true)) {
                    $q->whereNull('divisi_id')->orWhere('divisi_id', $user->divisi_id);
                } elseif ($user->divisi_id !== null) {
                    $q->whereNull('divisi_id')->orWhere('divisi_id', $user->divisi_id);
                }
            })
            ->whereDoesntHave('absensi', static function (Builder $q) use ($user): void {
                $q->where('user_id', $user->id);
            })
            ->orderBy('waktu_tutup')
            ->get();
    }
}
