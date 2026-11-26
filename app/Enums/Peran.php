<?php

declare(strict_types=1);

namespace App\Enums;

enum Peran: string
{
    case SuperadminPembimbing = 'superadmin_pembimbing';
    case SuperadminKaprodi = 'superadmin_kaprodi';
    case Ketua = 'ketua';
    case BhpSekretaris = 'bhp_sekretaris';
    case BhpBendahara = 'bhp_bendahara';
    case KetuaDivisi = 'ketua_divisi';
    case Anggota = 'anggota';

    /**
     * Label jabatan yang tampil di antarmuka.
     */
    public function label(): string
    {
        return match ($this) {
            self::SuperadminPembimbing => 'Pembimbing Biro',
            self::SuperadminKaprodi => 'Kaprodi',
            self::Ketua => 'Ketua',
            self::BhpSekretaris => 'Sekretaris',
            self::BhpBendahara => 'Bendahara',
            self::KetuaDivisi => 'Ketua Divisi',
            self::Anggota => 'Anggota',
        };
    }

    /**
     * Kelompok hak akses yang menentukan dashboard tujuan setelah login.
     */
    public function grup(): string
    {
        return match ($this) {
            self::SuperadminPembimbing, self::SuperadminKaprodi => 'superadmin',
            self::Ketua => 'ketua',
            self::BhpSekretaris, self::BhpBendahara => 'bhp',
            self::KetuaDivisi => 'ketua-divisi',
            self::Anggota => 'anggota',
        };
    }

    public function dashboardRoute(): string
    {
        return 'dashboard.'.$this->grup();
    }

    /**
     * Superadmin (Pembimbing Biro & Kaprodi) berada di kedudukan tertinggi
     * dan berwenang mengganti Ketua jika masa jabatan habis atau terjadi pelanggaran.
     */
    public function isSuperadmin(): bool
    {
        return in_array($this, [self::SuperadminPembimbing, self::SuperadminKaprodi], true);
    }

    public function bisaMenggantiKetua(): bool
    {
        return $this->isSuperadmin();
    }

    /**
     * Ketua memiliki hak pengelolaan operasional yang sama dengan Superadmin,
     * namun tidak dapat mengganti atau menonaktifkan akun Superadmin.
     */
    public function bisaKelolaOperasional(): bool
    {
        return $this->isSuperadmin() || $this === self::Ketua;
    }

    /**
     * Semua orang wajib mengisi presensi kegiatan kecuali Superadmin (Pembimbing & Kaprodi).
     */
    public function wajibAbsen(): bool
    {
        return ! $this->isSuperadmin();
    }

    /**
     * Daftar nilai string peran yang wajib mengisi presensi.
     *
     * @return list<string>
     */
    public static function nilaiWajibAbsen(): array
    {
        return array_values(array_map(
            static fn (self $peran): string => $peran->value,
            array_filter(self::cases(), static fn (self $peran): bool => $peran->wajibAbsen()),
        ));
    }

    /**
     * Ketua dan Sekretaris BHP dapat membuka/menutup sesi presensi, mencatat manual, dan mengatur toggle Wi-Fi.
     */
    public function bisaKelolaAbsensi(): bool
    {
        return in_array($this, [self::Ketua, self::BhpSekretaris], true);
    }

    /**
     * Peran yang dapat melihat tabel rekap kehadiran (seluruh organisasi atau per divisinya).
     */
    public function bisaLihatRekapAbsensi(): bool
    {
        return $this !== self::Anggota;
    }

    /**
     * Status agenda yang sedang menunggu keputusan dari peran ini, jika ada.
     */
    public function statusAgendaGiliran(): ?string
    {
        return match ($this) {
            self::Ketua => 'menunggu_ketua',
            self::SuperadminPembimbing => 'menunggu_pembimbing',
            self::SuperadminKaprodi => 'menunggu_kaprodi',
            self::BhpSekretaris, self::BhpBendahara => 'menunggu_verifikasi_bhp',
            default => null,
        };
    }
}
