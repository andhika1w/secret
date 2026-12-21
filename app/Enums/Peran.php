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
     * Superadmin dan Ketua dapat melakukan CRUD Data Anggota & Divisi.
     */
    public function bisaCrudAnggotaDanDivisi(): bool
    {
        return $this->isSuperadmin() || $this === self::Ketua;
    }

    /**
     * Seluruh pengurus (kecuali Anggota) dapat memantau halaman Data Anggota & Divisi.
     */
    public function bisaPantauAnggotaDanDivisi(): bool
    {
        return $this !== self::Anggota;
    }

    /**
     * Daftar peran yang dapat dibuat/diubah oleh aktor.
     *
     * @return list<self>
     */
    public function peranYangDapatDikelola(): array
    {
        if ($this->isSuperadmin()) {
            return [
                self::Ketua,
                self::BhpSekretaris,
                self::BhpBendahara,
                self::KetuaDivisi,
                self::Anggota,
            ];
        }

        if ($this === self::Ketua) {
            return [
                self::BhpSekretaris,
                self::BhpBendahara,
                self::KetuaDivisi,
                self::Anggota,
            ];
        }

        return [];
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
     * Superadmin, Ketua, Sekretaris BHP, dan Ketua Divisi dapat mengelola jadwal agenda kegiatan.
     */
    public function bisaKelolaAgenda(): bool
    {
        return $this->isSuperadmin() || in_array($this, [self::Ketua, self::BhpSekretaris, self::KetuaDivisi], true);
    }

    /**
     * Superadmin, Ketua, dan Sekretaris BHP dapat mengelola agenda tingkat biro maupun lintas divisi serta men-tag semua anggota.
     */
    public function bisaKelolaAgendaLintasDivisi(): bool
    {
        return $this->isSuperadmin() || in_array($this, [self::Ketua, self::BhpSekretaris], true);
    }

    /**
     * Seluruh pengurus (kecuali Anggota) dapat mengunggah arsip dokumen sesuai lingkupnya.
     */
    public function bisaUnggahArsip(): bool
    {
        return $this !== self::Anggota;
    }

    /**
     * Superadmin, Ketua, dan BHP Sekretaris dapat mengelola arsip dokumen lintas divisi.
     */
    public function bisaKelolaSemuaArsip(): bool
    {
        return $this->isSuperadmin() || in_array($this, [self::Ketua, self::BhpSekretaris], true);
    }

    /**
     * Seluruh pengurus (kecuali Anggota) dapat mengekspor laporan CSV / cetak.
     */
    public function bisaEksporLaporan(): bool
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

    /**
     * Label kategori peran yang tampil di header sidebar.
     */
    public function kategoriSidebar(): string
    {
        return match ($this) {
            self::SuperadminPembimbing, self::SuperadminKaprodi => 'Superadmin · Pengawas',
            self::Ketua => 'Ketua Umum',
            self::BhpSekretaris => 'BHP · Sekretaris',
            self::BhpBendahara => 'BHP · Bendahara',
            self::KetuaDivisi => 'Ketua Divisi',
            self::Anggota => 'Anggota Organisasi',
        };
    }

    /**
     * Daftar modul pada sidebar sesuai hak akses masing-masing peran.
     *
     * @return list<array{label: string, keterangan: string, fase: string}>
     */
    public function modulSidebar(): array
    {
        return match ($this) {
            self::SuperadminPembimbing, self::SuperadminKaprodi => [
                ['label' => 'Evaluasi & Ganti Ketua', 'keterangan' => 'Masa jabatan / pelanggaran', 'fase' => 'Wewenang'],
                ['label' => 'Persetujuan Berjenjang', 'keterangan' => 'Agenda, Proker & LPJ', 'fase' => 'Tahap 2/3'],
                ['label' => 'Laporan Kas & Iuran', 'keterangan' => 'Tinjau & kunci periode', 'fase' => '1B'],
                ['label' => 'Data Anggota & Divisi', 'keterangan' => 'Pantau seluruh divisi', 'fase' => '1A'],
                ['label' => 'Log Aktivitas (Audit)', 'keterangan' => 'Riwayat snapshot pelaku', 'fase' => '1A'],
            ],
            self::Ketua => [
                ['label' => 'Akun & Serah Terima', 'keterangan' => 'Kelola pengurus & anggota', 'fase' => '1A'],
                ['label' => 'Struktur Divisi', 'keterangan' => 'Publika, HRP, Fundraising, Ritek', 'fase' => '1A'],
                ['label' => 'Persetujuan Tahap 1', 'keterangan' => 'Agenda, Proker & LPJ', 'fase' => '1B'],
                ['label' => 'Pengawasan Kas', 'keterangan' => 'Ringkasan & persetujuan kas', 'fase' => '1B'],
                ['label' => 'Pengumuman & Arsip', 'keterangan' => 'Publikasi tingkat biro', 'fase' => 'Fase 2'],
                ['label' => 'Log Aktivitas (Audit)', 'keterangan' => 'Jejak audit organisasi', 'fase' => '1A'],
            ],
            self::BhpSekretaris => [
                ['label' => 'Kelola Struktur Divisi', 'keterangan' => 'Master divisi organisasi', 'fase' => '1A'],
                ['label' => 'Data Anggota Biro', 'keterangan' => 'Biodata lintas divisi', 'fase' => '1A'],
                ['label' => 'Verifikasi Agenda & Proker', 'keterangan' => 'Pemeriksaan berkas awal', 'fase' => '1B'],
                ['label' => 'Pengumuman & Arsip Surat', 'keterangan' => 'Dokumen resmi biro', 'fase' => 'Fase 2'],
            ],
            self::BhpBendahara => [
                ['label' => 'Transaksi Kas Organisasi', 'keterangan' => 'Pemasukan & pengeluaran', 'fase' => '1B'],
                ['label' => 'Status Iuran Anggota', 'keterangan' => 'Verifikasi lunas/belum', 'fase' => '1B'],
                ['label' => 'Rekap Anggaran Proker', 'keterangan' => 'Rencana & realisasi LPJ', 'fase' => '1B'],
                ['label' => 'Arsip Bukti Kas', 'keterangan' => 'Lampiran transaksi', 'fase' => 'Fase 2'],
            ],
            self::KetuaDivisi => [
                ['label' => 'Anggota Divisi Saya', 'keterangan' => 'Isolasi data per divisi', 'fase' => '1A'],
                ['label' => 'Usulan Agenda Divisi', 'keterangan' => 'Ajukan jadwal kegiatan', 'fase' => '1A'],
                ['label' => 'Proker & LPJ Divisi', 'keterangan' => 'Pengajuan berjenjang', 'fase' => '1B'],
                ['label' => 'Pengumuman & Arsip Divisi', 'keterangan' => 'Khusus internal divisi', 'fase' => 'Fase 2'],
            ],
            self::Anggota => [
                ['label' => 'Jadwal & Daftar Agenda', 'keterangan' => 'Kegiatan organisasi & divisi', 'fase' => '1A'],
                ['label' => 'Status Iuran Saya', 'keterangan' => 'Riwayat iuran pribadi', 'fase' => '1B'],
                ['label' => 'Pengumuman & Dokumen', 'keterangan' => 'Informasi & berkas publik', 'fase' => 'Fase 2'],
            ],
        };
    }
}
