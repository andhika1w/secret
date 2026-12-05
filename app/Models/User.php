<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Peran;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'divisi_id',
    'name',
    'email',
    'nim',
    'password',
    'peran',
    'jabatan',
    'periode_aktif',
    'no_hp',
    'alamat',
    'foto_profil',
    'akun_jabatan',
    'aktif',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @return BelongsTo<Divisi, $this>
     */
    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class);
    }

    /**
     * @return HasMany<Absensi, $this>
     */
    public function absensi(): HasMany
    {
        return $this->hasMany(Absensi::class);
    }

    /**
     * @return MorphOne<Persetujuan, $this>
     */
    public function permintaanHapusMenunggu(): MorphOne
    {
        return $this->morphOne(Persetujuan::class, 'persetujuanable')
            ->where('tahap', 'hapus_anggota')
            ->where('keputusan', 'menunggu')
            ->latestOfMany();
    }

    /**
     * Label jabatan tampil: kolom jabatan jika diisi, atau label bawaan peran.
     */
    public function labelJabatan(): string
    {
        return $this->jabatan ?: $this->peran->label();
    }

    /**
     * URL publik foto profil jika sudah diunggah.
     */
    public function urlFotoProfil(): ?string
    {
        if ($this->foto_profil === null || trim($this->foto_profil) === '') {
            return null;
        }

        return asset('storage/'.ltrim($this->foto_profil, '/'));
    }

    /**
     * Mengambil tahun masuk (angkatan) dari format NIM seperti f11.2026.00213 atau 2024010001.
     */
    public function tahunAngkatan(): ?string
    {
        if ($this->nim === null || trim($this->nim) === '') {
            return null;
        }

        if (preg_match('/^[a-zA-Z]\d{2}\.(\d{4})\.\d+$/', trim($this->nim), $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('/^(\d{4})/', trim($this->nim), $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Pimpinan biro (Superadmin, Ketua Biro, BPH) memiliki akses penuh lintas seluruh divisi.
     */
    public function adalahPimpinanLintasDivisi(): bool
    {
        if (! $this->aktif) {
            return false;
        }

        return in_array($this->peran, [
            Peran::SuperadminPembimbing,
            Peran::SuperadminKaprodi,
            Peran::Ketua,
            Peran::BhpSekretaris,
            Peran::BhpBendahara,
        ], true);
    }

    /**
     * Cek dinamis apakah pengguna aktif tergabung di Divisi Publika (otomatis gugur saat mutasi/nonaktif).
     */
    public function adalahPersonelPublika(): bool
    {
        if (! $this->aktif || $this->divisi_id === null) {
            return false;
        }

        if (! in_array($this->peran, [Peran::KetuaDivisi, Peran::Anggota], true)) {
            return false;
        }

        $divisi = ($this->relationLoaded('divisi') && $this->divisi?->id === $this->divisi_id)
            ? $this->divisi
            : Divisi::query()->find($this->divisi_id);

        return $divisi !== null
            && $divisi->aktif
            && strtoupper($divisi->kode) === 'PUBLIKA';
    }

    public function adalahKetuaPublika(): bool
    {
        return $this->adalahPersonelPublika() && $this->peran === Peran::KetuaDivisi;
    }

    public function adalahAnggotaPublika(): bool
    {
        return $this->adalahPersonelPublika() && $this->peran === Peran::Anggota;
    }

    public function bisaBuatPengumuman(): bool
    {
        return $this->adalahPimpinanLintasDivisi()
            || $this->adalahPersonelPublika()
            || ($this->aktif && $this->peran === Peran::KetuaDivisi && $this->divisi_id !== null);
    }

    public function bisaTerbitkanUmumDanInternal(): bool
    {
        return $this->adalahPimpinanLintasDivisi() || $this->adalahKetuaPublika();
    }

    /**
     * Superadmin, Ketua, Sekretaris BHP, dan Ketua Divisi Publika berwenang mengelola konten landing page publik.
     */
    public function bisaKelolaKontenPublik(): bool
    {
        if (! $this->aktif) {
            return false;
        }

        return $this->peran->isSuperadmin()
            || in_array($this->peran, [Peran::Ketua, Peran::BhpSekretaris], true)
            || $this->adalahKetuaPublika();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'peran' => Peran::class,
            'akun_jabatan' => 'boolean',
            'aktif' => 'boolean',
        ];
    }
}
