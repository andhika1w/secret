<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'divisi_id',
    'proker_id',
    'dibuat_oleh',
    'nama_pembuat_snapshot',
    'judul',
    'jenis',
    'deskripsi',
    'lokasi',
    'waktu_mulai',
    'waktu_selesai',
    'kuota_peserta',
    'perlu_pendaftaran',
    'status',
    'catatan_revisi',
])]
class Agenda extends Model
{
    /** @var array<string, string> */
    public const JENIS_OPTIONS = [
        'rapat' => 'Rapat',
        'kegiatan' => 'Kegiatan',
        'pelatihan' => 'Pelatihan',
        'evaluasi' => 'Evaluasi',
        'lainnya' => 'Lainnya',
    ];

    protected $table = 'agenda';

    /**
     * Label jenis agenda yang ramah tampil di kalender.
     */
    public function labelJenis(): string
    {
        return self::JENIS_OPTIONS[$this->jenis ?? 'rapat'] ?? 'Rapat';
    }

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
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * @return HasMany<SesiAbsensi, $this>
     */
    public function sesiAbsensi(): HasMany
    {
        return $this->hasMany(SesiAbsensi::class);
    }

    /**
     * Anggota atau pengurus yang ditunjuk/di-tag dalam agenda ini.
     *
     * @return BelongsToMany<User, $this>
     */
    public function anggotaDitunjuk(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'agenda_ditunjuk', 'agenda_id', 'user_id')
            ->withTimestamps()
            ->orderBy('name');
    }

    /**
     * Seluruh riwayat pendaftaran peserta pada agenda ini.
     *
     * @return HasMany<PendaftaranAgenda, $this>
     */
    public function pendaftaran(): HasMany
    {
        return $this->hasMany(PendaftaranAgenda::class, 'agenda_id');
    }

    /**
     * Daftar pendaftaran peserta yang masih aktif (terdaftar).
     *
     * @return HasMany<PendaftaranAgenda, $this>
     */
    public function pendaftarAktif(): HasMany
    {
        return $this->hasMany(PendaftaranAgenda::class, 'agenda_id')
            ->where('status', PendaftaranAgenda::STATUS_TERDAFTAR)
            ->orderBy('didaftar_pada');
    }

    /**
     * Scope agenda yang dapat dilihat pengguna sesuai cakupan divisi atau penunjukan langsung.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeTerlihatOleh(Builder $query, User $user): Builder
    {
        if (! in_array($user->peran, [Peran::KetuaDivisi, Peran::Anggota], true)) {
            return $query;
        }

        return $query->where(static function (Builder $scope) use ($user): void {
            $scope->whereNull('divisi_id');

            if ($user->divisi_id !== null) {
                $scope->orWhere('divisi_id', $user->divisi_id);
            }

            $scope->orWhereHas('anggotaDitunjuk', static function (Builder $tagQuery) use ($user): void {
                $tagQuery->where('users.id', $user->id);
            });
        });
    }

    /**
     * Status jadwal pelaksanaan agenda saat ini: berlangsung, mendatang, atau selesai.
     */
    public function statusJadwal(): string
    {
        $sekarang = now();

        if ($this->waktu_mulai !== null && $this->waktu_selesai !== null && $sekarang->betweenIncluded($this->waktu_mulai, $this->waktu_selesai)) {
            return 'berlangsung';
        }

        if ($this->waktu_mulai !== null && $this->waktu_mulai->isFuture()) {
            return 'mendatang';
        }

        return 'selesai';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'perlu_pendaftaran' => 'boolean',
        ];
    }
}
