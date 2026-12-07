<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Peran;
use App\Models\LogAktivitas;
use App\Models\Lpj;
use App\Models\Persetujuan;
use App\Models\Proker;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mesin alur persetujuan berjenjang 4 tahap (Verifikasi BHP -> Ketua -> Pembimbing -> Kaprodi)
 * untuk Proker dan LPJ dengan riwayat multi-putaran serta snapshot nama pemegang jabatan.
 */
class PersetujuanBerjenjangService
{
    /**
     * Definisi urutan tahap persetujuan berjenjang.
     *
     * @var list<array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}>
     */
    public const TAHAP_BERJENJANG = [
        [
            'tahap' => 'verifikasi_bhp',
            'urutan' => 1,
            'label' => 'Verifikasi BHP',
            'status_menunggu' => 'diajukan',
            'status_lolos' => 'diverifikasi_bhp',
        ],
        [
            'tahap' => 'ketua',
            'urutan' => 2,
            'label' => 'Persetujuan Ketua',
            'status_menunggu' => 'diverifikasi_bhp',
            'status_lolos' => 'disetujui_ketua',
        ],
        [
            'tahap' => 'pembimbing',
            'urutan' => 3,
            'label' => 'Persetujuan Pembimbing Biro',
            'status_menunggu' => 'disetujui_ketua',
            'status_lolos' => 'disetujui_pembimbing',
        ],
        [
            'tahap' => 'kaprodi',
            'urutan' => 4,
            'label' => 'Persetujuan Kaprodi (Final)',
            'status_menunggu' => 'disetujui_pembimbing',
            'status_lolos' => 'disetujui_kaprodi',
        ],
    ];

    /**
     * Menentukan status dokumen yang sedang menunggu giliran keputusan dari peran pengguna.
     */
    public function statusGiliranUntuk(User $user): ?string
    {
        // Lapisan pertahanan kedua: akun nonaktif tidak pernah mendapat giliran keputusan.
        if (! $user->aktif) {
            return null;
        }

        return match ($user->peran) {
            Peran::BhpSekretaris, Peran::BhpBendahara => 'diajukan',
            Peran::Ketua => 'diverifikasi_bhp',
            Peran::SuperadminPembimbing => 'disetujui_ketua',
            Peran::SuperadminKaprodi => 'disetujui_pembimbing',
            default => null,
        };
    }

    /**
     * Menentukan apakah pengguna saat ini berwenang memproses keputusan pada status entitas.
     */
    public function bisaDiputuskanOleh(Proker|Lpj $entitas, User $user): bool
    {
        $statusGiliran = $this->statusGiliranUntuk($user);

        return $statusGiliran !== null && $entitas->status === $statusGiliran;
    }

    /**
     * Mengembalikan konfigurasi tahap aktif berdasarkan status dokumen saat ini.
     *
     * @return array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}|null
     */
    public function tahapAktifUntukStatus(string $status): ?array
    {
        foreach (self::TAHAP_BERJENJANG as $tahap) {
            if ($tahap['status_menunggu'] === $status) {
                return $tahap;
            }
        }

        return null;
    }

    /**
     * Mengajukan (atau mengajukan ulang pasca revisi) Proker/LPJ ke tahap Verifikasi BHP.
     */
    public function ajukan(Proker|Lpj $entitas, User $pelaku, Request $request, string $labelEntitas): void
    {
        DB::transaction(function () use ($entitas, $pelaku, $request, $labelEntitas): void {
            // Kunci baris dokumen agar pengajuan ganda (klik dua kali / tab paralel) tidak membuat putaran ganda.
            $this->kunciDanSegarkan($entitas);

            if (! in_array($entitas->status, ['draf', 'perlu_revisi'], true)) {
                throw ValidationException::withMessages([
                    'status' => "{$labelEntitas} hanya dapat diajukan saat berstatus Draf atau Perlu Revisi. Muat ulang halaman untuk melihat status terbaru.",
                ]);
            }

            $putaranBaru = ((int) $entitas->persetujuan()->reorder()->max('putaran')) + 1;

            $entitas->update([
                'status' => 'diajukan',
                'catatan_revisi' => null,
            ]);

            foreach (self::TAHAP_BERJENJANG as $tahap) {
                $entitas->persetujuan()->create([
                    'putaran' => $putaranBaru,
                    'tahap' => $tahap['tahap'],
                    'urutan' => $tahap['urutan'],
                    'keputusan' => 'menunggu',
                ]);
            }

            $judulLog = $entitas instanceof Proker
                ? $entitas->judul
                : ('LPJ: '.($entitas->proker?->judul ?? '#'.$entitas->proker_id));

            LogAktivitas::catat(
                pelaku: $pelaku,
                aksi: $entitas instanceof Proker ? 'proker_submitted' : 'lpj_submitted',
                modul: 'proker_lpj',
                ringkasan: "Mengajukan {$labelEntitas} \"{$judulLog}\" (Putaran {$putaranBaru}) ke tahap Verifikasi BHP.",
                entitas: $entitas,
                dataBaru: ['status' => 'diajukan', 'putaran' => $putaranBaru],
                request: $request,
            );
        });
    }

