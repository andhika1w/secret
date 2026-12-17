<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'proker_id',
    'diunggah_oleh',
    'nama_pengunggah_snapshot',
    'realisasi_anggaran',
    'ringkasan',
    'berkas_lpj',
    'status',
    'catatan_revisi',
])]
class Lpj extends Model
{
    public const STATUS_DRAF = 'draf';

    public const STATUS_DIAJUKAN = 'diajukan';

    public const STATUS_DIVERIFIKASI_BHP = 'diverifikasi_bhp';

    public const STATUS_DISETUJUI_KETUA = 'disetujui_ketua';

    public const STATUS_DISETUJUI_PEMBIMBING = 'disetujui_pembimbing';

    public const STATUS_DISETUJUI_KAPRODI = 'disetujui_kaprodi';

    public const STATUS_PERLU_REVISI = 'perlu_revisi';

    public const STATUS_DITOLAK = 'ditolak';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::STATUS_DRAF => 'Draf',
        self::STATUS_DIAJUKAN => 'Menunggu Verifikasi BHP',
        self::STATUS_DIVERIFIKASI_BHP => 'Menunggu Persetujuan Ketua',
        self::STATUS_DISETUJUI_KETUA => 'Disetujui Ketua (Final)',
        self::STATUS_DISETUJUI_PEMBIMBING => 'Disetujui (Final)',
        self::STATUS_DISETUJUI_KAPRODI => 'Disetujui (Final)',
        self::STATUS_PERLU_REVISI => 'Perlu Revisi',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $table = 'lpj';

    /**
     * @return BelongsTo<Proker, $this>
     */
    public function proker(): BelongsTo
    {
        return $this->belongsTo(Proker::class, 'proker_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    /**
     * @return MorphMany<Persetujuan, $this>
     */
    public function persetujuan(): MorphMany
    {
        return $this->morphMany(Persetujuan::class, 'persetujuanable')
            ->orderByDesc('putaran')
            ->orderBy('urutan');
    }

    /**
     * LPJ menggunakan alur ringkas 2 tahap (Verifikasi BHP -> Persetujuan Ketua Final),
     * dengan kompatibilitas data lama yang telanjur mencapai disetujui_kaprodi.
     */
    public function sudahFinal(): bool
    {
        return in_array($this->status, [
            self::STATUS_DISETUJUI_KETUA,
            self::STATUS_DISETUJUI_KAPRODI,
        ], true);
    }

    /**
     * Pimpinan lintas divisi & Ketua Divisi pemilik melihat LPJ di semua status;
     * Anggota hanya boleh melihat LPJ yang sudah disetujui final.
     */
    public function bisaDilihatOleh(User $user, ?Proker $proker = null): bool
    {
        $proker ??= $this->proker;

        if ($proker === null || ! $proker->bisaDilihatOleh($user)) {
            return false;
        }

        if ($user->adalahPimpinanLintasDivisi() || $user->peran === Peran::KetuaDivisi) {
            return true;
        }

        return $this->sudahFinal();
    }

    public function bisaDiubahOleh(User $user): bool
    {
        if (! in_array($this->status, [self::STATUS_DRAF, self::STATUS_PERLU_REVISI], true)) {
            return false;
        }

        return $user->peran === Peran::KetuaDivisi
            && $user->divisi_id !== null
            && $this->proker?->divisi_id === $user->divisi_id;
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function kelasBadgeStatus(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI_KETUA, self::STATUS_DISETUJUI_KAPRODI => 'border-emerald-200 bg-emerald-100 text-emerald-800',
            self::STATUS_PERLU_REVISI => 'border-amber-200 bg-amber-100 text-amber-800',
            self::STATUS_DITOLAK => 'border-rose-200 bg-rose-100 text-rose-800',
            self::STATUS_DRAF => 'border-slate-300 bg-slate-200 text-slate-700',
            default => 'border-[#0082FF]/25 bg-[#0082FF]/12 text-[#0060BF]',
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'realisasi_anggaran' => 'integer',
        ];
    }
}
