<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\PengaturanSistem;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityHeadersAndProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_terpasang_pada_respons_dan_hsts_hanya_saat_https_produksi(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->assertHeader('Content-Security-Policy', "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
        $response->assertHeaderMissing('Strict-Transport-Security');

        // Simulasikan lingkungan production + HTTPS
        $envAsli = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $httpsResponse = $this->get('https://localhost/login');
            $httpsResponse->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } finally {
            $this->app['env'] = $envAsli;
        }
    }

    public function test_header_x_forwarded_for_palsu_ditolak_saat_tanpa_trusted_proxy_dan_akurat_di_balik_proxy_resmi(): void
    {
        $divisi = Divisi::query()->create(['kode' => 'RPL', 'nama' => 'Divisi RPL', 'aktif' => true]);
        $ketua = User::factory()->create(['peran' => Peran::Ketua, 'jabatan' => 'Ketua']);
        $anggota = User::factory()->create([
            'divisi_id' => $divisi->id,
            'peran' => Peran::Anggota,
            'jabatan' => 'Anggota',
        ]);

        PengaturanSistem::query()->updateOrCreate(['kunci' => 'absensi_wajib_wifi_kampus'], ['nilai' => '1']);
        PengaturanSistem::query()->updateOrCreate(['kunci' => 'daftar_cidr_wifi_kampus'], ['nilai' => '10.20.30.0/24']);

        $sesi = SesiAbsensi::query()->create([
            'divisi_id' => $divisi->id,
            'dibuka_oleh' => $ketua->id,
            'nama_pembuka_snapshot' => $ketua->name,
            'judul_sesi' => 'Rapat Evaluasi Mingguan',
            'waktu_buka' => now()->subMinutes(15),
            'waktu_tutup' => now()->addHour(),
            'wajib_wifi_kampus' => true,
            'aktif' => true,
        ]);

        // 1. Default tanpa reverse proxy ([]): klien luar kampus (203.0.113.55) memalsukan X-Forwarded-For -> DITOLAK
        config(['trustedproxy.proxies' => []]);

        $spoofed = $this->actingAs($anggota)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
            ->withHeaders(['X-Forwarded-For' => '10.20.30.40'])
            ->post(route('absensi.hadir', $sesi));

        $spoofed->assertSessionHasErrors('presensi');
        $this->assertDatabaseCount('absensi', 0);

        // 2. Dengan proxy resmi (127.0.0.1): koneksi langsung dari IP asing (203.0.113.55) tetap DITOLAK
        config(['trustedproxy.proxies' => ['127.0.0.1']]);

        $bypassAttempt = $this->actingAs($anggota)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
            ->withHeaders(['X-Forwarded-For' => '10.20.30.40'])
            ->post(route('absensi.hadir', $sesi));

        $bypassAttempt->assertSessionHasErrors('presensi');
        $this->assertDatabaseCount('absensi', 0);

        // 3. Koneksi sah melalui Nginx lokal (127.0.0.1) meneruskan IP Wi-Fi kampus (10.20.30.40) -> LOLOS
        $legitProxy = $this->actingAs($anggota)
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders([
                'X-Forwarded-For' => '10.20.30.40',
                'X-Forwarded-Host' => 'evil-attacker.example.com',
            ])
            ->post(route('absensi.hadir', $sesi));

        $legitProxy->assertSessionHasNoErrors();
        $this->assertDatabaseHas('absensi', [
            'sesi_absensi_id' => $sesi->id,
            'user_id' => $anggota->id,
            'alamat_ip' => '10.20.30.40',
            'terverifikasi_wifi_kampus' => true,
        ]);

        // Pastikan X-Forwarded-Host diabaikan sehingga redirect tidak dibajak ke evil-attacker.example.com
        $lokasiRedirect = (string) $legitProxy->headers->get('Location');
        $this->assertStringNotContainsString('evil-attacker.example.com', $lokasiRedirect);
    }

    public function test_force_https_mengubah_skema_url_saat_diaktifkan(): void
    {
        URL::forceScheme('https');

        try {
            $this->assertStringStartsWith('https://', route('login'));
        } finally {
            URL::forceScheme(null);
        }
    }
}
