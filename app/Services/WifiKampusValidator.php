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

        return $this->parseDaftarCidr($mentah);
    }

    /**
     * Memecah teks daftar IP/CIDR (dipisah koma, titik koma, atau spasi/baris baru).
     *
     * @return list<string>
     */
    public function parseDaftarCidr(string $mentah): array
    {
        $bersih = trim($mentah);

        if ($bersih === '') {
            return [];
        }

        $items = preg_split('/[\s,;]+/', $bersih) ?: [];

        return array_values(array_unique(array_filter(
            array_map('trim', $items),
            static fn (string $v): bool => $v !== '',
        )));
    }

    /**
     * Mengembalikan daftar entri IP atau CIDR yang tidak valid formatnya.
     *
     * @return list<string>
     */
    public function cariCidrTidakValid(string $mentah): array
    {
        $tidakValid = [];

        foreach ($this->parseDaftarCidr($mentah) as $entri) {
            if (! $this->apakahCidrAtauIpValid($entri)) {
                $tidakValid[] = $entri;
            }
        }

        return $tidakValid;
    }

    /**
     * Mengonversi IP tunggal menjadi notasi CIDR /32 (IPv4) atau /128 (IPv6).
     */
    public function formatSebagaiCidr(?string $ip): ?string
    {
        if ($ip === null || trim($ip) === '') {
            return null;
        }

        $ip = trim($ip);

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $ip.'/32';
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return $ip.'/128';
        }

        return null;
    }

    private function apakahCidrAtauIpValid(string $entri): bool
    {
        if (! str_contains($entri, '/')) {
            return filter_var($entri, FILTER_VALIDATE_IP) !== false;
        }

        $bagian = explode('/', $entri);
        if (count($bagian) !== 2) {
            return false;
        }

        [$ip, $prefix] = $bagian;
        if ($prefix === '' || ! ctype_digit($prefix)) {
            return false;
        }

        $mask = (int) $prefix;

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $mask >= 0 && $mask <= 32;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return $mask >= 0 && $mask <= 128;
        }

        return false;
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
