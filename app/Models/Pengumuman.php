<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Peran;
use App\Http\Controllers\BerandaController;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'divisi_id',
    'dibuat_oleh',
    'nama_pembuat_snapshot',
    'diterbitkan_oleh',
    'nama_penerbit_snapshot',
    'judul',
    'isi',
    'gambar',
    'cakupan',
    'status',
    'disematkan',
    'dipublikasikan_pada',
    'dijadwalkan_pada',
    'diarsipkan_pada',
    'path_lampiran',
    'nama_lampiran_asli',
    'mime_lampiran',
    'ukuran_lampiran_byte',
])]
class Pengumuman extends Model
{
    use SoftDeletes;

    public const CAKUPAN_UMUM = 'umum';

    public const CAKUPAN_INTERNAL = 'internal';

    public const CAKUPAN_DIVISI = 'divisi';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_TERJADWAL = 'terjadwal';

    public const STATUS_TERBIT = 'terbit';

    public const STATUS_ARSIP = 'arsip';

    public const CACHE_KEY_JADWAL = 'pengumuman:jadwal_berikutnya_ts';

    protected $table = 'pengumuman';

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
     * @return BelongsTo<User, $this>
     */
    public function penerbit(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }

    /**
     * @return HasMany<PengumumanDibaca, $this>
     */
    public function pembaca(): HasMany
    {
        return $this->hasMany(PengumumanDibaca::class, 'pengumuman_id');
    }

    public function urlGambar(): ?string
    {
        $path = trim((string) ($this->gambar ?? ''));

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return asset('storage/'.ltrim($path, '/'));
    }

    /**
     * Menerbitkan pengumuman terjadwal yang waktunya sudah tiba.
     * Menyimpan timestamp jadwal terdekat di cache agar tidak menjalankan query UPDATE
     * pada setiap pembukaan halaman saat belum ada pengumuman terjadwal yang jatuh tempo.
     */
    public static function sinkronkanTerjadwal(): void
    {
        $jadwalBerikutnya = Cache::get(self::CACHE_KEY_JADWAL);

        if (is_int($jadwalBerikutnya) && now()->getTimestamp() < $jadwalBerikutnya) {
            return;
        }

        $jumlahTerbit = self::query()
            ->where('status', self::STATUS_TERJADWAL)
            ->whereNotNull('dijadwalkan_pada')
            ->where('dijadwalkan_pada', '<=', now())
            ->update([
                'status' => self::STATUS_TERBIT,
                'dipublikasikan_pada' => DB::raw('dijadwalkan_pada'),
            ]);

        if ($jumlahTerbit > 0) {
            BerandaController::hapusCachePublik();
        }

        $jadwalMin = self::query()
            ->where('status', self::STATUS_TERJADWAL)
            ->whereNotNull('dijadwalkan_pada')
            ->min('dijadwalkan_pada');

        $tsBerikutnya = $jadwalMin !== null
            ? Carbon::parse((string) $jadwalMin)->getTimestamp()
            : PHP_INT_MAX;

        Cache::put(self::CACHE_KEY_JADWAL, $tsBerikutnya, now()->addHours(6));
    }

    public function sudahTayang(): bool
    {
        return $this->deleted_at === null
            && ($this->status === self::STATUS_TERBIT
                || ($this->status === self::STATUS_TERJADWAL && $this->dijadwalkan_pada !== null && $this->dijadwalkan_pada->lte(now())));
    }

    public function labelCakupan(): string
    {
        return match ($this->cakupan) {
            self::CAKUPAN_UMUM => 'Umum (Publik)',
            self::CAKUPAN_INTERNAL => 'Internal Biro',
            self::CAKUPAN_DIVISI => 'Divisi '.($this->divisi?->nama ?? '-'),
            default => ucfirst($this->cakupan),
        };
    }

    public function labelStatus(): string
    {
        return match ($this->status) {
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_TERJADWAL => 'Terjadwal',
            self::STATUS_TERBIT => 'Terbit',
            self::STATUS_ARSIP => 'Diarsipkan',
            default => ucfirst($this->status),
        };
    }

