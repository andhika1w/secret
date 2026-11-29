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
