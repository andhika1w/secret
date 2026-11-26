<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PengaturanSistem;
use App\Models\SesiAbsensi;
use Symfony\Component\HttpFoundation\IpUtils;

class WifiKampusValidator
{
    /**
     * Mengecek apakah validasi Wi-Fi kampus diaktifkan (global atau khusus sesi).
     */
    public function wajibWifiAktif(SesiAbsensi $sesi): bool
    {
        return PengaturanSistem::bool('absensi_wajib_wifi_kampus', false) || $sesi->wajib_wifi_kampus;
    }

    /**
     * Mengambil daftar rentang IP/CIDR Wi-Fi kampus yang dikonfigurasi.
     *
     * @return list<string>
     */
    public function daftarCidr(): array
    {
        $mentah = (string) PengaturanSistem::nilai('daftar_cidr_wifi_kampus', '');

        if (trim($mentah) === '') {
            return [];
        }

        $items = preg_split('/[\s,;]+/', trim($mentah)) ?: [];

        return array_values(array_filter(array_map('trim', $items), static fn (string $v): bool => $v !== ''));
    }

    /**
     * Memeriksa kecocokan alamat IP klien terhadap daftar CIDR Wi-Fi kampus.
     */
    public function apakahIpKampus(?string $ip): bool
    {
        if ($ip === null || trim($ip) === '') {
            return false;
        }

        $cidrs = $this->daftarCidr();

        if ($cidrs === []) {
            return false;
        }

        return IpUtils::checkIp($ip, $cidrs);
    }
}