    /**
     * Menentukan apakah pengguna (atau Guest jika null) boleh melihat pengumuman ini.
     */
    public function terlihatOleh(?User $user): bool
    {
        if ($this->deleted_at !== null) {
            return $user !== null && $user->peran->isSuperadmin();
        }

        if ($user === null) {
            return $this->cakupan === self::CAKUPAN_UMUM
                && in_array($this->status, [self::STATUS_TERBIT, self::STATUS_ARSIP], true);
        }

        if ($user->adalahPimpinanLintasDivisi()) {
            return true;
        }

        if ($user->adalahPersonelPublika()) {
            return in_array($this->cakupan, [self::CAKUPAN_UMUM, self::CAKUPAN_INTERNAL], true)
                || ($this->cakupan === self::CAKUPAN_DIVISI && $this->divisi_id === $user->divisi_id);
        }

        if ($user->peran === Peran::KetuaDivisi) {
            if (in_array($this->cakupan, [self::CAKUPAN_UMUM, self::CAKUPAN_INTERNAL], true)) {
                return in_array($this->status, [self::STATUS_TERBIT, self::STATUS_ARSIP], true);
            }

            return $this->cakupan === self::CAKUPAN_DIVISI && $this->divisi_id === $user->divisi_id;
        }

        if (! in_array($this->status, [self::STATUS_TERBIT, self::STATUS_ARSIP], true)) {
            return false;
        }

        return in_array($this->cakupan, [self::CAKUPAN_UMUM, self::CAKUPAN_INTERNAL], true)
            || ($this->cakupan === self::CAKUPAN_DIVISI && $this->divisi_id === $user->divisi_id);
    }

    /**
     * Scope query untuk menyaring daftar, pencarian, arsip, dan notifikasi agar aman lintas divisi.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeTerlihatOleh(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query
                ->where('cakupan', self::CAKUPAN_UMUM)
                ->whereIn('status', [self::STATUS_TERBIT, self::STATUS_ARSIP]);
        }

        if ($user->adalahPimpinanLintasDivisi()) {
            return $query;
        }

        if ($user->adalahPersonelPublika()) {
            return $query->where(static function (Builder $q) use ($user): void {
                $q->whereIn('cakupan', [self::CAKUPAN_UMUM, self::CAKUPAN_INTERNAL])
                    ->orWhere(static function (Builder $sub) use ($user): void {
                        $sub->where('cakupan', self::CAKUPAN_DIVISI)
                            ->where('divisi_id', $user->divisi_id);
                    });
            });
        }

        if ($user->peran === Peran::KetuaDivisi) {
            return $query->where(static function (Builder $q) use ($user): void {
                $q->where(static function (Builder $umumInternal): void {
                    $umumInternal->whereIn('cakupan', [self::CAKUPAN_UMUM, self::CAKUPAN_INTERNAL])
                        ->whereIn('status', [self::STATUS_TERBIT, self::STATUS_ARSIP]);
                })->orWhere(static function (Builder $divisi) use ($user): void {
                    $divisi->where('cakupan', self::CAKUPAN_DIVISI)
                        ->where('divisi_id', $user->divisi_id);
                });
            });
        }

        return $query
            ->whereIn('status', [self::STATUS_TERBIT, self::STATUS_ARSIP])
            ->where(static function (Builder $q) use ($user): void {
                $q->whereIn('cakupan', [self::CAKUPAN_UMUM, self::CAKUPAN_INTERNAL])
                    ->orWhere(static function (Builder $divisi) use ($user): void {
                        $divisi->where('cakupan', self::CAKUPAN_DIVISI)
                            ->where('divisi_id', $user->divisi_id);
                    });
            });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'disematkan' => 'boolean',
            'dipublikasikan_pada' => 'datetime',
            'dijadwalkan_pada' => 'datetime',
            'diarsipkan_pada' => 'datetime',
            'ukuran_lampiran_byte' => 'integer',
        ];
    }
}
