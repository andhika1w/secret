<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Agenda;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Throwable;

class AgendaQueryService
{
    /**
     * @return array{
     *     bulanAktif: string,
     *     bulanSebelumnya: string,
     *     bulanBerikutnya: string,
     *     labelBulan: string,
     *     awalBulan: Carbon,
     *     akhirBulan: Carbon,
     *     mulaiGrid: Carbon,
     *     akhirGrid: Carbon
     * }
     */
    public function resolusiRentangBulan(Request $request): array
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

        return [
            'bulanAktif' => $awalBulan->format('Y-m'),
            'bulanSebelumnya' => $awalBulan->copy()->subMonth()->format('Y-m'),
            'bulanBerikutnya' => $awalBulan->copy()->addMonth()->format('Y-m'),
            'labelBulan' => ($namaBulan[$awalBulan->month] ?? $awalBulan->format('F')).' '.$awalBulan->year,
            'awalBulan' => $awalBulan,
            'akhirBulan' => $akhirBulan,
            'mulaiGrid' => $awalBulan->copy()->startOfWeek(Carbon::MONDAY),
            'akhirGrid' => $akhirBulan->copy()->endOfWeek(Carbon::SUNDAY),
        ];
    }

    /**
     * @return Builder<Agenda>
     */
    public function queryAgendaGrid(
        User $user,
        Carbon $mulaiGrid,
        Carbon $akhirGrid,
        string $rawDivisi,
        string $filterJenis,
        bool $hanyaDitunjuk,
        string $cari,
    ): Builder {
        $query = Agenda::query()
            ->with([
                'divisi',
                'pembuat',
                'anggotaDitunjuk:id,name,divisi_id,peran,jabatan,nim',
                'anggotaDitunjuk.divisi:id,nama,kode',
                'pendaftarAktif.user:id,name,nim,divisi_id,peran,jabatan',
                'pendaftarAktif.user.divisi:id,nama,kode',
            ])
            ->withCount(['sesiAbsensi', 'pendaftarAktif'])
            ->terlihatOleh($user)
            ->where('waktu_mulai', '<=', $akhirGrid)
            ->where('waktu_selesai', '>=', $mulaiGrid);

        if ($rawDivisi === 'global') {
            $query->whereNull('divisi_id');
        } elseif ($rawDivisi !== '' && ctype_digit($rawDivisi)) {
            $query->where('divisi_id', (int) $rawDivisi);
        }

        if ($filterJenis !== '' && array_key_exists($filterJenis, Agenda::JENIS_OPTIONS)) {
            $query->where('jenis', $filterJenis);
        }

        if ($hanyaDitunjuk) {
            $query->whereHas('anggotaDitunjuk', static function (Builder $q) use ($user): void {
                $q->where('users.id', $user->id);
            });
        }

        if ($cari !== '') {
            $query->where(static function (Builder $q) use ($cari): void {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('lokasi', 'like', "%{$cari}%")
                    ->orWhere('deskripsi', 'like', "%{$cari}%");
            });
        }

        return $query->orderBy('waktu_mulai');
    }
}
