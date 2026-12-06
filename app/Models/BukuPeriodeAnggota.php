<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'buku_periode_id',
    'user_id',
    'nama',
    'jabatan',
    'divisi',
    'angkatan',
    'email',
    'foto_profil',
    'keterangan',
    'urutan',
])]
class BukuPeriodeAnggota extends Model
{
    protected $table = 'buku_periode_anggota';

    /**
     * @return BelongsTo<BukuPeriode, $this>
     */
    public function bukuPeriode(): BelongsTo
    {
        return $this->belongsTo(BukuPeriode::class, 'buku_periode_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * URL publik foto profil anggota di buku periode.
     */
    public function urlFotoProfil(): ?string
    {
        if ($this->foto_profil === null || trim($this->foto_profil) === '') {
            return null;
        }

        return asset('storage/'.ltrim($this->foto_profil, '/'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }
}
