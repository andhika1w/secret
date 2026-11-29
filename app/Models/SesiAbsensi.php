<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Peran;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'agenda_id',
    'divisi_id',
    'dibuka_oleh',
    'nama_pembuka_snapshot',
    'judul_sesi',
    'lokasi',
    'waktu_buka',
    'waktu_tutup',
    'wajib_wifi_kampus',
    'kode_token',
    'aktif',
])]
class SesiAbsensi extends Model
{
    protected $table = 'sesi_absensi';

    /**
     * @return BelongsTo<Agenda, $this>
     */
    public function agenda(): BelongsTo
    {
        return $this->belongsTo(Agenda::class);
    }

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
    public function pembuka(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_oleh');
    }

    /**
     * @return HasMany<Absensi, $this>
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    /**
     * Divisi efektif sesi: memakai divisi langsung pada sesi atau fallback dari agenda terkait.
     */
    public function divisiEfektif(): ?Divisi
    {
        return $this->divisi ?? $this->agenda?->divisi;
    }

    /**
     * ID divisi efektif sesi (null jika cakupan seluruh organisasi).
     */
    public function divisiIdEfektif(): ?int
    {
        return $this->divisi_id ?? $this->agenda?->divisi_id;
    }

    /**
     * Judul utama yang ditampilkan pada daftar dan detail sesi presensi.
     */
    public function judulTampil(): string
    {
        return $this->agenda?->judul ?? $this->judul_sesi;
    }

    /**
     * Lokasi efektif sesi presensi (opsional).
     */
    public function lokasiTampil(): ?string
    {
        return $this->lokasi ?? $this->agenda?->lokasi;
    }

    /**
     * Apakah sesi sedang berada dalam rentang waktu aktif dan dapat diisi mandiri.
     */
    public function sedangBerlangsung(): bool
    {
        $sekarang = now();

        return $this->aktif
            && $this->waktu_buka !== null
            && $this->waktu_tutup !== null
            && $sekarang->betweenIncluded($this->waktu_buka, $this->waktu_tutup);
    }

    /**
     * Scope sesi yang dapat dilihat oleh pengguna berdasarkan isolasi divisi.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeTerlihatOleh(Builder $query, User $user): Builder
    {
        if (! in_array($user->peran, [Peran::KetuaDivisi, Peran::Anggota], true)) {
            return $query;
        }

        return $query->where(static function (Builder $scope) use ($user): void {
            if ($user->divisi_id !== null) {
                $scope->where('sesi_absensi.divisi_id', $user->divisi_id);
            }

            $scope->orWhere(static function (Builder $mandiri): void {
                $mandiri->whereNull('sesi_absensi.divisi_id')
                    ->whereNull('sesi_absensi.agenda_id');
            })->orWhere(static function (Builder $viaAgenda) use ($user): void {
                $viaAgenda->whereNull('sesi_absensi.divisi_id')
                    ->whereHas('agenda', static function (Builder $agendaQuery) use ($user): void {
                        $agendaQuery->whereNull('divisi_id');

                        if ($user->divisi_id !== null) {
                            $agendaQuery->orWhere('divisi_id', $user->divisi_id);
                        }
                    });
            });
        });
    }

    /**
     * Scope sesi yang sedang terbuka saat ini.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSedangDibuka(Builder $query): Builder
    {
        $sekarang = now();

        return $query
            ->where('aktif', true)
            ->where('waktu_buka', '<=', $sekarang)
            ->where('waktu_tutup', '>=', $sekarang);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'waktu_buka' => 'datetime',
            'waktu_tutup' => 'datetime',
            'wajib_wifi_kampus' => 'boolean',
            'aktif' => 'boolean',
        ];
    }
}
