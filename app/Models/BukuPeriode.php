<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'judul',
    'periode',
    'subjudul',
    'deskripsi',
    'urutan',
    'aktif',
    'dibuat_oleh',
])]
class BukuPeriode extends Model
{
    protected $table = 'buku_periode';

    /**
     * @return HasMany<BukuPeriodeAnggota, $this>
     */
    public function anggota(): HasMany
    {
        return $this->hasMany(BukuPeriodeAnggota::class, 'buku_periode_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }
}
