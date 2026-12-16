<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Konfigurasi Reverse Proxy Terpercaya (Trusted Proxies)
|--------------------------------------------------------------------------
|
| Menentukan daftar alamat IP atau rentang CIDR milik reverse proxy / load
| balancer (mis. Nginx lokal `127.0.0.1,::1` atau CIDR resmi Cloudflare)
| yang diizinkan meneruskan IP asli pengunjung melalui `X-Forwarded-For`
| dan skema HTTPS melalui `X-Forwarded-Proto`.
|
| PENTING UNTUK PRESENSI WI-FI KAMPUS:
| - Biarkan kosong (`[]`) bila aplikasi diakses langsung tanpa reverse proxy,
|   agar header `X-Forwarded-For` palsu dari klien selalu diabaikan.
| - Hindari nilai `*` kecuali port aplikasi sudah dikunci di tingkat firewall
|   hanya untuk menerima koneksi dari Load Balancer/Cloudflare.
|
*/

$rawProxies = trim((string) env('TRUSTED_PROXIES', ''));

if ($rawProxies === '') {
    $parsedProxies = [];
} elseif ($rawProxies === '*' || $rawProxies === '**') {
    $parsedProxies = '*';
} else {
    $items = preg_split('/[\s,;]+/', $rawProxies) ?: [];
    $parsedProxies = array_values(array_filter(
        array_map('trim', $items),
        static fn (string $ip): bool => $ip !== '',
    ));
}

return [
    'proxies' => $parsedProxies,
];
