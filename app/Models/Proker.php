<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'divisi_id',
    'dibuat_oleh',
    'nama_pembuat_snapshot',
    'periode',
    'judul',
    'deskripsi',
    'anggaran_rencana',
    'tanggal_mulai',
    'tanggal_selesai',
    'berkas_proposal',
    'lampiran_proposal',
    'status',
    'catatan_revisi',
])]
class Proker extends Model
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
        self::STATUS_DISETUJUI_KETUA => 'Menunggu Persetujuan Pembimbing',
        self::STATUS_DISETUJUI_PEMBIMBING => 'Menunggu Persetujuan Kaprodi',
        self::STATUS_DISETUJUI_KAPRODI => 'Disetujui Kaprodi (Final)',
        self::STATUS_PERLU_REVISI => 'Perlu Revisi',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $table = 'proker';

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
     * @return HasOne<Lpj, $this>
     */
    public function lpj(): HasOne
    {
        return $this->hasOne(Lpj::class, 'proker_id');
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
     * Membatasi visibilitas Proker sesuai peran & isolasi divisi.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeTerlihatOleh(Builder $query, User $user): Builder
    {
        if ($user->adalahPimpinanLintasDivisi()) {
            return $query;
        }

        if ($user->peran === Peran::KetuaDivisi) {
            return $query->where('divisi_id', $user->divisi_id ?? 0);
        }

        // Anggota hanya melihat Proker divisinya yang sudah disetujui final Kaprodi.
        return $query
            ->where('divisi_id', $user->divisi_id ?? 0)
            ->where('status', self::STATUS_DISETUJUI_KAPRODI);
    }

    public function bisaDilihatOleh(User $user): bool
    {
        if ($user->adalahPimpinanLintasDivisi()) {
            return true;
        }

        if ($user->peran === Peran::KetuaDivisi) {
            return $user->divisi_id !== null && $this->divisi_id === $user->divisi_id;
        }

        return $user->divisi_id !== null
            && $this->divisi_id === $user->divisi_id
            && $this->status === self::STATUS_DISETUJUI_KAPRODI;
    }

    public function bisaDiubahOleh(User $user): bool
    {
        if (! in_array($this->status, [self::STATUS_DRAF, self::STATUS_PERLU_REVISI], true)) {
            return false;
        }

        return $user->peran === Peran::KetuaDivisi
            && $user->divisi_id !== null
            && $this->divisi_id === $user->divisi_id;
    }

    /**
     * Penghapusan hanya untuk draf yang belum pernah diajukan, agar riwayat
     * persetujuan (jejak audit) tidak pernah bisa dimusnahkan.
     */
    public function bisaDihapusOleh(User $user): bool
    {
        return $this->status === self::STATUS_DRAF
            && $user->peran === Peran::KetuaDivisi
            && $user->divisi_id !== null
            && $this->divisi_id === $user->divisi_id
            && ! $this->persetujuan()->exists()
            && ! $this->lpj()->exists();
    }

    public function sudahFinal(): bool
    {
        return $this->status === self::STATUS_DISETUJUI_KAPRODI;
    }

    /**
     * Mengembalikan daftar berkas proposal (maksimal 3) dengan kompatibilitas data lama.
     *
     * @return list<array{path: string, nama: string, ukuran: int|null}>
     */
    public function daftarProposal(): array
    {
        $lampiran = $this->lampiran_proposal;

        if (is_array($lampiran) && $lampiran !== []) {
            $hasil = [];
            foreach ($lampiran as $item) {
                if (is_array($item) && ! empty($item['path'])) {
                    $hasil[] = [
                        'path' => (string) $item['path'],
                        'nama' => ! empty($item['nama']) ? (string) $item['nama'] : basename((string) $item['path']),
                        'ukuran' => isset($item['ukuran']) ? (int) $item['ukuran'] : null,
                    ];
                }
            }

            if ($hasil !== []) {
                return $hasil;
            }
        }

        if (! empty($this->berkas_proposal)) {
            return [[
                'path' => (string) $this->berkas_proposal,
                'nama' => basename((string) $this->berkas_proposal),
                'ukuran' => null,
            ]];
        }

        return [];
    }

    /**
     * @return list<string>
     */
    public function semuaPathProposal(): array
    {
        $paths = array_map(
            static fn (array $item): string => $item['path'],
            $this->daftarProposal(),
        );

        if (! empty($this->berkas_proposal)) {
            $paths[] = (string) $this->berkas_proposal;
        }

        return array_values(array_unique(array_filter($paths)));
    }

    public function labelStatus(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function kelasBadgeStatus(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI_KAPRODI => 'border-emerald-200 bg-emerald-100 text-emerald-800',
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
            'anggaran_rencana' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'lampiran_proposal' => 'array',
        ];
    }
}
