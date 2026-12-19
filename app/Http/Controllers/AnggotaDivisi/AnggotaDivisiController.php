<?php

declare(strict_types=1);

namespace App\Http\Controllers\AnggotaDivisi;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\Persetujuan;
use App\Models\User;
use App\Services\ExcelExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnggotaDivisiController extends Controller
{
    public function index(Request $request): View
    {
        $konteks = $this->siapkanFilterAnggota($request);
        $user = $konteks['user'];

        $divisiQuery = Divisi::query()
            ->withCount('users')
            ->orderBy('nama');

        if ($user->peran === Peran::KetuaDivisi) {
            $divisiQuery->where('id', $user->divisi_id);
        }

        $daftarDivisi = $divisiQuery->get();

        $totalSeluruhAnggota = ($user->peran === Peran::KetuaDivisi && $user->divisi_id === null)
            ? 0
            : User::query()
                ->when(
                    $user->peran === Peran::KetuaDivisi,
                    static fn (Builder $q): Builder => $q->where('divisi_id', $user->divisi_id)
                )
                ->count();

        $daftarAngkatan = User::query()
            ->whereNotNull('nim')
            ->get(['id', 'nim'])
            ->map(static fn (User $u): ?string => $u->tahunAngkatan())
            ->filter()
            ->merge(['2026', '2025', '2024', '2023'])
            ->unique()
            ->values()
            ->all();
        rsort($daftarAngkatan);

        if ($konteks['sudahFilterDivisi'] && ($konteks['filterInti'] || $konteks['filterDivisiId'] !== null)) {
            $daftarAnggota = $this->bangunQueryAnggota($konteks)->get();
        } else {
            $daftarAnggota = collect();
        }

        $bisaCrud = $user->peran->bisaCrudAnggotaDanDivisi();

        $permintaanHapusPending = $bisaCrud
            ? Persetujuan::query()
                ->with('persetujuanable.divisi')
                ->where('persetujuanable_type', User::class)
                ->where('tahap', 'hapus_anggota')
                ->where('keputusan', 'menunggu')
                ->latest()
                ->get()
            : collect();

        return view('anggota-divisi.index', [
            'user' => $user,
            'isSuperadmin' => $user->peran->isSuperadmin(),
            'bisaCrud' => $bisaCrud,
            'daftarDivisi' => $daftarDivisi,
            'daftarAnggota' => $daftarAnggota,
            'totalSeluruhAnggota' => $totalSeluruhAnggota,
            'sudahFilterDivisi' => $konteks['sudahFilterDivisi'],
            'rawDivisi' => $konteks['rawDivisi'],
            'permintaanHapusPending' => $permintaanHapusPending,
            'peranDikelola' => $user->peran->peranYangDapatDikelola(),
            'daftarAngkatan' => $daftarAngkatan,
            'filterDivisiId' => $konteks['filterDivisiId'],
            'filterAngkatan' => $konteks['filterAngkatan'],
            'cari' => $konteks['cari'],
        ]);
    }

    public function ekspor(Request $request, ExcelExporter $exporter): StreamedResponse
    {
        $konteks = $this->siapkanFilterAnggota($request);
        $user = $konteks['user'];

        if (! $user->peran->bisaEksporLaporan()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengekspor data anggota.');
        }

        $daftarAnggota = $this->bangunQueryAnggota($konteks)->get();

        $labelDivisi = 'Semua Divisi';
        if ($konteks['filterInti']) {
            $labelDivisi = 'Pengurus Inti & Pembimbing';
        } elseif ($konteks['filterDivisiId'] !== null) {
            $labelDivisi = Divisi::query()->whereKey($konteks['filterDivisiId'])->value('nama') ?? 'Divisi Terpilih';
        }

        $slugDivisi = Str::slug($labelDivisi);
        $filename = "data-anggota-{$slugDivisi}-".now()->format('Ymd-His').'.xlsx';

        $rows = $daftarAnggota->values()->map(static function (User $anggota, int $index): array {
            return [
                $index + 1,
                $anggota->nim ?: '-',
                $anggota->name,
                $anggota->email,
                $anggota->peran->label(),
                $anggota->divisi?->nama ?? 'Inti / Non-Divisi',
                $anggota->tahunAngkatan() ?? '-',
                $anggota->aktif ? 'Aktif' : 'Nonaktif',
            ];
        })->all();

        $renderCount = max(1, count($rows));
        $lastDataRow = 9 + $renderCount;

        return $exporter->downloadReport($filename, [
            'sheetName' => 'Data Anggota',
            'title' => 'DATA ANGGOTA & PENGURUS ORGANISASI',
            'subtitle' => "Rekap Personel — {$labelDivisi}",
            'metaLeft' => [
                ['label' => 'Cakupan Divisi', 'value' => $labelDivisi],
                ['label' => 'Kata Kunci', 'value' => $konteks['cari'] !== '' ? $konteks['cari'] : '-'],
                ['label' => 'Diekspor Oleh', 'value' => $user->name.' ('.$user->peran->label().')'],
            ],
            'metaRight' => [
                ['label' => 'Filter Angkatan', 'value' => $konteks['filterAngkatan'] !== '' ? $konteks['filterAngkatan'] : 'Semua'],
                ['label' => 'Diekspor Pada', 'value' => now()->format('d M Y, H:i').' WIB'],
                [
                    'label' => 'Total Personel',
                    'value' => ['formula' => "COUNTA(C10:C{$lastDataRow})", 'value' => $daftarAnggota->count()],
                    'highlight' => true,
                ],
            ],
            'sectionTitle' => 'DAFTAR PERSONEL TERDAFTAR',
            'columns' => [
                ['header' => 'No', 'width' => 6, 'align' => 'center'],
                ['header' => 'NIM', 'width' => 16, 'align' => 'center'],
                ['header' => 'Nama Lengkap', 'width' => 26, 'align' => 'left'],
                ['header' => 'Email', 'width' => 28, 'align' => 'left'],
                ['header' => 'Peran', 'width' => 18, 'align' => 'left'],
                ['header' => 'Divisi', 'width' => 22, 'align' => 'left'],
                ['header' => 'Angkatan', 'width' => 12, 'align' => 'center'],
                ['header' => 'Status', 'width' => 12, 'align' => 'center'],
            ],
            'rows' => $rows,
            'autoNumberFirstCol' => true,
            'autoNumberCheckCol' => 'C',
            'totalRow' => [
                'label' => 'TOTAL KESELURUHAN',
                'labelMergeEndCol' => 7,
                'values' => [
                    8 => [
                        'formula' => '"Aktif: "&COUNTIF(H10:H'.$lastDataRow.',"Aktif")',
                        'value' => 'Aktif: '.$daftarAnggota->where('aktif', true)->count(),
                    ],
                ],
            ],
        ]);
    }

    /**
     * @return array{
     *     user: User,
     *     rawDivisi: string,
     *     sudahFilterDivisi: bool,
     *     filterDivisiId: int|null,
     *     filterInti: bool,
     *     filterAngkatan: string,
     *     cari: string
     * }
     */
    private function siapkanFilterAnggota(Request $request): array
    {
        $user = $request->user()->load('divisi');

        if (! $user->peran->bisaPantauAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anggota tidak dapat mengakses halaman manajemen anggota dan divisi.');
        }

        $rawDivisi = trim((string) $request->query('divisi_id', ''));
        $filterAngkatan = trim((string) $request->query('angkatan', ''));
        $cari = trim((string) $request->query('cari', ''));

        if ($user->peran === Peran::KetuaDivisi) {
            if ($user->divisi_id === null && $rawDivisi !== '') {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi harus terdaftar pada divisi terlebih dahulu.');
            }

            if ($rawDivisi !== '' && (! ctype_digit($rawDivisi) || (int) $rawDivisi !== $user->divisi_id)) {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi hanya dapat memantau divisinya sendiri.');
            }

            if ($rawDivisi === '' && $user->divisi_id !== null) {
                $rawDivisi = (string) $user->divisi_id;
            }
        }

        return [
            'user' => $user,
            'rawDivisi' => $rawDivisi,
            'sudahFilterDivisi' => $rawDivisi !== '',
            'filterDivisiId' => ($rawDivisi !== '' && $rawDivisi !== 'inti' && ctype_digit($rawDivisi)) ? (int) $rawDivisi : null,
            'filterInti' => ($rawDivisi === 'inti' && $user->peran !== Peran::KetuaDivisi),
            'filterAngkatan' => $filterAngkatan,
            'cari' => $cari,
        ];
    }

    private function bangunQueryAnggota(array $konteks): Builder
    {
        $anggotaQuery = User::query()
            ->with(['divisi', 'permintaanHapusMenunggu'])
            ->orderBy('name');

        if ($konteks['filterInti']) {
            $anggotaQuery->whereNull('divisi_id');
        } elseif ($konteks['filterDivisiId'] !== null) {
            $anggotaQuery->where('divisi_id', $konteks['filterDivisiId']);
        } elseif ($konteks['user']->peran === Peran::KetuaDivisi) {
            if ($konteks['user']->divisi_id === null) {
                $anggotaQuery->whereRaw('1 = 0');
            } else {
                $anggotaQuery->where('divisi_id', $konteks['user']->divisi_id);
            }
        }

        if ($konteks['filterAngkatan'] !== '' && preg_match('/^\d{4}$/', $konteks['filterAngkatan']) === 1) {
            $angkatan = $konteks['filterAngkatan'];
            $anggotaQuery->where(static function (Builder $q) use ($angkatan): void {
                $q->where('nim', 'like', "%.{$angkatan}.%")
                    ->orWhere('nim', 'like', "{$angkatan}%");
            });
        }

        if ($konteks['cari'] !== '') {
            $cari = $konteks['cari'];
            $anggotaQuery->where(static function (Builder $q) use ($cari): void {
                $q->where('name', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
                    ->orWhere('nim', 'like', "%{$cari}%");
            });
        }

        return $anggotaQuery;
    }
}
