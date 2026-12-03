<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Services\AgendaQueryService;
use App\Services\ExcelExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengekspor jadwal agenda bulanan dan daftar peserta terdaftar ke format Excel (.xlsx).
 */
class EksporAgendaController extends Controller
{
    public function __construct(public AgendaQueryService $agendaQuery) {}

    public function ekspor(Request $request, ExcelExporter $exporter): StreamedResponse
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
        $totalKuota = 0;
        $totalPendaftar = 0;

        foreach ($daftarAgenda as $index => $item) {
            $kuotaNilai = $item->kuota_peserta !== null ? (int) $item->kuota_peserta : 'Tanpa Batas';
            $pendaftarNilai = (int) ($item->pendaftar_aktif_count ?? 0);

            if (is_int($kuotaNilai)) {
                $totalKuota += $kuotaNilai;
            }
            $totalPendaftar += $pendaftarNilai;

            $rows[] = [
                $index + 1,
                $item->judul,
                $item->labelJenis(),
                $item->divisi ? 'Divisi '.$item->divisi->nama : 'Seluruh Biro',
                $item->waktu_mulai?->format('d M Y, H:i') ?? '-',
                $item->waktu_selesai?->format('d M Y, H:i') ?? '-',
                $item->lokasi,
                $kuotaNilai,
                $pendaftarNilai,
            ];
        }

        $renderCount = $daftarAgenda->isNotEmpty() ? $daftarAgenda->count() : 15;
        $lastDataRow = 9 + $renderCount;

        $labelCakupanFilter = 'Semua';
        if ($rawDivisi === 'global') {
            $labelCakupanFilter = 'Seluruh Biro';
        } elseif ($rawDivisi !== '' && ctype_digit($rawDivisi)) {
            $namaDivisi = Divisi::query()->whereKey((int) $rawDivisi)->value('nama');
            $labelCakupanFilter = $namaDivisi !== null ? 'Divisi '.$namaDivisi : $rawDivisi;
        }

        $divisiAktif = Divisi::query()->where('aktif', true)->orderBy('nama')->pluck('nama');
        $opsiCakupanValidasi = ['Seluruh Biro'];
        foreach ($divisiAktif as $namaDiv) {
            $opsiCakupanValidasi[] = 'Divisi '.$namaDiv;
        }

