<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Peran;
use App\Models\LogAktivitas;
use App\Models\Lpj;
use App\Models\Persetujuan;
use App\Models\Proker;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mesin alur persetujuan berjenjang:
 * - Proker: 4 tahap (Verifikasi BHP -> Ketua -> Pembimbing Biro -> Kaprodi Final)
 * - LPJ   : 2 tahap (Verifikasi BHP -> Ketua Final)
 * - Pengajuan ulang pasca revisi langsung kembali ke tahap peninjau yang meminta revisi
 *   tanpa mengulang tahap sebelumnya yang sudah menyetujui.
 */
class PersetujuanBerjenjangService
{
    /**
     * Definisi 4 tahap persetujuan untuk Program Kerja (Proker).
     *
     * @var list<array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}>
     */
    public const TAHAP_PROKER = [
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
     * Definisi 2 tahap persetujuan ringkas untuk LPJ.
     *
     * @var list<array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}>
     */
    public const TAHAP_LPJ = [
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
            'label' => 'Persetujuan Ketua (Final)',
            'status_menunggu' => 'diverifikasi_bhp',
            'status_lolos' => 'disetujui_ketua',
        ],
    ];

    /**
     * Alias kompatibilitas untuk konstanta tahap Proker.
     *
     * @var list<array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}>
     */
    public const TAHAP_BERJENJANG = self::TAHAP_PROKER;

    /**
     * @return list<array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}>
     */
    public function daftarTahapUntuk(Proker|Lpj $entitas): array
    {
        return $entitas instanceof Lpj ? self::TAHAP_LPJ : self::TAHAP_PROKER;
    }

    /**
     * Status Proker yang sedang menunggu giliran keputusan dari peran pengguna.
     */
    public function statusGiliranProkerUntuk(User $user): ?string
    {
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
     * Status LPJ yang sedang menunggu giliran keputusan dari peran pengguna (2 tahap: BHP -> Ketua).
     */
    public function statusGiliranLpjUntuk(User $user): ?string
    {
        if (! $user->aktif) {
            return null;
        }

        return match ($user->peran) {
            Peran::BhpSekretaris, Peran::BhpBendahara => 'diajukan',
            Peran::Ketua => 'diverifikasi_bhp',
            default => null,
        };
    }

    /**
     * Alias kompatibilitas: status giliran Proker.
     */
    public function statusGiliranUntuk(User $user): ?string
    {
        return $this->statusGiliranProkerUntuk($user);
    }

    /**
     * Menentukan apakah pengguna saat ini berwenang memproses keputusan pada status entitas.
     */
    public function bisaDiputuskanOleh(Proker|Lpj $entitas, User $user): bool
    {
        $statusGiliran = $entitas instanceof Lpj
            ? $this->statusGiliranLpjUntuk($user)
            : $this->statusGiliranProkerUntuk($user);

        return $statusGiliran !== null && $entitas->status === $statusGiliran;
    }

    /**
     * Mengembalikan konfigurasi tahap aktif sesuai jenis dokumen (Proker 4 tahap / LPJ 2 tahap).
     *
     * @return array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}|null
     */
    public function tahapAktifUntuk(Proker|Lpj $entitas): ?array
    {
        foreach ($this->daftarTahapUntuk($entitas) as $tahap) {
            if ($tahap['status_menunggu'] === $entitas->status) {
                return $tahap;
            }
        }

        return null;
    }

    /**
     * Menentukan tahap tujuan saat dokumen diajukan atau diajukan ulang pasca revisi.
     * Bila berstatus `perlu_revisi`, langsung kembali ke tahap peninjau yang meminta revisi.
     *
     * @return array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}
     */
    public function tahapTujuanSaatAjukan(Proker|Lpj $entitas): array
    {
        $daftarTahap = $this->daftarTahapUntuk($entitas);

        if ($entitas->status === 'perlu_revisi') {
            $putaranTerakhir = (int) $entitas->persetujuan()->reorder()->max('putaran');
            if ($putaranTerakhir > 0) {
                /** @var Persetujuan|null $barisRevisi */
                $barisRevisi = $entitas->persetujuan()
                    ->reorder()
                    ->where('putaran', $putaranTerakhir)
                    ->where('keputusan', 'revisi')
                    ->orderBy('urutan')
                    ->first();

                if ($barisRevisi !== null) {
                    foreach ($daftarTahap as $tahap) {
                        if ($tahap['tahap'] === $barisRevisi->tahap) {
                            return $tahap;
                        }
                    }
                }
            }
        }

        return $daftarTahap[0];
    }

    /**
     * Mengajukan Proker/LPJ (atau mengajukan ulang pasca revisi langsung ke tahap peminta revisi).
     *
     * @return array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string}
     */
    public function ajukan(Proker|Lpj $entitas, User $pelaku, Request $request, string $labelEntitas): array
    {
        /** @var array{tahap: string, urutan: int, label: string, status_menunggu: string, status_lolos: string} $tahapTujuan */
        $tahapTujuan = DB::transaction(function () use ($entitas, $pelaku, $request, $labelEntitas): array {
            // Kunci baris dokumen agar pengajuan ganda tidak membuat putaran ganda.
            $this->kunciDanSegarkan($entitas);

            if (! in_array($entitas->status, ['draf', 'perlu_revisi'], true)) {
                throw ValidationException::withMessages([
                    'status' => "{$labelEntitas} hanya dapat diajukan saat berstatus Draf atau Perlu Revisi. Muat ulang halaman untuk melihat status terbaru.",
                ]);
            }

            $daftarTahap = $this->daftarTahapUntuk($entitas);
            $putaranSebelumnya = (int) $entitas->persetujuan()->reorder()->max('putaran');
            $putaranBaru = $putaranSebelumnya + 1;

            $barisPutaranLalu = $putaranSebelumnya > 0
                ? $entitas->persetujuan()
                    ->reorder()
                    ->where('putaran', $putaranSebelumnya)
                    ->orderBy('urutan')
                    ->get()
                    ->keyBy('tahap')
                : collect();

            $tahapTujuan = $daftarTahap[0];

            if ($entitas->status === 'perlu_revisi' && $barisPutaranLalu->isNotEmpty()) {
                /** @var Persetujuan|null $barisRevisi */
                $barisRevisi = $barisPutaranLalu->first(
                    static fn (Persetujuan $p): bool => $p->keputusan === 'revisi'
                );

                if ($barisRevisi !== null) {
                    foreach ($daftarTahap as $tahap) {
                        if ($tahap['tahap'] === $barisRevisi->tahap) {
                            $tahapTujuan = $tahap;
                            break;
                        }
                    }
                }
            }

            $entitas->update([
                'status' => $tahapTujuan['status_menunggu'],
                'catatan_revisi' => null,
            ]);

            foreach ($daftarTahap as $tahap) {
                /** @var Persetujuan|null $sebelumnya */
                $sebelumnya = $barisPutaranLalu->get($tahap['tahap']);

                // Tahap sebelum peminta revisi yang sudah menyetujui tetap berlaku tanpa harus menyetujui ulang.
                if ($tahap['urutan'] < $tahapTujuan['urutan'] && $sebelumnya !== null && $sebelumnya->keputusan === 'disetujui') {
                    $entitas->persetujuan()->create([
                        'putaran' => $putaranBaru,
                        'tahap' => $tahap['tahap'],
                        'urutan' => $tahap['urutan'],
                        'penyetuju_id' => $sebelumnya->penyetuju_id,
                        'nama_penyetuju_snapshot' => $sebelumnya->nama_penyetuju_snapshot,
                        'jabatan_penyetuju_snapshot' => $sebelumnya->jabatan_penyetuju_snapshot,
                        'keputusan' => 'disetujui',
                        'catatan' => "Tetap berlaku dari Putaran #{$putaranSebelumnya}.",
                        'diputuskan_pada' => $sebelumnya->diputuskan_pada,
                    ]);
                } else {
                    $entitas->persetujuan()->create([
                        'putaran' => $putaranBaru,
                        'tahap' => $tahap['tahap'],
                        'urutan' => $tahap['urutan'],
                        'keputusan' => 'menunggu',
                    ]);
                }
            }

            $judulLog = $entitas instanceof Proker
                ? $entitas->judul
                : ('LPJ: '.($entitas->proker?->judul ?? '#'.$entitas->proker_id));

            LogAktivitas::catat(
                pelaku: $pelaku,
                aksi: $entitas instanceof Proker ? 'proker_submitted' : 'lpj_submitted',
                modul: 'proker_lpj',
                ringkasan: "Mengajukan {$labelEntitas} \"{$judulLog}\" (Putaran {$putaranBaru}) ke tahap {$tahapTujuan['label']}.",
                entitas: $entitas,
                dataBaru: [
                    'status' => $tahapTujuan['status_menunggu'],
                    'putaran' => $putaranBaru,
                    'tahap_tujuan' => $tahapTujuan['tahap'],
                ],
                request: $request,
            );

            return $tahapTujuan;
        });

        return $tahapTujuan;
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

        if ($this->tahapAktifUntuk($entitas) === null || ! $this->bisaDiputuskanOleh($entitas, $aktor)) {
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

            $tahapAktif = $this->tahapAktifUntuk($entitas);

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
     * Menghitung jumlah dokumen Proker/LPJ yang memerlukan tindakan langsung dari pengguna:
     * - Penyetuju (BHP/Ketua/Pembimbing/Kaprodi): menunggu giliran keputusan
     * - Ketua Divisi: perlu revisi pada divisinya
     */
    public function jumlahAntreanUntuk(User $user): int
    {
        if (! $user->aktif) {
            return 0;
        }

        if ($user->peran === Peran::KetuaDivisi && $user->divisi_id !== null) {
            $prokerRevisi = Proker::query()
                ->where('divisi_id', $user->divisi_id)
                ->where('status', Proker::STATUS_PERLU_REVISI)
                ->count();

            $lpjRevisi = Lpj::query()
                ->where('status', Lpj::STATUS_PERLU_REVISI)
                ->whereHas('proker', static fn (Builder $q) => $q->where('divisi_id', $user->divisi_id))
                ->count();

            return $prokerRevisi + $lpjRevisi;
        }

        $statusProker = $this->statusGiliranProkerUntuk($user);
        $statusLpj = $this->statusGiliranLpjUntuk($user);

        $jumlah = 0;

        if ($statusProker !== null) {
            $jumlah += Proker::query()->where('status', $statusProker)->count();
        }

        if ($statusLpj !== null) {
            $jumlah += Lpj::query()->where('status', $statusLpj)->count();
        }

        return $jumlah;
    }

    /**
     * Mengambil ringkasan & daftar antrean Proker/LPJ untuk banner tindakan cepat di Dashboard.
     *
     * @return array{
     *     jumlah: int,
     *     mode: 'keputusan'|'revisi'|null,
     *     daftar: list<array{proker: Proker, jenis: 'Proker'|'LPJ', keterangan: string}>
     * }
     */
    public function dataBannerAntreanUntuk(User $user, int $limit = 4): array
    {
        if (! $user->aktif) {
            return ['jumlah' => 0, 'mode' => null, 'daftar' => []];
        }

        if ($user->peran === Peran::KetuaDivisi && $user->divisi_id !== null) {
            $jumlah = $this->jumlahAntreanUntuk($user);
            if ($jumlah === 0) {
                return ['jumlah' => 0, 'mode' => 'revisi', 'daftar' => []];
            }

            $kandidat = Proker::query()
                ->with(['divisi:id,nama', 'lpj:id,proker_id,status,catatan_revisi'])
                ->where('divisi_id', $user->divisi_id)
                ->where(static function (Builder $q): void {
                    $q->where('status', Proker::STATUS_PERLU_REVISI)
                        ->orWhereHas('lpj', static fn (Builder $lq) => $lq->where('status', Lpj::STATUS_PERLU_REVISI));
                })
                ->orderByDesc('updated_at')
                ->limit($limit)
                ->get();

            $daftar = [];
            foreach ($kandidat as $proker) {
                if ($proker->status === Proker::STATUS_PERLU_REVISI) {
                    $daftar[] = [
                        'proker' => $proker,
                        'jenis' => 'Proker',
                        'keterangan' => $proker->catatan_revisi ?: 'Perlu perbaikan sesuai catatan peninjau.',
                    ];
                }
                if ($proker->lpj !== null && $proker->lpj->status === Lpj::STATUS_PERLU_REVISI && count($daftar) < $limit) {
                    $daftar[] = [
                        'proker' => $proker,
                        'jenis' => 'LPJ',
                        'keterangan' => $proker->lpj->catatan_revisi ?: 'LPJ perlu perbaikan sesuai catatan peninjau.',
                    ];
                }
            }

            return [
                'jumlah' => $jumlah,
                'mode' => 'revisi',
                'daftar' => array_slice($daftar, 0, $limit),
            ];
        }

        $statusProker = $this->statusGiliranProkerUntuk($user);
        $statusLpj = $this->statusGiliranLpjUntuk($user);

        if ($statusProker === null && $statusLpj === null) {
            return ['jumlah' => 0, 'mode' => null, 'daftar' => []];
        }

        $jumlah = $this->jumlahAntreanUntuk($user);
        if ($jumlah === 0) {
            return ['jumlah' => 0, 'mode' => 'keputusan', 'daftar' => []];
        }

        $kandidat = Proker::query()
            ->with(['divisi:id,nama', 'lpj:id,proker_id,status'])
            ->where(static function (Builder $q) use ($statusProker, $statusLpj): void {
                if ($statusProker !== null) {
                    $q->where('status', $statusProker);
                }
                if ($statusLpj !== null) {
                    $q->orWhereHas('lpj', static fn (Builder $lq) => $lq->where('status', $statusLpj));
                }
            })
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get();

        $daftar = [];
        foreach ($kandidat as $proker) {
            if ($statusProker !== null && $proker->status === $statusProker) {
                $tahap = $this->tahapAktifUntuk($proker);
                $daftar[] = [
                    'proker' => $proker,
                    'jenis' => 'Proker',
                    'keterangan' => ($proker->divisi?->nama ?? 'Divisi').' • '.($tahap['label'] ?? 'Menunggu Keputusan'),
                ];
            }
            if ($statusLpj !== null && $proker->lpj !== null && $proker->lpj->status === $statusLpj && count($daftar) < $limit) {
                $tahapLpj = $this->tahapAktifUntuk($proker->lpj);
                $daftar[] = [
                    'proker' => $proker,
                    'jenis' => 'LPJ',
                    'keterangan' => ($proker->divisi?->nama ?? 'Divisi').' • '.($tahapLpj['label'] ?? 'Menunggu Keputusan'),
                ];
            }
        }

        return [
            'jumlah' => $jumlah,
            'mode' => 'keputusan',
            'daftar' => array_slice($daftar, 0, $limit),
        ];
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
