<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'persetujuanable_type',
    'persetujuanable_id',
    'putaran',
    'tahap',
    'urutan',
    'penyetuju_id',
    'nama_penyetuju_snapshot',
    'jabatan_penyetuju_snapshot',
    'keputusan',
    'catatan',
    'diputuskan_pada',
])]
class Persetujuan extends Model
{
    protected $table = 'persetujuan';

    /**
     * @return MorphTo<Model, $this>
     */
    public function persetujuanable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyetuju_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'putaran' => 'integer',
            'urutan' => 'integer',
            'diputuskan_pada' => 'datetime',
        ];
    }
}
