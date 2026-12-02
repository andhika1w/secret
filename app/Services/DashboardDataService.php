<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Peran;
use App\Models\Absensi;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\Pengumuman;
use App\Models\SesiAbsensi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Throwable;

class DashboardDataService
{
    /**
     * Mengambil pengumuman terbaru yang boleh dilihat oleh pengguna.
     *
     * @return Collection<int, Pengumuman>
     */
    public function pengumumanTerbaruUntuk(User $user, int $limit = 4): Collection
    {
        return Pengumuman::query()
            ->with('divisi:id,nama,kode')
            ->terlihatOleh($user)
            ->where('status', Pengumuman::STATUS_TERBIT)
            ->orderByDesc('disematkan')
            ->orderByDesc('dipublikasikan_pada')
            ->limit($limit)
            ->get();
    }

    public function jumlahPengumumanAktifUntuk(User $user): int
    {
        return Pengumuman::query()
            ->terlihatOleh($user)
            ->where('status', Pengumuman::STATUS_TERBIT)
            ->count();
    }

    public function jumlahHadirPengguna(User $user): int
    {
        return Absensi::query()
            ->where('user_id', $user->id)
            ->where('status', 'hadir')
            ->count();
    }

    /**
     * Daftar divisi aktif beserta jumlah anggotanya untuk ringkasan dashboard pimpinan.
     *
     * @return Collection<int, Divisi>
     */
    public function daftarDivisiRingkas(): Collection
    {
        return Divisi::query()
            ->where('aktif', true)
            ->withCount('users')
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);
    }

    public function totalPersonelNonSuperadmin(): int
    {
        return User::query()
            ->where('aktif', true)
            ->whereNotIn('peran', [
                Peran::SuperadminPembimbing->value,
                Peran::SuperadminKaprodi->value,
            ])
            ->count();
    }

    /**
     * Mengambil sesi presensi yang sedang dibuka dan belum diisi oleh pengguna ini.
     *
     * @return Collection<int, SesiAbsensi>
     */
    public function sesiAktifBelumAbsen(User $user): Collection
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
    public function dataKalenderDashboard(Request $request, User $user): array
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