        return $exporter->downloadReport("jadwal-agenda-{$bulanAktif}.xlsx", [
            'sheetName' => 'Jadwal Agenda',
            'title' => 'JADWAL AGENDA KEGIATAN',
            'subtitle' => 'Template Laporan & Rekapitulasi Agenda Kegiatan',
            'metaLeft' => [
                ['label' => 'Judul Laporan', 'value' => "Jadwal Agenda Kegiatan ({$labelBulan})"],
                ['label' => 'Tanggal Cetak', 'value' => now()->format('d M Y, H:i').' WIB'],
                ['label' => 'Dicetak Oleh', 'value' => "{$user->name} ({$user->labelJabatan()})"],
            ],
            'metaRight' => [
                ['label' => 'Filter Cakupan', 'value' => $labelCakupanFilter],
                ['label' => 'Filter Jenis', 'value' => $filterJenis !== '' ? (Agenda::JENIS_OPTIONS[$filterJenis] ?? $filterJenis) : 'Semua'],
                [
                    'label' => 'Total Agenda',
                    'value' => ['formula' => "COUNTA(B10:B{$lastDataRow})", 'value' => $daftarAgenda->count()],
                    'highlight' => true,
                ],
            ],
            'sectionTitle' => 'DAFTAR AGENDA KEGIATAN',
            'columns' => [
                ['header' => 'No', 'width' => 6, 'align' => 'center'],
                ['header' => 'Judul Agenda', 'width' => 34, 'align' => 'left'],
                ['header' => 'Jenis', 'width' => 14, 'align' => 'center'],
                ['header' => 'Cakupan', 'width' => 20, 'align' => 'left'],
                ['header' => 'Waktu Mulai', 'width' => 19, 'align' => 'center'],
                ['header' => 'Waktu Selesai', 'width' => 19, 'align' => 'center'],
                ['header' => 'Ruangan / Lokasi', 'width' => 26, 'align' => 'left'],
                ['header' => 'Kuota', 'width' => 13, 'align' => 'center'],
                ['header' => 'Pendaftar Aktif', 'width' => 15, 'align' => 'center'],
            ],
            'rows' => $rows,
            'minEmptyRows' => 15,
            'autoNumberFirstCol' => true,
            'autoNumberCheckCol' => 'B',
            'totalRow' => [
                'label' => 'TOTAL KESELURUHAN',
                'labelMergeEndCol' => 7,
                'values' => [
                    8 => ['formula' => "SUM(H10:H{$lastDataRow})", 'value' => $totalKuota],
                    9 => ['formula' => "SUM(I10:I{$lastDataRow})", 'value' => $totalPendaftar],
                ],
            ],
            'validations' => [
                ['col' => 'C', 'options' => array_values(Agenda::JENIS_OPTIONS)],
                ['col' => 'D', 'options' => $opsiCakupanValidasi],
            ],
            'guideSheet' => [
                'sheetName' => 'Panduan',
                'title' => 'PANDUAN PENGGUNAAN TEMPLATE JADWAL AGENDA',
                'headers' => ['Kolom / Bagian', 'Keterangan', 'Contoh Pengisian'],
                'widths' => [28, 56, 44],
                'rows' => [
                    ['Metadata Laporan (Baris 4–6)', 'Informasi identitas laporan, waktu cetak, penanggung jawab, serta filter yang digunakan.', "Judul Laporan: Jadwal Agenda Kegiatan ({$labelBulan})"],
                    ['No', 'Terisi otomatis menggunakan rumus saat kolom Judul Agenda diisi.', '1, 2, 3, ...'],
                    ['Judul Agenda', 'Nama atau topik utama kegiatan yang akan dilaksanakan.', 'Rapat Koordinasi Divisi Akhir Tahun'],
                    ['Jenis', 'Kategori kegiatan (tersedia dropdown pilihan).', implode(' / ', array_values(Agenda::JENIS_OPTIONS))],
                    ['Cakupan', 'Target peserta atau lingkup kegiatan (tersedia dropdown pilihan).', 'Seluruh Biro / Divisi Terkait'],
                    ['Waktu Mulai & Selesai', 'Tanggal dan jam pelaksanaan kegiatan.', '05 Dec 2026, 09:00'],
                    ['Ruangan / Lokasi', 'Tempat pelaksanaan kegiatan secara luring maupun tautan daring.', 'Aula Utama Lt. 2 / Zoom Meeting'],
                    ['Kuota', 'Batas maksimal jumlah peserta yang dapat mengikuti agenda.', '50'],
                    ['Pendaftar Aktif', 'Jumlah peserta yang telah terdaftar dan terkonfirmasi.', '38'],
                ],
            ],
        ]);
    }

    public function eksporPendaftar(Request $request, Agenda $agenda, ExcelExporter $exporter): StreamedResponse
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
                $peserta?->nim ?: '-',
                $peserta?->labelJabatan() ?? '-',
                $peserta?->divisi?->nama ?? 'Pengurus Inti',
                $pendaftaran->didaftar_pada?->format('d M Y, H:i') ?? '-',
            ];
        }

        $renderCount = max(1, count($rows));
        $lastDataRow = 9 + $renderCount;
        $slug = Str::slug($agenda->judul) ?: 'agenda';

        return $exporter->downloadReport("pendaftar-{$slug}.xlsx", [
            'sheetName' => 'Daftar Pendaftar',
            'title' => 'DAFTAR PESERTA TERDAFTAR AGENDA',
            'subtitle' => $agenda->judul,
            'metaLeft' => [
                ['label' => 'Judul Agenda', 'value' => $agenda->judul],
                ['label' => 'Waktu Agenda', 'value' => ($agenda->waktu_mulai?->format('d M Y, H:i') ?? '-').' – '.($agenda->waktu_selesai?->format('H:i') ?? '-').' WIB'],
                ['label' => 'Ruangan / Lokasi', 'value' => $agenda->lokasi],
            ],
            'metaRight' => [
                ['label' => 'Tanggal Cetak', 'value' => now()->format('d M Y, H:i').' WIB'],
                ['label' => 'Dicetak Oleh', 'value' => "{$user->name} ({$user->labelJabatan()})"],
                [
                    'label' => 'Total Pendaftar',
                    'value' => ['formula' => "COUNTA(B10:B{$lastDataRow})", 'value' => count($rows)],
                    'highlight' => true,
                ],
            ],
            'sectionTitle' => 'PESERTA TERDAFTAR',
            'columns' => [
                ['header' => 'No', 'width' => 6, 'align' => 'center'],
                ['header' => 'Nama Lengkap', 'width' => 30, 'align' => 'left'],
                ['header' => 'NIM', 'width' => 18, 'align' => 'center'],
                ['header' => 'Jabatan', 'width' => 22, 'align' => 'left'],
                ['header' => 'Divisi', 'width' => 20, 'align' => 'left'],
                ['header' => 'Waktu Daftar', 'width' => 20, 'align' => 'center'],
            ],
            'rows' => $rows,
            'autoNumberFirstCol' => true,
            'autoNumberCheckCol' => 'B',
            'totalRow' => [
                'label' => 'TOTAL KESELURUHAN',
                'labelMergeEndCol' => 5,
                'values' => [
                    6 => ['formula' => "COUNTA(B10:B{$lastDataRow})", 'value' => count($rows)],
                ],
            ],
        ]);
    }
}
