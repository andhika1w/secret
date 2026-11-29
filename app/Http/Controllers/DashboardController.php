<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Absensi;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\SesiAbsensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Throwable;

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
            ...$this->dataKalenderDashboard($request, $user),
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
            ...$this->dataKalenderDashboard($request, $user),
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
            ...$this->dataKalenderDashboard($request, $user),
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
            ...$this->dataKalenderDashboard($request, $user),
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
            ...$this->dataKalenderDashboard($request, $user),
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
            ->with(['divisi', 'agenda.divisi'])
            ->sedangDibuka()
            ->terlihatOleh($user)
            ->whereDoesntHave('absensi', static function (Builder $q) use ($user): void {
                $q->where('user_id', $user->id);
            })
            ->orderBy('waktu_tutup')
            ->get();
    }

    /**
     * Menyiapkan data grid kalender bulanan dan daftar agenda terdekat untuk widget dashboard.
     *
     * @return array{
     *     kalenderBulanAktif: string,
     *     kalenderBulanSebelumnya: string,
     *     kalenderBulanBerikutnya: string,
     *     kalenderLabelBulan: string,
     *     kalenderHari: list<array{tanggal: Carbon, kunci: string, dalamBulan: bool, hariIni: bool}>,
     *     kalenderAgendaByTanggal: array<string, list<Agenda>>,
     *     kalenderAgendaTerdekat: Collection<int, Agenda>,
     *     kalenderBisaKelolaAgenda: bool
     * }
     */
    private function dataKalenderDashboard(Request $request, User $user): array
    {
        $bulanParam = trim((string) $request->query('bulan', ''));
        $bulanObj = now()->startOfMonth();

        if ($bulanParam !== '' && preg_match('/^\d{4}-\d{2}$/', $bulanParam) === 1) {
            try {
                $parsed = Carbon::createFromFormat('Y-m', $bulanParam);
                if ($parsed !== false) {
                    $bulanObj = $parsed->startOfMonth();
                }
            } catch (Throwable) {
                $bulanObj = now()->startOfMonth();
            }
        }

        $awalBulan = $bulanObj->copy()->startOfMonth();
        $akhirBulan = $bulanObj->copy()->endOfMonth();
        $mulaiGrid = $awalBulan->copy()->startOfWeek(Carbon::MONDAY);
        $akhirGrid = $akhirBulan->copy()->endOfWeek(Carbon::SUNDAY);

        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $daftarAgendaGrid = Agenda::query()
            ->with([
                'divisi',
                'pembuat',
                'anggotaDitunjuk:id,name,divisi_id,peran,jabatan',
                'anggotaDitunjuk.divisi:id,nama,kode',
            ])
            ->withCount('sesiAbsensi')
            ->terlihatOleh($user)
            ->where('waktu_mulai', '<=', $akhirGrid)
            ->where('waktu_selesai', '>=', $mulaiGrid)
            ->orderBy('waktu_mulai')
            ->get();

        $agendaByTanggal = [];
        $batasAwalGrid = $mulaiGrid->copy()->startOfDay();
        $batasAkhirGrid = $akhirGrid->copy()->startOfDay();

        foreach ($daftarAgendaGrid as $agendaItem) {
            if ($agendaItem->waktu_mulai === null || $agendaItem->waktu_selesai === null) {
                continue;
            }

            $mulaiItem = $agendaItem->waktu_mulai->copy()->startOfDay();
            $selesaiItem = $agendaItem->waktu_selesai->copy()->startOfDay();

            $cursor = $mulaiItem->lt($batasAwalGrid) ? $batasAwalGrid->copy() : $mulaiItem;
            $batas = $selesaiItem->gt($batasAkhirGrid) ? $batasAkhirGrid->copy() : $selesaiItem;

            while ($cursor->lte($batas)) {
                $agendaByTanggal[$cursor->format('Y-m-d')][] = $agendaItem;
                $cursor->addDay();
            }
        }

        $hariKalender = [];
        $cursorKalender = $batasAwalGrid->copy();

        while ($cursorKalender->lte($batasAkhirGrid)) {
            $hariKalender[] = [
                'tanggal' => $cursorKalender->copy(),
                'kunci' => $cursorKalender->format('Y-m-d'),
                'dalamBulan' => $cursorKalender->month === $awalBulan->month,
                'hariIni' => $cursorKalender->isToday(),
            ];
            $cursorKalender->addDay();
        }

        $agendaTerdekat = Agenda::query()
            ->with([
                'divisi',
                'pembuat',
                'anggotaDitunjuk:id,name,divisi_id,peran,jabatan',
                'anggotaDitunjuk.divisi:id,nama,kode',
            ])
            ->withCount('sesiAbsensi')
            ->terlihatOleh($user)
            ->where('waktu_selesai', '>=', now())
            ->orderBy('waktu_mulai')
            ->limit(5)
            ->get();

        return [
            'kalenderBulanAktif' => $awalBulan->format('Y-m'),
            'kalenderBulanSebelumnya' => $awalBulan->copy()->subMonth()->format('Y-m'),
            'kalenderBulanBerikutnya' => $awalBulan->copy()->addMonth()->format('Y-m'),
            'kalenderLabelBulan' => ($namaBulan[$awalBulan->month] ?? $awalBulan->format('F')).' '.$awalBulan->year,
            'kalenderHari' => $hariKalender,
            'kalenderAgendaByTanggal' => $agendaByTanggal,
            'kalenderAgendaTerdekat' => $agendaTerdekat,
            'kalenderBisaKelolaAgenda' => $user->peran->bisaKelolaAgenda(),
        ];
    }
}
