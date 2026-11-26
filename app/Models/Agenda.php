<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'divisi_id',
    'proker_id',
    'dibuat_oleh',
    'nama_pembuat_snapshot',
    'judul',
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
    protected $table = 'agenda';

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
