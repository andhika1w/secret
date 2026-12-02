<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\User;
use App\Services\AgendaQueryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Menampilkan kalender dan ringkasan jadwal agenda kegiatan.
 */
class AgendaController extends Controller
{
    public function __construct(public AgendaQueryService $agendaQuery) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load('divisi');

        [
            'bulanAktif' => $bulanAktif,
            'bulanSebelumnya' => $bulanSebelumnya,
            'bulanBerikutnya' => $bulanBerikutnya,
            'labelBulan' => $labelBulan,
            'awalBulan' => $awalBulan,
            'akhirBulan' => $akhirBulan,
            'mulaiGrid' => $mulaiGrid,
            'akhirGrid' => $akhirGrid,
        ] = $this->agendaQuery->resolusiRentangBulan($request);

        $rawDivisi = trim((string) $request->query('divisi_id', ''));
        $filterJenis = trim((string) $request->query('jenis', ''));
        $hanyaDitunjuk = $request->boolean('hanya_ditunjuk');
        $cari = trim((string) $request->query('cari', ''));

        $agendaRingkasan = Agenda::query()
            ->terlihatOleh($user)
            ->withExists([
                'anggotaDitunjuk as ditunjuk_saya' => static function (Builder $q) use ($user): void {
                    $q->where('users.id', $user->id);
                },
            ])
            ->get(['id', 'waktu_mulai', 'waktu_selesai']);

        $ringkasan = [
            'bulan_ini' => 0,
            'mendatang' => 0,
            'berlangsung' => 0,
            'ditunjuk_saya' => 0,
        ];

        foreach ($agendaRingkasan as $item) {
            if (
                $item->waktu_mulai !== null
                && $item->waktu_selesai !== null
                && $item->waktu_mulai->lte($akhirBulan)
                && $item->waktu_selesai->gte($awalBulan)
            ) {
                $ringkasan['bulan_ini']++;
            }

            $statusJadwal = $item->statusJadwal();
            if ($statusJadwal === 'mendatang') {
                $ringkasan['mendatang']++;
            } elseif ($statusJadwal === 'berlangsung') {
                $ringkasan['berlangsung']++;
            }

            if ((bool) ($item->ditunjuk_saya ?? false) && $statusJadwal !== 'selesai') {
                $ringkasan['ditunjuk_saya']++;
            }
        }

        $daftarAgendaGrid = $this->agendaQuery
            ->queryAgendaGrid($user, $mulaiGrid, $akhirGrid, $rawDivisi, $filterJenis, $hanyaDitunjuk, $cari)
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
                $kunci = $cursor->format('Y-m-d');
                $agendaByTanggal[$kunci][] = $agendaItem;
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

        $daftarAgendaBulan = $daftarAgendaGrid
            ->filter(static function (Agenda $item) use ($awalBulan, $akhirBulan): bool {
                return $item->waktu_mulai !== null
                    && $item->waktu_selesai !== null
                    && $item->waktu_mulai->lte($akhirBulan)
                    && $item->waktu_selesai->gte($awalBulan);
            })
            ->values();

        $bisaKelolaAgenda = $user->peran->bisaKelolaAgenda();
        $bisaLintasDivisi = $user->peran->bisaKelolaAgendaLintasDivisi();

        $daftarDivisi = $bisaLintasDivisi
            ? Divisi::query()->where('aktif', true)->orderBy('nama')->get()
            : ($user->divisi_id !== null
                ? Divisi::query()->where('id', $user->divisi_id)->get()
                : collect());

        $daftarKandidatTag = $bisaKelolaAgenda
            ? User::query()
                ->with('divisi:id,nama,kode')
                ->where('aktif', true)
                ->when(
                    ! $bisaLintasDivisi && $user->divisi_id !== null,
                    static fn (Builder $q): Builder => $q->where('divisi_id', $user->divisi_id)
                )
                ->orderBy('name')
                ->get(['id', 'name', 'divisi_id', 'peran', 'jabatan', 'nim'])
            : collect();

        return view('agenda.index', [
            'user' => $user,
            'bulanAktif' => $bulanAktif,
            'bulanSebelumnya' => $bulanSebelumnya,
            'bulanBerikutnya' => $bulanBerikutnya,
            'labelBulan' => $labelBulan,
            'hariKalender' => $hariKalender,
            'agendaByTanggal' => $agendaByTanggal,
            'daftarAgendaBulan' => $daftarAgendaBulan,
            'daftarDivisi' => $daftarDivisi,
            'daftarKandidatTag' => $daftarKandidatTag,
            'ringkasan' => $ringkasan,
            'bisaKelolaAgenda' => $bisaKelolaAgenda,
            'bisaLintasDivisi' => $bisaLintasDivisi,
            'bisaKelolaAbsensi' => $user->peran->bisaKelolaAbsensi(),
            'bisaEksporLaporan' => $user->peran->bisaEksporLaporan(),
            'rawDivisi' => $rawDivisi,
            'filterJenis' => $filterJenis,
            'hanyaDitunjuk' => $hanyaDitunjuk,
            'cari' => $cari,
        ]);
    }
}
