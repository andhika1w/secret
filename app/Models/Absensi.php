<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sesi_absensi_id',
    'user_id',
    'nama_peserta_snapshot',
    'divisi_id_snapshot',
    'status',
    'metode',
    'waktu_absen',
    'alamat_ip',
    'terverifikasi_wifi_kampus',
    'keterangan',
    'dicatat_oleh',
])]
class Absensi extends Model
{
    protected $table = 'absensi';

    /**
     * @return BelongsTo<SesiAbsensi, $this>
     */
    public function sesi(): BelongsTo
    {
        return $this->belongsTo(SesiAbsensi::class, 'sesi_absensi_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Divisi, $this>
     */
    public function divisiSnapshot(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'divisi_id_snapshot');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_absen' => 'datetime',
            'terverifikasi_wifi_kampus' => 'boolean',
        ];
    }
}
