<?php

declare(strict_types=1);

namespace Tests\Feature\Profil;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilSayaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_saat_mengakses_profil(): void
    {
        $this->get(route('profil.edit'))->assertRedirect(route('login'));
        $this->put(route('profil.kontak.update'), [])->assertRedirect(route('login'));
        $this->put(route('profil.sandi.update'), [])->assertRedirect(route('login'));
    }

    public function test_anggota_dapat_melihat_halaman_profil_saya(): void
    {
        $anggota = User::factory()->create([
            'name' => 'Alya Rahmawati',
            'email' => 'alya.profil@biro.ac.id',
            'nim' => 'f11.2026.00213',
            'peran' => Peran::Anggota,
            'jabatan' => 'Anggota Publika',
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Nakula I No. 5',
        ]);

        $response = $this->actingAs($anggota)->get(route('profil.edit'));

        $response->assertOk();
        $response->assertSeeText('Alya Rahmawati');
        $response->assertSeeText('f11.2026.00213');
        $response->assertSeeText('Angkatan 2026');
        $response->assertSee('081234567890');
        $response->assertSee('Jl. Nakula I No. 5');
    }

    public function test_anggota_dapat_memperbarui_kontak_dan_alamat_tanpa_mengubah_atribut_resmi(): void
    {
        $anggota = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi.profil@biro.ac.id',
            'nim' => 'f11.2025.00110',
            'peran' => Peran::Anggota,
            'divisi_id' => null,
            'no_hp' => '081111111111',
            'alamat' => 'Alamat Lama',
        ]);

        $response = $this->actingAs($anggota)
            ->from(route('profil.edit'))
            ->put(route('profil.kontak.update'), [
                'no_hp' => '089876543210',
                'alamat' => 'Jl. Pemuda No. 120, Semarang',
                'name' => 'Nama Palsu',
                'email' => 'palsu@biro.ac.id',
                'nim' => 'f11.2020.99999',
                'peran' => Peran::SuperadminPembimbing->value,
                'divisi_id' => 99,
            ]);

        $response->assertRedirect(route('profil.edit'));
        $response->assertSessionHas('status');

        $anggota->refresh();

        $this->assertSame('089876543210', $anggota->no_hp);
        $this->assertSame('Jl. Pemuda No. 120, Semarang', $anggota->alamat);
        $this->assertSame('Budi Santoso', $anggota->name);
        $this->assertSame('budi.profil@biro.ac.id', $anggota->email);
        $this->assertSame('f11.2025.00110', $anggota->nim);
        $this->assertSame(Peran::Anggota, $anggota->peran);
        $this->assertNull($anggota->divisi_id);

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $anggota->id,
            'aksi' => 'profile_contact_updated',
            'modul' => 'profil',
        ]);
    }

    public function test_anggota_dapat_mengubah_kata_sandi_dengan_sandi_lama_yang_benar(): void
    {
        $anggota = User::factory()->create([
            'password' => Hash::make('SandiLama123'),
            'peran' => Peran::Anggota,
        ]);

        $response = $this->actingAs($anggota)
            ->from(route('profil.edit'))
            ->put(route('profil.sandi.update'), [
                'current_password' => 'SandiLama123',
                'password' => 'SandiBaru456',
                'password_confirmation' => 'SandiBaru456',
            ]);

        $response->assertRedirect(route('profil.edit'));
        $response->assertSessionHas('status');

        $anggota->refresh();
        $this->assertTrue(Hash::check('SandiBaru456', $anggota->password));

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $anggota->id,
            'aksi' => 'profile_password_updated',
            'modul' => 'profil',
        ]);
    }

    public function test_ubah_kata_sandi_gagal_jika_sandi_saat_ini_salah(): void
    {
        $anggota = User::factory()->create([
            'password' => Hash::make('SandiLama123'),
            'peran' => Peran::Anggota,
        ]);

        $response = $this->actingAs($anggota)
            ->from(route('profil.edit'))
            ->put(route('profil.sandi.update'), [
                'current_password' => 'SandiSalah999',
                'password' => 'SandiBaru456',
                'password_confirmation' => 'SandiBaru456',
            ]);

        $response->assertRedirect(route('profil.edit'));
        $response->assertSessionHasErrors(['current_password']);

        $anggota->refresh();
        $this->assertTrue(Hash::check('SandiLama123', $anggota->password));
    }
}
