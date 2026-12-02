<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'divisi_id',
    'diunggah_oleh',
    'nama_pengunggah_snapshot',
    'periode',
    'judul',
    'kategori',
    'visibilitas',
    'path_berkas',
    'nama_berkas_asli',
    'tipe_mime',
    'ukuran_byte',
])]
class ArsipDokumen extends Model
{
    public const VISIBILITAS_PUBLIK = 'publik_anggota';

    public const VISIBILITAS_DIVISI = 'khusus_divisi';

    public const VISIBILITAS_INTERNAL = 'internal_pengurus';

    /** @var array<string, string> */
    public const KATEGORI_OPTIONS = [
        'surat_masuk' => 'Surat Masuk',
        'surat_keluar' => 'Surat Keluar',
        'notulensi' => 'Notulensi',
        'keuangan' => 'Keuangan / Kas',
        'lpj' => 'LPJ',
        'lainnya' => 'Lainnya',
    ];

    /** @var array<string, string> */
    public const VISIBILITAS_OPTIONS = [
        self::VISIBILITAS_PUBLIK => 'Publik Anggota',
        self::VISIBILITAS_DIVISI => 'Khusus Divisi',
        self::VISIBILITAS_INTERNAL => 'Internal Pengurus',
    ];

    protected $table = 'arsip_dokumen';

    /**
     * @return BelongsTo<Divisi, $this>
     */
    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    public function labelKategori(): string
    {
        return self::KATEGORI_OPTIONS[$this->kategori] ?? ucfirst((string) $this->kategori);
    }

    public function labelVisibilitas(): string
    {
        return self::VISIBILITAS_OPTIONS[$this->visibilitas] ?? ucfirst((string) $this->visibilitas);
    }

    public function ukuranTerformat(): string
    {
        $bytes = (int) $this->ukuran_byte;

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }

    /**
     * Scope visibilitas arsip sesuai peran dan isolasi divisi pengguna.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeTerlihatOleh(Builder $query, User $user): Builder
    {
        if ($user->peran->bisaKelolaSemuaArsip() || $user->peran === Peran::BhpBendahara) {
            return $query;
        }

        if ($user->peran === Peran::KetuaDivisi) {
            return $query->where(static function (Builder $scope) use ($user): void {
                $scope->where('visibilitas', self::VISIBILITAS_PUBLIK)
                    ->orWhere(static function (Builder $internal) use ($user): void {
                        $internal->where('visibilitas', self::VISIBILITAS_INTERNAL)
                            ->where(static function (Builder $d) use ($user): void {
                                $d->whereNull('divisi_id');
                                if ($user->divisi_id !== null) {
                                    $d->orWhere('divisi_id', $user->divisi_id);
                                }
                            });
                    });

                if ($user->divisi_id !== null) {
                    $scope->orWhere(static function (Builder $khususDivisi) use ($user): void {
                        $khususDivisi->where('visibilitas', self::VISIBILITAS_DIVISI)
                            ->where('divisi_id', $user->divisi_id);
                    });
                }
            });
        }

        return $query->where(static function (Builder $scope) use ($user): void {
            $scope->where('visibilitas', self::VISIBILITAS_PUBLIK);

            if ($user->divisi_id !== null) {
                $scope->orWhere(static function (Builder $khususDivisi) use ($user): void {
                    $khususDivisi->where('visibilitas', self::VISIBILITAS_DIVISI)
                        ->where('divisi_id', $user->divisi_id);
                });
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ukuran_byte' => 'integer',
        ];
    }
}
