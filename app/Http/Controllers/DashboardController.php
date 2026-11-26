<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);
    }

    public function ketua(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.ketua', [
            'user' => $user,
            'totalAnggota' => User::query()->where('aktif', true)->count(),
            'totalDivisi' => Divisi::query()->where('aktif', true)->count(),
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
        ]);
    }

    public function anggota(Request $request): View
    {
        $user = $request->user()->load('divisi');

        return view('dashboard.anggota', [
            'user' => $user,
        ]);
    }
}
