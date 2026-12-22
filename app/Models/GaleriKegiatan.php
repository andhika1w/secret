<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'judul',
    'kategori',
    'keterangan',
    'tanggal_kegiatan',
    'path_foto',
    'urutan',
    'aktif',
    'diunggah_oleh',
])]
class GaleriKegiatan extends Model
{
    protected $table = 'galeri_kegiatan';

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function urlFoto(): string
    {
        return asset('storage/'.ltrim($this->path_foto, '/'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }
}
