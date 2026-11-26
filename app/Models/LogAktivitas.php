<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

#[Fillable([
    'user_id',
    'nama_pelaku_snapshot',
    'peran_pelaku_snapshot',
    'periode_label',
    'aksi',
    'modul',
    'entitas_tipe',
    'entitas_id',
    'ringkasan',
    'data_lama',
    'data_baru',
    'alamat_ip',
    'user_agent',
    'dibuat_pada',
])]
class LogAktivitas extends Model
{
    public $timestamps = false;

    protected $table = 'log_aktivitas';

    /**
     * Mencatat log aktivitas append-only dengan snapshot nama & peran pelaku saat aksi terjadi.
     *
     * @param  array<string, mixed>|null  $dataLama
     * @param  array<string, mixed>|null  $dataBaru
     */
    public static function catat(
        User $pelaku,
        string $aksi,
        string $modul,
        string $ringkasan,
        ?Model $entitas = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
        ?Request $request = null,
    ): self {
        $req = $request ?? request();

        return self::query()->create([
            'user_id' => $pelaku->id,
            'nama_pelaku_snapshot' => $pelaku->name,
            'peran_pelaku_snapshot' => $pelaku->peran->value,
            'periode_label' => $pelaku->periode_aktif,
            'aksi' => $aksi,
            'modul' => $modul,
            'entitas_tipe' => $entitas !== null ? $entitas::class : null,
            'entitas_id' => $entitas?->getKey(),
            'ringkasan' => mb_substr($ringkasan, 0, 255),
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'alamat_ip' => $req?->ip(),
            'user_agent' => $req?->userAgent() ? mb_substr((string) $req->userAgent(), 0, 255) : null,
            'dibuat_pada' => now(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_lama' => 'array',
            'data_baru' => 'array',
            'dibuat_pada' => 'datetime',
        ];
    }
}
