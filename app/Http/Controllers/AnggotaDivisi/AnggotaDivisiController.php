<?php

declare(strict_types=1);

namespace App\Http\Controllers\AnggotaDivisi;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\Persetujuan;
use App\Models\User;
use App\Services\CsvExporter;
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

        $totalSeluruhAnggota = User::query()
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

    public function ekspor(Request $request, CsvExporter $exporter): StreamedResponse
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
        $filename = "data-anggota-{$slugDivisi}-" . now()->format('Ymd-His') . '.csv';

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
        });

        return $exporter->download(
            $filename,
            [
                ['Cakupan Divisi', $labelDivisi],
                ['Filter Angkatan', $konteks['filterAngkatan'] !== '' ? $konteks['filterAngkatan'] : 'Semua'],
                ['Kata Kunci', $konteks['cari'] !== '' ? $konteks['cari'] : '-'],
                ['Total Data', (string) $daftarAnggota->count()],
                ['Diekspor Oleh', $user->name . ' (' . $user->peran->label() . ')'],
                ['Diekspor Pada', now()->format('d/m/Y H:i')],
            ],
            ['No', 'NIM', 'Nama', 'Email', 'Peran', 'Divisi', 'Angkatan', 'Status'],
            $rows,
        );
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
            if ($rawDivisi !== '' && (int) $rawDivisi !== $user->divisi_id) {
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
            'filterDivisiId' => ($rawDivisi !== '' && $rawDivisi !== 'inti') ? (int) $rawDivisi : null,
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
            $anggotaQuery->where('divisi_id', $konteks['user']->divisi_id);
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
