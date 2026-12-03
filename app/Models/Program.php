<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'divisi_id',
    'judul',
    'slug',
    'kategori',
    'ringkasan',
    'periode',
    'status',
    'unggulan',
    'urutan',
    'aktif',
])]
class Program extends Model
{
    protected $table = 'programs';

    /**
     * @return BelongsTo<Divisi, $this>
     */
    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            'berjalan' => 'Sedang Berjalan',
            'terjadwal' => 'Akan Datang',
            'selesai' => 'Terlaksana',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unggulan' => 'boolean',
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }
}
