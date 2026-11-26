<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'agenda_id',
    'dibuka_oleh',
    'nama_pembuka_snapshot',
    'judul_sesi',
    'waktu_buka',
    'waktu_tutup',
    'wajib_wifi_kampus',
    'kode_token',
    'aktif',
])]
class SesiAbsensi extends Model
{
    protected $table = 'sesi_absensi';

    /**
     * @return BelongsTo<Agenda, $this>
     */
    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pembuka(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_oleh');
    }

    /**
     * @return HasMany<Absensi, $this>
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    /**
     * Apakah sesi sedang berada dalam rentang waktu aktif dan dapat diisi mandiri.
     */
    public function sedangBerlangsung(): bool
    {
        $sekarang = now();

        return $this->aktif
            && $this->waktu_buka !== null
            && $this->waktu_tutup !== null
            && $sekarang->betweenIncluded($this->waktu_buka, $this->waktu_tutup);
    }

    /**
     * Scope sesi yang sedang terbuka saat ini.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSedangDibuka(Builder $query): Builder
    {
        $sekarang = now();

        return $query
            ->where('aktif', true)
            ->where('waktu_buka', '<=', $sekarang)
            ->where('waktu_tutup', '>=', $sekarang);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'wajib_wifi_kampus' => 'boolean',
            'aktif' => 'boolean',
        ];
    }
}
