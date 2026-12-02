<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Services\AgendaQueryService;
use App\Services\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengekspor jadwal agenda bulanan dan daftar peserta terdaftar ke format CSV.
 */
class EksporAgendaController extends Controller
{
    public function __construct(public AgendaQueryService $agendaQuery) {}

    public function ekspor(Request $request, CsvExporter $exporter): StreamedResponse
    {
        $user = $request->user();

        if (! $user->peran->bisaEksporLaporan()) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya pengurus yang dapat mengekspor jadwal agenda.');
        }

        [
            'bulanAktif' => $bulanAktif,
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

        $daftarAgenda = $this->agendaQuery
            ->queryAgendaGrid($user, $mulaiGrid, $akhirGrid, $rawDivisi, $filterJenis, $hanyaDitunjuk, $cari)
            ->get()
            ->filter(static function (Agenda $item) use ($awalBulan, $akhirBulan): bool {
                return $item->waktu_mulai !== null
                    && $item->waktu_selesai !== null
                    && $item->waktu_mulai->lte($akhirBulan)
                    && $item->waktu_selesai->gte($awalBulan);
            })
            ->values();

        $rows = [];
        foreach ($daftarAgenda as $index => $item) {
            $rows[] = [
                $index + 1,
                $item->judul,
                $item->labelJenis(),
                $item->divisi ? 'Divisi '.$item->divisi->nama : 'Seluruh Biro',
                $item->waktu_mulai?->format('Y-m-d H:i'),
                $item->waktu_selesai?->format('Y-m-d H:i'),
                $item->lokasi,
                $item->kuota_peserta ?? 'Tanpa Batas',
                $item->pendaftar_aktif_count ?? 0,
            ];
        }

        return $exporter->download(
            "jadwal-agenda-{$bulanAktif}.csv",
            [
                ['Judul Laporan', "Jadwal Agenda Kegiatan ({$labelBulan})"],
                ['Tanggal Cetak', now()->format('d M Y, H:i').' WIB'],
                ['Dicetak Oleh', "{$user->name} ({$user->labelJabatan()})"],
                ['Filter Cakupan', $rawDivisi !== '' ? $rawDivisi : 'Semua'],
                ['Filter Jenis', $filterJenis !== '' ? (Agenda::JENIS_OPTIONS[$filterJenis] ?? $filterJenis) : 'Semua'],
            ],
            ['No', 'Judul Agenda', 'Jenis', 'Cakupan', 'Waktu Mulai', 'Waktu Selesai', 'Ruangan / Lokasi', 'Kuota', 'Pendaftar Aktif'],
            $rows,
        );
    }

    public function eksporPendaftar(Request $request, Agenda $agenda, CsvExporter $exporter): StreamedResponse
    {
        $user = $request->user();

        if (! $user->peran->bisaEksporLaporan()) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya pengurus yang dapat mengekspor daftar pendaftar agenda.');
        }

        $terlihat = Agenda::query()
            ->terlihatOleh($user)
            ->whereKey($agenda->id)
            ->exists();

        if (! $terlihat) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses mengekspor pendaftar agenda ini.');
        }

        $agenda->load(['divisi', 'pendaftarAktif.user.divisi']);

        $rows = [];
        foreach ($agenda->pendaftarAktif as $index => $pendaftaran) {
            $peserta = $pendaftaran->user;
            $rows[] = [
                $index + 1,
                $peserta?->name ?? '-',
                $peserta?->nim ?? '-',
                $peserta?->labelJabatan() ?? '-',
                $peserta?->divisi?->nama ?? 'Pengurus Inti',
                $pendaftaran->didaftar_pada?->format('Y-m-d H:i'),
            ];
        }

        $slug = Str::slug($agenda->judul) ?: 'agenda';

        return $exporter->download(
            "pendaftar-{$slug}.csv",
            [
                ['Judul Laporan', "Daftar Peserta Terdaftar — {$agenda->judul}"],
                ['Waktu Agenda', ($agenda->waktu_mulai?->format('d M Y H:i') ?? '-').' s.d. '.($agenda->waktu_selesai?->format('H:i') ?? '-').' WIB'],
                ['Ruangan / Lokasi', $agenda->lokasi],
                ['Tanggal Cetak', now()->format('d M Y, H:i').' WIB'],
                ['Dicetak Oleh', "{$user->name} ({$user->labelJabatan()})"],
            ],
            ['No', 'Nama', 'NIM', 'Jabatan', 'Divisi', 'Waktu Daftar'],
            $rows,
        );
    }
}
