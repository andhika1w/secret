<?php

declare(strict_types=1);

namespace Tests\Feature\AnggotaDivisi;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\Persetujuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnggotaDivisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_dan_ketua_dapat_crud_divisi_dan_tolak_hapus_divisi_berpenghuni(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);

        $this->actingAs($ketua)->post(route('anggota-divisi.divisi.store'), [
            'kode' => 'HUMAS',
            'nama' => 'Hubungan Masyarakat',
            'deskripsi' => 'Relasi eksternal.',
            'aktif' => '1',
        ])->assertSessionHasNoErrors();

        $divisi = Divisi::query()->where('kode', 'HUMAS')->firstOrFail();

        $this->actingAs($ketua)->put(route('anggota-divisi.divisi.update', $divisi), [
            'kode' => 'HUMAS',
            'nama' => 'Humas & Kemitraan',
            'deskripsi' => 'Relasi eksternal & media.',
            'aktif' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('divisi', [
            'id' => $divisi->id,
            'nama' => 'Humas & Kemitraan',
        ]);

        // Tambah anggota ke divisi, lalu pastikan hapus divisi ditolak
        User::factory()->create([
            'peran' => Peran::Anggota,
            'divisi_id' => $divisi->id,
        ]);

        $this->actingAs($ketua)
            ->delete(route('anggota-divisi.divisi.destroy', $divisi))
            ->assertSessionHasErrors('divisi');

        // Kosongkan divisi lalu hapus lewat Superadmin
        User::query()->where('divisi_id', $divisi->id)->update(['divisi_id' => null]);

        $superadmin = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);

        $this->actingAs($superadmin)
            ->delete(route('anggota-divisi.divisi.destroy', $divisi))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('divisi', ['id' => $divisi->id]);
    }

    public function test_superadmin_dan_ketua_dapat_menambah_dan_mengubah_anggota(): void
    {
        $divisi = Divisi::factory()->create(['kode' => 'RITEK', 'nama' => 'Ritek']);
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);

        $this->actingAs($ketua)->post(route('anggota-divisi.anggota.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@biro.ac.id',
            'nim' => '2024010099',
            'password' => 'password123',
            'peran' => Peran::Anggota->value,
            'divisi_id' => $divisi->id,
            'aktif' => '1',
        ])->assertSessionHasNoErrors();

        $anggota = User::query()->where('email', 'budi@biro.ac.id')->firstOrFail();

        $this->actingAs($ketua)->put(route('anggota-divisi.anggota.update', $anggota), [
            'name' => 'Budi Santoso Updated',
            'email' => 'budi@biro.ac.id',
            'nim' => '2024010099',
            'peran' => Peran::KetuaDivisi->value,
            'divisi_id' => $divisi->id,
            'jabatan' => 'Ketua Divisi Ritek',
            'aktif' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $anggota->id,
            'name' => 'Budi Santoso Updated',
            'peran' => Peran::KetuaDivisi->value,
        ]);
    }

    public function test_ketua_hapus_anggota_butuh_persetujuan_superadmin_dan_dapat_disetujui(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $superadmin = User::factory()->create(['peran' => Peran::SuperadminKaprodi]);
        $anggota = User::factory()->create(['peran' => Peran::Anggota, 'name' => 'Target Hapus']);

        // Ketua mengajukan hapus: akun masih tetap ada dan status persetujuan = menunggu
        $this->actingAs($ketua)->delete(route('anggota-divisi.anggota.destroy', $anggota), [
            'alasan_hapus' => 'Sudah mengundurkan diri',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $anggota->id]);
        $persetujuan = Persetujuan::query()
            ->where('persetujuanable_type', User::class)
            ->where('persetujuanable_id', $anggota->id)
            ->where('tahap', 'hapus_anggota')
            ->firstOrFail();

        $this->assertSame('menunggu', $persetujuan->keputusan);

        // Ketua tidak bisa menyetujui pengajuannya sendiri
        $this->actingAs($ketua)
            ->post(route('anggota-divisi.hapus.setujui', $persetujuan))
            ->assertForbidden();

        // Superadmin menyetujui: akun terhapus permanen dan persetujuan = disetujui
        $this->actingAs($superadmin)
            ->post(route('anggota-divisi.hapus.setujui', $persetujuan))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $anggota->id]);
        $this->assertDatabaseHas('persetujuan', [
            'id' => $persetujuan->id,
            'keputusan' => 'disetujui',
            'penyetuju_id' => $superadmin->id,
        ]);
    }

    public function test_superadmin_dapat_menolak_permintaan_hapus_dan_menghapus_langsung(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $superadmin = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);
        $anggotaA = User::factory()->create(['peran' => Peran::Anggota]);
        $anggotaB = User::factory()->create(['peran' => Peran::Anggota]);

        $this->actingAs($ketua)->delete(route('anggota-divisi.anggota.destroy', $anggotaA));

        $persetujuan = Persetujuan::query()
            ->where('persetujuanable_type', User::class)
            ->where('persetujuanable_id', $anggotaA->id)
            ->firstOrFail();

        $this->actingAs($superadmin)
            ->post(route('anggota-divisi.hapus.tolak', $persetujuan))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['id' => $anggotaA->id]);
        $this->assertDatabaseHas('persetujuan', [
            'id' => $persetujuan->id,
            'keputusan' => 'ditolak',
        ]);

        // Superadmin menghapus langsung anggotaB tanpa persetujuan tertunda
        $this->actingAs($superadmin)
            ->delete(route('anggota-divisi.anggota.destroy', $anggotaB))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $anggotaB->id]);
    }

    public function test_section_pantau_seluruh_divisi_hanya_tampil_untuk_ketua_dan_superadmin(): void
    {
        $divisiHrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $divisiPublika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);

        $superadmin = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $bhp = User::factory()->create(['peran' => Peran::BhpSekretaris]);
        $ketuaDivisiHrp = User::factory()->create([
            'peran' => Peran::KetuaDivisi,
            'divisi_id' => $divisiHrp->id,
        ]);
        $anggotaHrp = User::factory()->create([
            'name' => 'Anggota HRP Satu',
            'peran' => Peran::Anggota,
            'divisi_id' => $divisiHrp->id,
        ]);

        $this->actingAs($superadmin)
            ->get(route('anggota-divisi.index'))
            ->assertOk()
            ->assertSeeText('Pantau Seluruh Divisi')
            ->assertSeeText('Data Anggota & Pengurus');

        $this->actingAs($ketua)
            ->get(route('anggota-divisi.index'))
            ->assertOk()
            ->assertSeeText('Pantau Seluruh Divisi')
            ->assertSeeText('Data Anggota & Pengurus');

        $this->actingAs($bhp)
            ->get(route('anggota-divisi.index'))
            ->assertOk()
            ->assertDontSeeText('Pantau Seluruh Divisi')
            ->assertSeeText('Data Anggota & Pengurus');

        $this->actingAs($ketuaDivisiHrp)
            ->get(route('anggota-divisi.index'))
            ->assertOk()
            ->assertDontSeeText('Pantau Seluruh Divisi')
            ->assertDontSeeText('Data Anggota & Pengurus')
            ->assertSeeText('Daftar Anggota')
            ->assertDontSeeText('Pilih Divisi Terlebih Dahulu')
            ->assertSeeText($anggotaHrp->name);

        $this->actingAs($ketuaDivisiHrp)
            ->get(route('anggota-divisi.index', ['divisi_id' => $divisiPublika->id]))
            ->assertForbidden();
    }
}