    /**
     * Memproses keputusan (disetujui / revisi / ditolak) pada tahap giliran aktif.
     */
    public function prosesKeputusan(
        Proker|Lpj $entitas,
        User $aktor,
        string $keputusan,
        ?string $catatan,
        Request $request,
        string $labelEntitas,
    ): void {
        if (! in_array($keputusan, ['disetujui', 'revisi', 'ditolak'], true)) {
            throw ValidationException::withMessages([
                'keputusan' => 'Keputusan persetujuan tidak valid.',
            ]);
        }

        if ($this->tahapAktifUntukStatus($entitas->status) === null || ! $this->bisaDiputuskanOleh($entitas, $aktor)) {
            abort(Response::HTTP_FORBIDDEN, 'Dokumen ini tidak sedang berada pada tahap giliran persetujuan Anda.');
        }

        $catatanBersih = trim((string) $catatan);
        if (in_array($keputusan, ['revisi', 'ditolak'], true) && mb_strlen($catatanBersih) < 10) {
            throw ValidationException::withMessages([
                'catatan' => 'Catatan alasan wajib diisi minimal 10 karakter saat meminta revisi atau menolak.',
            ]);
        }

        $statusSaatDibuka = $entitas->status;

        DB::transaction(function () use ($entitas, $aktor, $keputusan, $catatanBersih, $statusSaatDibuka, $request, $labelEntitas): void {
            // Kunci baris dokumen lalu periksa ulang: mencegah dua penyetuju memutus tahap yang sama bersamaan.
            $this->kunciDanSegarkan($entitas);

            $tahapAktif = $this->tahapAktifUntukStatus($entitas->status);

            if ($entitas->status !== $statusSaatDibuka || $tahapAktif === null || ! $this->bisaDiputuskanOleh($entitas, $aktor)) {
                throw ValidationException::withMessages([
                    'keputusan' => 'Dokumen ini baru saja diproses oleh penyetuju lain. Muat ulang halaman untuk melihat status terbaru.',
                ]);
            }

            $putaranAktif = (int) $entitas->persetujuan()->reorder()->max('putaran');
            if ($putaranAktif < 1) {
                $putaranAktif = 1;
            }

            /** @var Persetujuan|null $barisTahap */
            $barisTahap = $entitas->persetujuan()
                ->where('putaran', $putaranAktif)
                ->where('tahap', $tahapAktif['tahap'])
                ->lockForUpdate()
                ->first();

            if ($barisTahap !== null && $barisTahap->keputusan !== 'menunggu') {
                throw ValidationException::withMessages([
                    'keputusan' => 'Tahap ini sudah diputuskan sebelumnya dan tidak dapat diubah.',
                ]);
            }

            $atributKeputusan = [
                'penyetuju_id' => $aktor->id,
                'nama_penyetuju_snapshot' => $aktor->name,
                'jabatan_penyetuju_snapshot' => $aktor->labelJabatan(),
                'keputusan' => $keputusan,
                'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
                'diputuskan_pada' => now(),
            ];

            if ($barisTahap !== null) {
                $barisTahap->update($atributKeputusan);
            } else {
                $entitas->persetujuan()->create(array_merge($atributKeputusan, [
                    'putaran' => $putaranAktif,
                    'tahap' => $tahapAktif['tahap'],
                    'urutan' => $tahapAktif['urutan'],
                ]));
            }

            $statusBaru = match ($keputusan) {
                'disetujui' => $tahapAktif['status_lolos'],
                'revisi' => 'perlu_revisi',
                default => 'ditolak',
            };

            $entitas->update([
                'status' => $statusBaru,
                'catatan_revisi' => in_array($keputusan, ['revisi', 'ditolak'], true) ? $catatanBersih : null,
            ]);

            $judulLog = $entitas instanceof Proker
                ? $entitas->judul
                : ('LPJ: '.($entitas->proker?->judul ?? '#'.$entitas->proker_id));

            $labelKeputusan = match ($keputusan) {
                'disetujui' => 'menyetujui',
                'revisi' => 'mengembalikan untuk revisi',
                default => 'menolak',
            };

            LogAktivitas::catat(
                pelaku: $aktor,
                aksi: ($entitas instanceof Proker ? 'proker_' : 'lpj_').$keputusan.'_'.$tahapAktif['tahap'],
                modul: 'proker_lpj',
                ringkasan: "{$aktor->labelJabatan()} ({$aktor->name}) {$labelKeputusan} {$labelEntitas} \"{$judulLog}\" pada tahap {$tahapAktif['label']}.",
                entitas: $entitas,
                dataBaru: [
                    'tahap' => $tahapAktif['tahap'],
                    'keputusan' => $keputusan,
                    'status_baru' => $statusBaru,
                    'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
                ],
                request: $request,
            );
        });
    }

    /**
     * Mengunci baris dokumen (SELECT ... FOR UPDATE) dan menyegarkan atribut model
     * dengan nilai terbaru dari database. Wajib dipanggil di dalam transaksi.
     */
    private function kunciDanSegarkan(Proker|Lpj $entitas): void
    {
        $terkunci = $entitas->newQuery()
            ->whereKey($entitas->getKey())
            ->lockForUpdate()
            ->first();

        if ($terkunci === null) {
            abort(Response::HTTP_NOT_FOUND, 'Dokumen tidak ditemukan atau sudah dihapus.');
        }

        $entitas->setRawAttributes($terkunci->getAttributes(), true);
    }
}
