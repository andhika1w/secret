<?php

declare(strict_types=1);

namespace App\Http\Controllers\Absensi;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\SesiAbsensi;
use App\Models\User;
use App\Services\ExcelExporter;
use App\Services\WifiKampusValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapAbsensiController extends Controller
{
    public function __construct(public WifiKampusValidator $wifiValidator) {}

    public function show(Request $request, SesiAbsensi $sesi): View
    {
        $data = $this->siapkanDataRekap($request, $sesi);
        $user = $data['user'];

        $absensiSaya = $user->peran->wajibAbsen() ? $data['absensiByUser']->get($user->id) : null;

        return view('absensi.show', [
            'user' => $user,
            'sesi' => $data['sesi'],
            'daftarPesertaWajib' => $data['daftarPesertaWajib'],
            'absensiByUser' => $data['absensiByUser'],
            'ringkasan' => $data['ringkasan'],
            'absensiSaya' => $absensiSaya,
            'wajibAbsen' => $user->peran->wajibAbsen(),
            'bisaKelola' => $user->peran->bisaKelolaAbsensi(),
            'bisaFilterDivisi' => $data['bisaFilterDivisi'],
            'filterDivisiId' => $data['filterDivisiId'],
            'daftarDivisi' => $data['bisaFilterDivisi'] ? Divisi::query()->where('aktif', true)->orderBy('nama')->get() : collect(),
            'wifiWajibAktif' => $this->wifiValidator->wajibWifiAktif($data['sesi']),
        ]);
    }

    public function ekspor(Request $request, SesiAbsensi $sesi, ExcelExporter $exporter): StreamedResponse
    {
        $data = $this->siapkanDataRekap($request, $sesi);
        $user = $data['user'];

        if (! $user->peran->bisaEksporLaporan()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengekspor rekap presensi.');
        }

        $labelFilterDivisi = $this->labelCakupanDivisiRekap($data);
        $slugJudul = Str::slug($data['sesi']->judulTampil() ?: 'sesi-'.$data['sesi']->id);
        $filename = "rekap-presensi-{$slugJudul}-".now()->format('Ymd-His').'.xlsx';

        $rows = $data['daftarPesertaWajib']->values()->map(function (User $peserta, int $index) use ($data): array {
            $catatan = $data['absensiByUser']->get($peserta->id);
            $status = $catatan !== null ? ucfirst($catatan->status) : 'Belum Absen';
            $divisiNama = $catatan?->divisiSnapshot?->nama ?? $peserta->divisi?->nama ?? '-';

            return [
                $index + 1,
                $peserta->nim ?: '-',
                $peserta->name,
                $peserta->peran->label(),
                $divisiNama,
                $status,
                $catatan?->metode ?: '-',
                $catatan?->waktu_absen?->format('d M Y, H:i') ?? '-',
                $catatan?->keterangan ?: '-',
            ];
        })->all();

        $renderCount = max(1, count($rows));
        $lastDataRow = 9 + $renderCount;

        return $exporter->downloadReport($filename, [
            'sheetName' => 'Rekap Presensi',
            'title' => 'LAPORAN REKAPITULASI PRESENSI',
            'subtitle' => $data['sesi']->judulTampil(),
            'metaLeft' => [
                ['label' => 'Sesi Presensi', 'value' => $data['sesi']->judulTampil()],
                ['label' => 'Waktu Buka', 'value' => $data['sesi']->waktu_buka?->format('d M Y, H:i').' WIB'],
                ['label' => 'Diekspor Oleh', 'value' => $user->name.' ('.$user->peran->label().')'],
            ],
            'metaRight' => [
                ['label' => 'Cakupan Divisi', 'value' => $labelFilterDivisi],
                ['label' => 'Diekspor Pada', 'value' => now()->format('d M Y, H:i').' WIB'],
                [
                    'label' => 'Total Wajib',
                    'value' => ['formula' => "COUNTA(C10:C{$lastDataRow})", 'value' => $data['ringkasan']['wajib']],
                    'highlight' => true,
                ],
            ],
            'sectionTitle' => 'DAFTAR KEHADIRAN PESERTA',
            'columns' => [
                ['header' => 'No', 'width' => 6, 'align' => 'center'],
                ['header' => 'NIM', 'width' => 16, 'align' => 'center'],
                ['header' => 'Nama', 'width' => 28, 'align' => 'left'],
                ['header' => 'Peran', 'width' => 18, 'align' => 'left'],
                ['header' => 'Divisi', 'width' => 18, 'align' => 'left'],
                ['header' => 'Status', 'width' => 14, 'align' => 'center'],
                ['header' => 'Metode', 'width' => 14, 'align' => 'center'],
                ['header' => 'Waktu Absen', 'width' => 19, 'align' => 'center'],
                ['header' => 'Keterangan', 'width' => 24, 'align' => 'left'],
            ],
            'rows' => $rows,
            'autoNumberFirstCol' => true,
            'autoNumberCheckCol' => 'C',
            'totalRow' => [
                'label' => 'TOTAL KESELURUHAN',
                'labelMergeEndCol' => 5,
                'values' => [
                    6 => ['formula' => '"Hadir: "&COUNTIF(F10:F'.$lastDataRow.',"Hadir")', 'value' => 'Hadir: '.$data['ringkasan']['hadir']],
                    7 => ['formula' => '"Belum: "&COUNTIF(F10:F'.$lastDataRow.',"Belum Absen")', 'value' => 'Belum: '.$data['ringkasan']['belum']],
                    8 => 'Izin/Sakit: '.$data['ringkasan']['izin_sakit'],
                    9 => 'Alfa: '.$data['ringkasan']['alfa'],
                ],
            ],
        ]);
    }

    public function cetak(Request $request, SesiAbsensi $sesi): View
    {
        $data = $this->siapkanDataRekap($request, $sesi);

        if (! $data['user']->peran->bisaEksporLaporan()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mencetak rekap presensi.');
        }

        return view('absensi.cetak', [
            'user' => $data['user'],
            'sesi' => $data['sesi'],
            'daftarPesertaWajib' => $data['daftarPesertaWajib'],
            'absensiByUser' => $data['absensiByUser'],
            'ringkasan' => $data['ringkasan'],
            'filterDivisiId' => $data['filterDivisiId'],
            'labelFilterDivisi' => $this->labelCakupanDivisiRekap($data),
            'dicetakPada' => now(),
        ]);
    }

    /**
     * @return array{
     *     user: User,
     *     sesi: SesiAbsensi,
     *     daftarPesertaWajib: \Illuminate\Database\Eloquent\Collection<int, User>,
     *     absensiByUser: \Illuminate\Database\Eloquent\Collection<int, Absensi>,
     *     ringkasan: array{wajib: int, hadir: int, izin_sakit: int, alfa: int, belum: int},
     *     filterDivisiId: int|null,
     *     bisaFilterDivisi: bool,
     *     divisiIdSesi: int|null
     * }
     */
    private function siapkanDataRekap(Request $request, SesiAbsensi $sesi): array
    {
        $user = $request->user()->load('divisi');

        if (! $user->peran->bisaLihatRekapAbsensi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anggota tidak dapat mengakses rekap kehadiran peserta lain.');
        }

        $sesi->load(['divisi', 'agenda.divisi']);
        $divisiIdSesi = $sesi->divisiIdEfektif();

        if ($user->peran === Peran::KetuaDivisi) {
            if ($user->divisi_id === null) {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi harus terdaftar pada divisi terlebih dahulu untuk mengakses rekap presensi.');
            }

            if ($divisiIdSesi !== null && $divisiIdSesi !== $user->divisi_id) {
                abort(Response::HTTP_FORBIDDEN, 'Anda hanya dapat melihat rekap sesi divisi Anda sendiri.');
            }
        }

        $filterDivisiId = $request->integer('divisi_id') ?: null;

        $pesertaQuery = User::query()
            ->with('divisi')
            ->where('aktif', true)
            ->whereIn('peran', Peran::nilaiWajibAbsen())
            ->orderBy('name');

        if ($divisiIdSesi !== null) {
            $pesertaQuery->where('divisi_id', $divisiIdSesi);
        } elseif ($user->peran === Peran::KetuaDivisi) {
            $pesertaQuery->where('divisi_id', $user->divisi_id);
        } elseif ($filterDivisiId !== null) {
            $pesertaQuery->where('divisi_id', $filterDivisiId);
        }

        $daftarPesertaWajib = $pesertaQuery->get();

        $absensiByUser = $sesi->absensi()
            ->with('divisiSnapshot')
            ->get()
            ->keyBy('user_id');

        $ringkasan = [
            'wajib' => $daftarPesertaWajib->count(),
            'hadir' => 0,
            'izin_sakit' => 0,
            'alfa' => 0,
            'belum' => 0,
        ];

        foreach ($daftarPesertaWajib as $peserta) {
            $catatan = $absensiByUser->get($peserta->id);

            if ($catatan === null) {
                $ringkasan['belum']++;
            } elseif ($catatan->status === 'hadir') {
                $ringkasan['hadir']++;
            } elseif (in_array($catatan->status, ['izin', 'sakit'], true)) {
                $ringkasan['izin_sakit']++;
            } else {
                $ringkasan['alfa']++;
            }
        }

        return [
            'user' => $user,
            'sesi' => $sesi,
            'daftarPesertaWajib' => $daftarPesertaWajib,
            'absensiByUser' => $absensiByUser,
            'ringkasan' => $ringkasan,
            'filterDivisiId' => $filterDivisiId,
            'bisaFilterDivisi' => $divisiIdSesi === null && $user->peran !== Peran::KetuaDivisi,
            'divisiIdSesi' => $divisiIdSesi,
        ];
    }

    private function labelCakupanDivisiRekap(array $data): string
    {
        if ($data['divisiIdSesi'] !== null) {
            return $data['sesi']->divisi?->nama ?? $data['sesi']->agenda?->divisi?->nama ?? 'Divisi Terkait';
        }

        if ($data['user']->peran === Peran::KetuaDivisi) {
            return $data['user']->divisi?->nama ?? 'Divisi Anda';
        }

        if ($data['filterDivisiId'] !== null) {
            return Divisi::query()->whereKey($data['filterDivisiId'])->value('nama') ?? 'Divisi Terfilter';
        }

        return 'Semua Divisi Wajib Absen';
    }
}
