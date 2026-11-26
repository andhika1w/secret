<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dapat_diakses_tamu(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Masuk ke Akun Anda');
    }

    /**
     * @return array<string, array{0: Peran, 1: string, 2: string}>
     */
    public static function providerPeranDanDashboard(): array
    {
        return [
            'superadmin pembimbing' => [Peran::SuperadminPembimbing, 'dashboard.superadmin', 'Wewenang Superadmin'],
            'superadmin kaprodi' => [Peran::SuperadminKaprodi, 'dashboard.superadmin', 'Wewenang Superadmin'],
            'ketua' => [Peran::Ketua, 'dashboard.ketua', 'RUANG KERJA KETUA'],
            'bhp sekretaris' => [Peran::BhpSekretaris, 'dashboard.bhp', 'Sub-jabatan: Sekretaris'],
            'bhp bendahara' => [Peran::BhpBendahara, 'dashboard.bhp', 'Sub-jabatan: Bendahara'],
            'ketua divisi' => [Peran::KetuaDivisi, 'dashboard.ketua-divisi', 'Isolasi Per Divisi Aktif'],
            'anggota' => [Peran::Anggota, 'dashboard.anggota', 'Portal Anggota'],
        ];
    }

    #[DataProvider('providerPeranDanDashboard')]
    public function test_setiap_peran_diarahkan_ke_dashboard_masing_masing(
        Peran $peran,
        string $expectedRoute,
        string $expectedText,
    ): void {
        $divisi = Divisi::factory()->create();

        $user = User::factory()->create([
            'peran' => $peran,
            'jabatan' => $peran->label(),
            'divisi_id' => $divisi->id,
        ]);

        $response = $this->post(route('login.store'), [
            'identitas' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route($expectedRoute));
        $this->assertAuthenticatedAs($user);

        $dashboard = $this->get(route($expectedRoute));
        $dashboard->assertOk();
        $dashboard->assertSee($expectedText);
    }

    public function test_anggota_dapat_login_menggunakan_nim(): void
    {
        $user = User::factory()->create([
            'nim' => '2024990001',
            'peran' => Peran::Anggota,
        ]);

        $response = $this->post(route('login.store'), [
            'identitas' => '2024990001',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard.anggota'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_pengguna_tidak_dapat_mengakses_dashboard_peran_lain(): void
    {
        $anggota = User::factory()->create([
            'peran' => Peran::Anggota,
        ]);

        $this->actingAs($anggota)
            ->get(route('dashboard.superadmin'))
            ->assertForbidden();

        $this->actingAs($anggota)
            ->get(route('dashboard.ketua'))
            ->assertForbidden();

        $this->actingAs($anggota)
            ->get(route('dashboard.bhp'))
            ->assertForbidden();

        $this->actingAs($anggota)
            ->get(route('dashboard.ketua-divisi'))
            ->assertForbidden();
    }

    public function test_ketua_dan_superadmin_terpisah_kedudukannya(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $pembimbing = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);

        $this->actingAs($ketua)
            ->get(route('dashboard.superadmin'))
            ->assertForbidden();

        $this->actingAs($pembimbing)
            ->get(route('dashboard.ketua'))
            ->assertForbidden();

        $this->assertTrue(Peran::SuperadminPembimbing->bisaMenggantiKetua());
        $this->assertTrue(Peran::SuperadminKaprodi->bisaMenggantiKetua());
        $this->assertFalse(Peran::Ketua->bisaMenggantiKetua());
    }

    public function test_akun_nonaktif_ditolak_saat_login(): void
    {
        $user = User::factory()->create([
            'aktif' => false,
            'peran' => Peran::Anggota,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'identitas' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('identitas');
        $this->assertGuest();
    }

    public function test_rate_limiter_mengunci_per_identitas_akun_tanpa_memblokir_akun_lain_di_ip_sama(): void
    {
        $target = User::factory()->create(['email' => 'target@biro.ac.id']);
        $other = User::factory()->create(['email' => 'other@biro.ac.id']);

        RateLimiter::clear('login:target@biro.ac.id');
        RateLimiter::clear('login:other@biro.ac.id');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'identitas' => $target->email,
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('identitas');
        }

        // Percobaan ke-6 untuk akun target harus terblokir
        $blocked = $this->post(route('login.store'), [
            'identitas' => $target->email,
            'password' => 'password',
        ]);
        $blocked->assertSessionHasErrors('identitas');
        $this->assertGuest();

        // Akun lain di IP yang sama (simulasi Wi-Fi kampus NAT) tetap bisa masuk
        $allowed = $this->post(route('login.store'), [
            'identitas' => $other->email,
            'password' => 'password',
        ]);
        $allowed->assertRedirect(route('dashboard.anggota'));
        $this->assertAuthenticatedAs($other);
    }

    public function test_pengguna_dapat_keluar_dari_sesi(): void
    {
        $user = User::factory()->create(['peran' => Peran::Anggota]);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
