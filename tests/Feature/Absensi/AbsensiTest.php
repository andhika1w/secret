<?php

declare(strict_types=1);

namespace Tests\Feature\Absensi;

use App\Enums\Peran;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\PengaturanSistem;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AbsensiTest extends TestCase
{
    use RefreshDatabase;

    private function buatSesiAktif(?int $divisiId = null, bool $wajibWifi = false, ?string $token = null): SesiAbsensi
    {
        $sekretaris = User::factory()->create([
            'peran' => Peran::BhpSekretaris,
            'jabatan' => 'Sekretaris Umum',
        ]);

        $agenda = Agenda::query()->create([
            'divisi_id' => $divisiId,
            'dibuat_oleh' => $sekretaris->id,
            'nama_pembuat_snapshot' => $sekretaris->name,
            'judul' => 'Rapat Pleno Kepengurusan',
            'lokasi' => 'Ruang Sekretariat Biro TI',
            'waktu_mulai' => now()->subMinutes(30),
            'waktu_selesai' => now()->addHours(2),
            'perlu_pendaftaran' => false,
            'status' => 'disetujui',
        ]);

        return SesiAbsensi::query()->create([
            'agenda_id' => $agenda->id,
            'dibuka_oleh' => $sekretaris->id,
            'nama_pembuka_snapshot' => $sekretaris->name,
            'judul_sesi' => 'Sesi Kehadiran Utama',
            'waktu_buka' => now()->subMinutes(15),
            'waktu_tutup' => now()->addHours(2),
            'wajib_wifi_kampus' => $wajibWifi,
            'kode_token' => $token,
            'aktif' => true,
        ]);
    }

    /**
     * @return array<string, array{0: Peran}>
     */
    public static function providerPeranWajibAbsen(): array
    {
        return [
            'ketua' => [Peran::Ketua],
            'bhp sekretaris' => [Peran::BhpSekretaris],
            'bhp bendahara' => [Peran::BhpBendahara],
            'ketua divisi' => [Peran::KetuaDivisi],
            'anggota' => [Peran::Anggota],
        ];
    }

    #[DataProvider('providerPeranWajibAbsen')]
    public function test_semua_peran_kecuali_superadmin_dapat_mengisi_presensi(Peran $peran): void
    {
        $divisi = Divisi::factory()->create();
        $sesi = $this->buatSesiAktif();

        $user = User::factory()->create([
            'peran' => $peran,
            'divisi_id' => in_array($peran, [Peran::KetuaDivisi, Peran::Anggota], true) ? $divisi->id : null,
        ]);

        $response = $this->actingAs($user)->post(route('absensi.hadir', $sesi));

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('absensi', [
            'sesi_absensi_id' => $sesi->id,
            'user_id' => $user->id,
            'status' => 'hadir',
            'metode' => 'mandiri',
        ]);
    }

    public function test_superadmin_pembimbing_dan_kaprodi_dikecualikan_dari_pengisian_presensi(): void
    {
        $sesi = $this->buatSesiAktif();

        $pembimbing = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);
        $kaprodi = User::factory()->create(['peran' => Peran::SuperadminKaprodi]);
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);

        $this->actingAs($pembimbing)
            ->post(route('absensi.hadir', $sesi))
            ->assertForbidden();

        $this->actingAs($kaprodi)
            ->post(route('absensi.hadir', $sesi))
            ->assertForbidden();

        // Pada halaman rekap, Superadmin tidak dihitung dalam daftar peserta wajib presensi
        $rekap = $this->actingAs($pembimbing)->get(route('absensi.sesi.show', $sesi));
        $rekap->assertOk();
        $rekap->assertSee($ketua->name);
        $rekap->assertDontSeeText($kaprodi->email);
    }

    public function test_presensi_ganda_dan_di_luar_jam_ditolak(): void
    {
        $sesi = $this->buatSesiAktif();
        $anggota = User::factory()->create(['peran' => Peran::Anggota]);

        $this->actingAs($anggota)->post(route('absensi.hadir', $sesi))->assertSessionHasNoErrors();
        $this->actingAs($anggota)->post(route('absensi.hadir', $sesi))->assertSessionHasErrors('presensi');

        $sesiTutup = $this->buatSesiAktif();
        $sesiTutup->update([
            'waktu_buka' => now()->subHours(3),
            'waktu_tutup' => now()->subHour(),
        ]);

        $this->actingAs($anggota)->post(route('absensi.hadir', $sesiTutup))->assertSessionHasErrors('presensi');
    }

    public function test_validasi_wifi_kampus_memblokir_ip_luar_saat_aktif(): void
    {
        PengaturanSistem::query()->create([
            'kunci' => 'daftar_cidr_wifi_kampus',
            'nilai' => '103.18.24.0/24',
        ]);

        $sesi = $this->buatSesiAktif(wajibWifi: true);
        $anggota = User::factory()->create(['peran' => Peran::Anggota]);

        $this->actingAs($anggota)
            ->withServerVariables(['REMOTE_ADDR' => '180.240.10.5'])
            ->post(route('absensi.hadir', $sesi))
            ->assertSessionHasErrors('presensi');

        $this->actingAs($anggota)
            ->withServerVariables(['REMOTE_ADDR' => '103.18.24.42'])
            ->post(route('absensi.hadir', $sesi))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('absensi', [
            'sesi_absensi_id' => $sesi->id,
            'user_id' => $anggota->id,
            'terverifikasi_wifi_kampus' => true,
        ]);
    }

    public function test_isolasi_rekap_ketua_divisi_hanya_melihat_divisinya_sendiri(): void
    {
        $ritek = Divisi::factory()->create(['kode' => 'RITEK', 'nama' => 'Ritek']);
        $publika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);

        $kadivRitek = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $ritek->id]);
        $anggotaRitek = User::factory()->create(['name' => 'Anggota Ritek Satu', 'peran' => Peran::Anggota, 'divisi_id' => $ritek->id]);
        $anggotaPublika = User::factory()->create(['name' => 'Anggota Publika Dua', 'peran' => Peran::Anggota, 'divisi_id' => $publika->id]);

        $sesiGlobal = $this->buatSesiAktif();

        $rekap = $this->actingAs($kadivRitek)->get(route('absensi.sesi.show', $sesiGlobal));
        $rekap->assertOk();
        $rekap->assertSee('Anggota Ritek Satu');
        $rekap->assertDontSee('Anggota Publika Dua');

        $sesiPublika = $this->buatSesiAktif(divisiId: $publika->id);
        $this->actingAs($kadivRitek)->get(route('absensi.sesi.show', $sesiPublika))->assertForbidden();
    }

    public function test_buka_sesi_presensi_mandiri_tanpa_membuat_agenda_baru_dan_bisa_diisi(): void
    {
        $sekretaris = User::factory()->create([
            'peran' => Peran::BhpSekretaris,
            'jabatan' => 'Sekretaris Umum',
        ]);
        $anggota = User::factory()->create(['peran' => Peran::Anggota]);

        $response = $this->actingAs($sekretaris)->post(route('absensi.sesi.store'), [
            'mode_sesi' => 'mandiri',
            'judul_sesi' => 'Presensi Piket Sekretariat',
            'lokasi' => 'Ruang Sekretariat',
            'waktu_buka' => now()->subMinutes(10)->format('Y-m-d\TH:i'),
            'waktu_tutup' => now()->addHours(2)->format('Y-m-d\TH:i'),
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('agenda', 0);

        $sesi = SesiAbsensi::query()->where('judul_sesi', 'Presensi Piket Sekretariat')->firstOrFail();
        $this->assertNull($sesi->agenda_id);

        $this->actingAs($anggota)->post(route('absensi.hadir', $sesi))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('absensi', [
            'sesi_absensi_id' => $sesi->id,
            'user_id' => $anggota->id,
            'status' => 'hadir',
        ]);

        $this->actingAs($sekretaris)
            ->get(route('absensi.sesi.show', $sesi))
            ->assertOk()
            ->assertSeeText('Presensi Piket Sekretariat')
            ->assertSeeText($anggota->name);
    }

    public function test_ekspor_csv_dan_cetak_rekap_presensi_dan_anggota_mematuhi_isolasi_divisi(): void
    {
        $hrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $publika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);

        $sekretaris = User::factory()->create(['peran' => Peran::BhpSekretaris]);
        $kadivHrp = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $hrp->id]);
        $anggotaHrp = User::factory()->create(['name' => 'Peserta HRP Ekspor', 'peran' => Peran::Anggota, 'divisi_id' => $hrp->id]);
        $anggotaPublika = User::factory()->create(['name' => 'Peserta Publika Ekspor', 'peran' => Peran::Anggota, 'divisi_id' => $publika->id]);

        $sesiPublik = SesiAbsensi::query()->create([
            'divisi_id' => null,
            'dibuka_oleh' => $sekretaris->id,
            'nama_pembuka_snapshot' => $sekretaris->name,
            'judul_sesi' => 'Rapat Pleno Ekspor',
            'waktu_buka' => now()->subHour(),
            'waktu_tutup' => now()->addHour(),
            'wajib_wifi_kampus' => false,
            'aktif' => true,
        ]);

        // Anggota ditolak mengekspor/mencetak rekap presensi & data anggota
        $this->actingAs($anggotaHrp)
            ->get(route('absensi.sesi.ekspor', $sesiPublik))
            ->assertForbidden();

        $this->actingAs($anggotaHrp)
            ->get(route('absensi.sesi.cetak', $sesiPublik))
            ->assertForbidden();

        $this->actingAs($anggotaHrp)
            ->get(route('anggota-divisi.ekspor'))
            ->assertForbidden();

        // Ketua Divisi HRP hanya menerima anggota HRP saat ekspor sesi global & halaman cetak
        $resExcelKadiv = $this->actingAs($kadivHrp)
            ->get(route('absensi.sesi.ekspor', $sesiPublik))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheetPresensi = $this->extractZipEntry($resExcelKadiv->streamedContent(), 'xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('Peserta HRP Ekspor', $sheetPresensi);
        $this->assertStringNotContainsString('Peserta Publika Ekspor', $sheetPresensi);

        $this->actingAs($kadivHrp)
            ->get(route('absensi.sesi.cetak', $sesiPublik))
            ->assertOk()
            ->assertSeeText('Peserta HRP Ekspor')
            ->assertDontSeeText('Peserta Publika Ekspor');

        // Ekspor anggota divisi: Ketua Divisi HRP ditolak meminta divisi Publika
        $this->actingAs($kadivHrp)
            ->get(route('anggota-divisi.ekspor', ['divisi_id' => $publika->id]))
            ->assertForbidden();

        $resAnggotaExcel = $this->actingAs($kadivHrp)
            ->get(route('anggota-divisi.ekspor'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $sheetAnggota = $this->extractZipEntry($resAnggotaExcel->streamedContent(), 'xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('Peserta HRP Ekspor', $sheetAnggota);
        $this->assertStringNotContainsString('Peserta Publika Ekspor', $sheetAnggota);
    }

    public function test_pengaturan_wifi_memvalidasi_format_cidr_dan_menampilkan_ip_saat_ini(): void
    {
        $sekretaris = User::factory()->create([
            'peran' => Peran::BhpSekretaris,
            'jabatan' => 'Sekretaris Umum',
        ]);

        // Halaman presensi menampilkan IP saat ini & tombol Masukkan IP Saat Ini
        $this->actingAs($sekretaris)
            ->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get(route('absensi.index'))
            ->assertOk()
            ->assertSee('127.0.0.1/32')
            ->assertSee('Masukkan IP Saat Ini');

        // Format CIDR tidak valid ditolak
        $this->actingAs($sekretaris)
            ->patch(route('absensi.wifi.update'), [
                'wajib_wifi' => '1',
                'daftar_cidr' => '103.18.24.0/24, bukan-ip, 192.168.1.1/99',
            ])
            ->assertSessionHasErrors('daftar_cidr');

        // Format IP/CIDR valid disimpan rapi
        $this->actingAs($sekretaris)
            ->patch(route('absensi.wifi.update'), [
                'wajib_wifi' => '1',
                'daftar_cidr' => "127.0.0.1/32\n103.18.24.0/24",
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('1', PengaturanSistem::nilai('absensi_wajib_wifi_kampus'));
        $this->assertSame('127.0.0.1/32, 103.18.24.0/24', PengaturanSistem::nilai('daftar_cidr_wifi_kampus'));
    }

    private function extractZipEntry(string $zipBinary, string $entryPath): string
    {
        $offset = 0;
        $length = strlen($zipBinary);

        while ($offset + 30 <= $length) {
            $header = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vcomp/Vuncomp/vnameLen/vextraLen', substr($zipBinary, $offset, 30));
            if ($header === false || $header['sig'] !== 0x04034B50) {
                break;
            }

            $name = substr($zipBinary, $offset + 30, $header['nameLen']);
            $dataStart = $offset + 30 + $header['nameLen'] + $header['extraLen'];
            $compressed = substr($zipBinary, $dataStart, $header['comp']);

            if ($name === $entryPath) {
                if ($header['method'] === 8) {
                    $inflated = gzinflate($compressed);

                    return $inflated !== false ? $inflated : '';
                }

                return $compressed;
            }

            $offset = $dataStart + $header['comp'];
        }

        return '';
    }
}
