<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\Persetujuan;
use App\Models\Proker;
use App\Models\SesiAbsensi;
use App\Models\User;
use App\Services\ExcelExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_persetujuan_hapus_menolak_tipe_non_user_dan_akun_superadmin(): void
    {
        $superadmin = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);
        $superadminTarget = User::factory()->create(['peran' => Peran::SuperadminKaprodi]);

        $persetujuanSalahTipe = Persetujuan::query()->create([
            'persetujuanable_type' => Proker::class,
            'persetujuanable_id' => $superadminTarget->id,
            'putaran' => 1,
            'tahap' => 'hapus_anggota',
            'urutan' => 1,
            'keputusan' => 'menunggu',
        ]);

        $this->actingAs($superadmin)
            ->post(route('anggota-divisi.hapus.setujui', $persetujuanSalahTipe))
            ->assertNotFound();

        $this->assertDatabaseHas('users', ['id' => $superadminTarget->id]);

        $persetujuanSuperadmin = Persetujuan::query()->create([
            'persetujuanable_type' => User::class,
            'persetujuanable_id' => $superadminTarget->id,
            'putaran' => 1,
            'tahap' => 'hapus_anggota',
            'urutan' => 1,
            'keputusan' => 'menunggu',
        ]);

        $this->actingAs($superadmin)
            ->post(route('anggota-divisi.hapus.setujui', $persetujuanSuperadmin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $superadminTarget->id]);
    }

    public function test_ketua_divisi_tanpa_divisi_tidak_membocorkan_akun_pimpinan_di_rekap_dan_anggota(): void
    {
        $ketua = User::factory()->create(['name' => 'Ketua Rahasia Inti', 'peran' => Peran::Ketua, 'divisi_id' => null]);
        $bhp = User::factory()->create(['name' => 'Sekretaris Inti', 'peran' => Peran::BhpSekretaris, 'divisi_id' => null]);
        $kadivTanpaDivisi = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => null]);

        $sesiGlobal = SesiAbsensi::query()->create([
            'divisi_id' => null,
            'dibuka_oleh' => $ketua->id,
            'nama_pembuka_snapshot' => $ketua->name,
            'judul_sesi' => 'Rapat Global',
            'waktu_buka' => now()->subHour(),
            'waktu_tutup' => now()->addHour(),
            'wajib_wifi_kampus' => false,
            'aktif' => true,
        ]);

        $this->actingAs($kadivTanpaDivisi)
            ->get(route('absensi.sesi.show', $sesiGlobal))
            ->assertForbidden();

        $this->actingAs($kadivTanpaDivisi)
            ->get(route('absensi.sesi.cetak', $sesiGlobal))
            ->assertForbidden();

        $this->actingAs($kadivTanpaDivisi)
            ->get(route('anggota-divisi.index'))
            ->assertOk()
            ->assertDontSeeText($ketua->name)
            ->assertDontSeeText($bhp->name);

        $this->actingAs($kadivTanpaDivisi)
            ->get(route('anggota-divisi.index', ['divisi_id' => 'inti']))
            ->assertForbidden();
    }

    public function test_anggota_tanpa_divisi_tidak_bisa_absen_di_sesi_khusus_divisi(): void
    {
        $divisi = Divisi::factory()->create(['kode' => 'RPL', 'nama' => 'RPL']);
        $ketua = User::factory()->create(['peran' => Peran::Ketua, 'divisi_id' => null]);
        $anggotaTanpaDivisi = User::factory()->create(['peran' => Peran::Anggota, 'divisi_id' => null]);

        $sesiDivisi = SesiAbsensi::query()->create([
            'divisi_id' => $divisi->id,
            'dibuka_oleh' => $ketua->id,
            'nama_pembuka_snapshot' => $ketua->name,
            'judul_sesi' => 'Rapat Internal RPL',
            'waktu_buka' => now()->subMinutes(10),
            'waktu_tutup' => now()->addHour(),
            'wajib_wifi_kampus' => false,
            'aktif' => true,
        ]);

        $this->actingAs($anggotaTanpaDivisi)
            ->post(route('absensi.hadir', $sesiDivisi))
            ->assertForbidden();

        // Pimpinan lintas divisi tetap dapat hadir pada sesi divisi
        $this->actingAs($ketua)
            ->post(route('absensi.hadir', $sesiDivisi))
            ->assertSessionHasNoErrors();
    }

    public function test_catat_manual_menolak_peserta_dari_divisi_lain(): void
    {
        $divisiA = Divisi::factory()->create(['kode' => 'DIVA', 'nama' => 'Divisi A']);
        $divisiB = Divisi::factory()->create(['kode' => 'DIVB', 'nama' => 'Divisi B']);
        $sekretaris = User::factory()->create(['peran' => Peran::BhpSekretaris, 'divisi_id' => null]);
        $anggotaB = User::factory()->create(['peran' => Peran::Anggota, 'divisi_id' => $divisiB->id]);

        $sesiA = SesiAbsensi::query()->create([
            'divisi_id' => $divisiA->id,
            'dibuka_oleh' => $sekretaris->id,
            'nama_pembuka_snapshot' => $sekretaris->name,
            'judul_sesi' => 'Rapat Divisi A',
            'waktu_buka' => now()->subMinutes(10),
            'waktu_tutup' => now()->addHour(),
            'wajib_wifi_kampus' => false,
            'aktif' => true,
        ]);

        $this->actingAs($sekretaris)
            ->post(route('absensi.manual', $sesiA), [
                'user_id' => $anggotaB->id,
                'status' => 'hadir',
            ])
            ->assertForbidden();
    }

    public function test_proposal_proker_tidak_menggunakan_ekstensi_berbahaya_dari_klien(): void
    {
        Storage::fake('local');

        $divisi = Divisi::factory()->create(['kode' => 'TI', 'nama' => 'Teknologi']);
        $kadiv = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $divisi->id]);

        $pdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
        $filePalsu = UploadedFile::fake()->createWithContent('proposal.pdf.php', $pdfBytes);

        // Laravel mimes memeriksa magic byte; bila diterima, ekstensi tersimpan wajib aman (.pdf) bukan .php.
        $this->actingAs($kadiv)->post(route('proker.store'), [
            'judul' => 'Uji Keamanan Proposal',
            'periode' => '2026/2027',
            'deskripsi' => 'Deskripsi pengujian keamanan unggah berkas.',
            'anggaran_rencana' => 100000,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'berkas_proposal' => [$filePalsu],
        ]);

        $proker = Proker::query()->where('judul', 'Uji Keamanan Proposal')->first();
        if ($proker !== null) {
            $namaTersimpan = $proker->lampiran_proposal[0]['nama'] ?? '';
            $this->assertStringEndsNotWith('.php', strtolower($namaTersimpan));
            $this->assertStringEndsWith('.pdf', strtolower($namaTersimpan));
        } else {
            // Ditolak oleh validasi mimes juga aman.
            $this->assertTrue(true);
        }
    }

    public function test_alasan_hapus_dibatasi_maksimal_500_karakter(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $anggota = User::factory()->create(['peran' => Peran::Anggota]);

        $this->actingAs($ketua)
            ->delete(route('anggota-divisi.anggota.destroy', $anggota), [
                'alasan_hapus' => str_repeat('a', 501),
            ])
            ->assertSessionHasErrors('alasan_hapus');
    }

    public function test_ganti_sandi_merotasi_remember_token(): void
    {
        $anggota = User::factory()->create([
            'password' => Hash::make('SandiLama123'),
            'remember_token' => 'token-lama-123456',
            'peran' => Peran::Anggota,
        ]);

        $this->actingAs($anggota)
            ->put(route('profil.sandi.update'), [
                'current_password' => 'SandiLama123',
                'password' => 'SandiBaru456',
                'password_confirmation' => 'SandiBaru456',
            ])
            ->assertSessionHasNoErrors();

        $anggota->refresh();
        $this->assertNotSame('token-lama-123456', $anggota->remember_token);
        $this->assertNotEmpty($anggota->remember_token);
    }

    public function test_excel_exporter_membersihkan_nama_berkas_content_disposition(): void
    {
        $exporter = new ExcelExporter;
        $response = $exporter->downloadReport("../../evil\"\r\nInjected: yes", [
            'columns' => [['header' => 'No', 'width' => 6, 'align' => 'center']],
            'rows' => [[1]],
        ]);

        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringNotContainsString("\r", $disposition);
        $this->assertStringNotContainsString("\n", $disposition);
        $this->assertStringNotContainsString('..', $disposition);
        $this->assertStringEndsWith('.xlsx"', $disposition);
    }

    public function test_login_tidak_membocorkan_status_nonaktif_jika_sandi_salah(): void
    {
        $user = User::factory()->create([
            'email' => 'nonaktif@biro.ac.id',
            'password' => Hash::make('SandiBenar123'),
            'aktif' => false,
            'peran' => Peran::Anggota,
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'identitas' => 'NONAKTIF@BIRO.AC.ID',
            'password' => 'SandiSalah999',
        ]);

        $response->assertSessionHasErrors('identitas');
        $errors = session('errors')->get('identitas');
        $this->assertSame('Email/NIM atau kata sandi tidak sesuai.', $errors[0]);
    }
}
