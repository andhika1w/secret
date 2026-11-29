<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Pengumuman;
use App\Models\User;

class PengumumanPolicy
{
    public function lihat(?User $user, Pengumuman $pengumuman): bool
    {
        return $pengumuman->terlihatOleh($user);
    }

    /**
     * Memeriksa apakah aktor boleh membuat/menargetkan cakupan dan divisi tertentu.
     */
    public function kelolaTarget(User $user, string $cakupan, ?int $divisiId): bool
    {
        if (! $user->aktif) {
            return false;
        }

        if (in_array($cakupan, [Pengumuman::CAKUPAN_UMUM, Pengumuman::CAKUPAN_INTERNAL], true)) {
            return $user->adalahPimpinanLintasDivisi() || $user->adalahPersonelPublika();
        }

        if ($cakupan === Pengumuman::CAKUPAN_DIVISI) {
            if ($divisiId === null) {
                return false;
            }

            if ($user->adalahPimpinanLintasDivisi()) {
                return true;
            }

            if ($user->adalahPersonelPublika()) {
                return $user->divisi_id === $divisiId;
            }

            return $user->peran === Peran::KetuaDivisi && $user->divisi_id === $divisiId;
        }

        return false;
    }

    /**
     * Anggota Publika (Model Berjenjang) hanya boleh menyunting selama berstatus Draft.
     */
    public function sunting(User $user, Pengumuman $pengumuman): bool
    {
        if ($pengumuman->deleted_at !== null) {
            return false;
        }

        if (! $this->kelolaTarget($user, $pengumuman->cakupan, $pengumuman->divisi_id)) {
            return false;
        }

        if ($user->adalahAnggotaPublika()) {
            return $pengumuman->status === Pengumuman::STATUS_DRAFT;
        }

        return true;
    }

    /**
     * Anggota Publika dilarang menerbitkan, menjadwalkan, menyematkan, mengarsipkan, atau menghapus.
     */
    public function terbitkanAtauArsipkan(User $user, Pengumuman $pengumuman): bool
    {
        if (! $user->aktif || $pengumuman->deleted_at !== null) {
            return false;
        }

        if ($user->adalahAnggotaPublika()) {
            return false;
        }

        if (in_array($pengumuman->cakupan, [Pengumuman::CAKUPAN_UMUM, Pengumuman::CAKUPAN_INTERNAL], true)) {
            return $user->bisaTerbitkanUmumDanInternal();
        }

        if ($pengumuman->cakupan === Pengumuman::CAKUPAN_DIVISI) {
            return $user->adalahPimpinanLintasDivisi()
                || ($user->peran === Peran::KetuaDivisi && $user->divisi_id === $pengumuman->divisi_id);
        }

        return false;
    }

    /**
     * Statistik status baca (read receipt) internal biro dapat dipantau pimpinan biro dan personel Publika.
     */
    public function lihatReadReceipt(User $user, Pengumuman $pengumuman): bool
    {
        if (! $user->aktif || $pengumuman->deleted_at !== null) {
            return false;
        }

        if ($pengumuman->cakupan === Pengumuman::CAKUPAN_INTERNAL) {
            return $user->adalahPimpinanLintasDivisi() || $user->adalahPersonelPublika();
        }

        if ($pengumuman->cakupan === Pengumuman::CAKUPAN_DIVISI) {
            return $user->adalahPimpinanLintasDivisi()
                || ($user->divisi_id === $pengumuman->divisi_id
                    && ($user->peran === Peran::KetuaDivisi || $user->adalahPersonelPublika()));
        }

        return false;
    }

    public function pulihkan(User $user): bool
    {
        return $user->aktif && $user->peran->isSuperadmin();
    }
}
