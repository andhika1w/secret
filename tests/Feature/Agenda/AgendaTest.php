<?php

declare(strict_types=1);

namespace Tests\Feature\Agenda;

use App\Enums\Peran;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_isolasi_visibilitas_agenda_per_divisi_dan_agenda_yang_men_tag_anggota(): void
    {
        $hrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $publika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);

        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $anggotaHrp = User::factory()->create(['name' => 'Anggota HRP Ditag', 'peran' => Peran::Anggota, 'divisi_id' => $hrp->id]);
        $kadivHrp = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $hrp->id]);

        Agenda::query()->create([
            'divisi_id' => null,
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Rapat Pleno Biro TI',
            'jenis' => 'rapat',
            'lokasi' => 'Aula Utama',
            'waktu_mulai' => now()->startOfMonth()->addDays(2)->setTime(9, 0),
            'waktu_selesai' => now()->startOfMonth()->addDays(2)->setTime(11, 0),
            'perlu_pendaftaran' => false,
            'status' => 'disetujui',
        ]);

        Agenda::query()->create([
            'divisi_id' => $hrp->id,
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Pelatihan Kader HRP',
            'jenis' => 'pelatihan',
            'lokasi' => 'Lab A',
            'waktu_mulai' => now()->startOfMonth()->addDays(4)->setTime(13, 0),
            'waktu_selesai' => now()->startOfMonth()->addDays(4)->setTime(15, 0),
            'perlu_pendaftaran' => false,
            'status' => 'disetujui',
        ]);

        Agenda::query()->create([
            'divisi_id' => $publika->id,
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Workshop Desain Publika',
            'jenis' => 'kegiatan',
            'lokasi' => 'Studio Publika',
            'waktu_mulai' => now()->startOfMonth()->addDays(5)->setTime(10, 0),
            'waktu_selesai' => now()->startOfMonth()->addDays(5)->setTime(12, 0),
            'perlu_pendaftaran' => false,
            'status' => 'disetujui',
        ]);

        $agendaLintasTag = Agenda::query()->create([
            'divisi_id' => $publika->id,
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Rapat Kolaborasi Lintas Divisi',
            'jenis' => 'rapat',
            'lokasi' => 'Ruang Rapat H.2.1',
            'waktu_mulai' => now()->startOfMonth()->addDays(6)->setTime(14, 0),
            'waktu_selesai' => now()->startOfMonth()->addDays(6)->setTime(16, 0),
            'perlu_pendaftaran' => false,
            'status' => 'disetujui',
        ]);
        $agendaLintasTag->anggotaDitunjuk()->attach($anggotaHrp->id);

        $bulan = now()->format('Y-m');

        $this->actingAs($anggotaHrp)
            ->get(route('agenda.index', ['bulan' => $bulan]))
            ->assertOk()
            ->assertSeeText('Rapat Pleno Biro TI')
            ->assertSeeText('Pelatihan Kader HRP')
            ->assertSeeText('Rapat Kolaborasi Lintas Divisi')
            ->assertSeeText('Anda Ditunjuk')
            ->assertDontSeeText('Workshop Desain Publika');

        $this->actingAs($kadivHrp)
            ->get(route('agenda.index', ['bulan' => $bulan]))
            ->assertOk()
            ->assertSeeText('Rapat Pleno Biro TI')
            ->assertSeeText('Pelatihan Kader HRP')
            ->assertDontSeeText('Workshop Desain Publika');
    }

    public function test_hanya_superadmin_ketua_dan_ketua_divisi_yang_bisa_kelola_agenda_dan_tag_anggota(): void
    {
        $hrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $ritek = Divisi::factory()->create(['kode' => 'RITEK', 'nama' => 'Ritek']);

        $superadmin = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $sekretaris = User::factory()->create(['peran' => Peran::BhpSekretaris]);
        $bendahara = User::factory()->create(['peran' => Peran::BhpBendahara]);
        $kadivHrp = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $hrp->id]);
        $anggotaHrp = User::factory()->create(['name' => 'Anggota HRP', 'peran' => Peran::Anggota, 'divisi_id' => $hrp->id]);
        $anggotaRitek = User::factory()->create(['name' => 'Anggota Ritek', 'peran' => Peran::Anggota, 'divisi_id' => $ritek->id]);

        $tanggal = now()->addDays(3)->format('Y-m-d');

        // Bendahara & Anggota bersifat read-only dan ditolak saat store
        foreach ([$bendahara, $anggotaHrp] as $penggunaReadOnly) {
            $this->actingAs($penggunaReadOnly)->get(route('agenda.index'))->assertOk();
            $this->actingAs($penggunaReadOnly)->post(route('agenda.store'), [
                'judul' => 'Agenda Tidak Sah',
                'jenis' => 'rapat',
                'lokasi' => 'Ruang X',
                'tanggal' => $tanggal,
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
            ])->assertForbidden();
        }

        // Sekretaris BHP dapat melihat tombol Tambah Agenda serta membuat, mengubah, dan menghapus agenda lintas divisi
        $this->actingAs($sekretaris)
            ->get(route('agenda.index'))
            ->assertOk()
            ->assertSeeText('Tambah Agenda');

        $this->actingAs($sekretaris)->post(route('agenda.store'), [
            'judul' => 'Rapat Koordinasi Sekretaris',
            'jenis' => 'rapat',
            'lokasi' => 'Ruang Sekretariat Biro TI',
            'divisi_id' => '',
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'ditunjuk_ids' => [$anggotaHrp->id, $anggotaRitek->id],
        ])->assertRedirect(route('agenda.index', ['bulan' => now()->addDays(3)->format('Y-m')]));

        $agendaSekretaris = Agenda::query()->where('judul', 'Rapat Koordinasi Sekretaris')->firstOrFail();
        $this->assertDatabaseHas('agenda_ditunjuk', [
            'agenda_id' => $agendaSekretaris->id,
            'user_id' => $anggotaHrp->id,
        ]);
        $this->assertDatabaseHas('agenda_ditunjuk', [
            'agenda_id' => $agendaSekretaris->id,
            'user_id' => $anggotaRitek->id,
        ]);

        $this->actingAs($sekretaris)->put(route('agenda.update', $agendaSekretaris), [
            'judul' => 'Rapat Koordinasi Sekretaris Revisi',
            'jenis' => 'evaluasi',
            'lokasi' => 'Ruang Rapat H.2.1',
            'divisi_id' => '',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'ditunjuk_ids' => [$anggotaHrp->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('agenda', [
            'id' => $agendaSekretaris->id,
            'judul' => 'Rapat Koordinasi Sekretaris Revisi',
        ]);

        $this->actingAs($sekretaris)
            ->delete(route('agenda.destroy', $agendaSekretaris))
            ->assertRedirect();

        $this->assertDatabaseMissing('agenda', ['id' => $agendaSekretaris->id]);

        // Superadmin dapat membuat rapat dengan ruangan, jam, dan tag anggota lintas divisi
        $this->actingAs($superadmin)->post(route('agenda.store'), [
            'judul' => 'Rapat Evaluasi Pembimbing',
            'jenis' => 'rapat',
            'lokasi' => 'Ruang Dekanat Lt. 2',
            'divisi_id' => '',
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'ditunjuk_ids' => [$ketua->id, $anggotaHrp->id],
        ])->assertRedirect(route('agenda.index', ['bulan' => now()->addDays(3)->format('Y-m')]));

        $agendaSuperadmin = Agenda::query()->where('judul', 'Rapat Evaluasi Pembimbing')->firstOrFail();
        $this->assertSame('rapat', $agendaSuperadmin->jenis);
        $this->assertDatabaseHas('agenda_ditunjuk', [
            'agenda_id' => $agendaSuperadmin->id,
            'user_id' => $anggotaHrp->id,
        ]);

        // Ketua dapat mengubah agenda dan tag anggotanya
        $this->actingAs($ketua)->put(route('agenda.update', $agendaSuperadmin), [
            'judul' => 'Rapat Evaluasi Pembimbing Revisi',
            'jenis' => 'evaluasi',
            'lokasi' => 'Ruang Rapat H.3.2',
            'divisi_id' => '',
            'tanggal' => $tanggal,
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:00',
            'ditunjuk_ids' => [$anggotaRitek->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('agenda', [
            'id' => $agendaSuperadmin->id,
            'judul' => 'Rapat Evaluasi Pembimbing Revisi',
            'lokasi' => 'Ruang Rapat H.3.2',
        ]);
        $this->assertDatabaseHas('agenda_ditunjuk', [
            'agenda_id' => $agendaSuperadmin->id,
            'user_id' => $anggotaRitek->id,
        ]);
        $this->assertDatabaseMissing('agenda_ditunjuk', [
            'agenda_id' => $agendaSuperadmin->id,
            'user_id' => $anggotaHrp->id,
        ]);

        // Ketua Divisi ditolak saat mengubah agenda global
        $this->actingAs($kadivHrp)->put(route('agenda.update', $agendaSuperadmin), [
            'judul' => 'Diubah Kadiv',
            'jenis' => 'rapat',
            'lokasi' => 'Ruang HRP',
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
        ])->assertForbidden();

        // Ketua Divisi ditolak saat mencoba men-tag anggota divisi lain
        $this->actingAs($kadivHrp)->post(route('agenda.store'), [
            'judul' => 'Rapat HRP Tag Ilegal',
            'jenis' => 'rapat',
            'lokasi' => 'Ruang HRP',
            'tanggal' => $tanggal,
            'jam_mulai' => '14:00',
            'jam_selesai' => '16:00',
            'ditunjuk_ids' => [$anggotaRitek->id],
        ])->assertForbidden();

        // Ketua Divisi dapat membuat, men-tag anggota divisinya, mengubah, dan menghapus agenda divisinya sendiri
        $this->actingAs($kadivHrp)->post(route('agenda.store'), [
            'judul' => 'Rapat Internal HRP',
            'jenis' => 'rapat',
            'lokasi' => 'Ruang Sekretariat HRP',
            'tanggal' => $tanggal,
            'jam_mulai' => '15:00',
            'jam_selesai' => '17:00',
            'ditunjuk_ids' => [$anggotaHrp->id],
        ])->assertRedirect();

        $agendaHrp = Agenda::query()->where('judul', 'Rapat Internal HRP')->firstOrFail();
        $this->assertSame($hrp->id, $agendaHrp->divisi_id);
        $this->assertDatabaseHas('agenda_ditunjuk', [
            'agenda_id' => $agendaHrp->id,
            'user_id' => $anggotaHrp->id,
        ]);

        $this->actingAs($kadivHrp)
            ->delete(route('agenda.destroy', $agendaHrp))
            ->assertRedirect();

        $this->assertDatabaseMissing('agenda', ['id' => $agendaHrp->id]);
    }

    public function test_hapus_agenda_yang_memiliki_sesi_presensi_menjadikan_agenda_id_null(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);

        $agenda = Agenda::query()->create([
            'divisi_id' => null,
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Agenda Dengan Presensi',
            'jenis' => 'rapat',
            'lokasi' => 'Sekretariat',
            'waktu_mulai' => now()->addDay(),
            'waktu_selesai' => now()->addDay()->addHours(2),
            'perlu_pendaftaran' => false,
            'status' => 'disetujui',
        ]);

        $sesi = SesiAbsensi::query()->create([
            'agenda_id' => $agenda->id,
            'divisi_id' => null,
            'dibuka_oleh' => $ketua->id,
            'nama_pembuka_snapshot' => $ketua->name,
            'judul_sesi' => 'Sesi Presensi Terkait',
            'lokasi' => 'Sekretariat',
            'waktu_buka' => now()->subMinutes(10),
            'waktu_tutup' => now()->addHours(1),
            'wajib_wifi_kampus' => false,
            'aktif' => true,
        ]);

        $this->actingAs($ketua)
            ->delete(route('agenda.destroy', $agenda))
            ->assertRedirect();

        $this->assertDatabaseMissing('agenda', ['id' => $agenda->id]);

        $sesi->refresh();
        $this->assertNull($sesi->agenda_id);
        $this->assertDatabaseHas('sesi_absensi', [
            'id' => $sesi->id,
            'judul_sesi' => 'Sesi Presensi Terkait',
        ]);
    }

    public function test_kalender_agenda_tampil_pada_seluruh_dashboard_sesuai_visibilitas(): void
    {
        $hrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $publika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);

        $superadmin = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $bhp = User::factory()->create(['peran' => Peran::BhpSekretaris]);
        $kadivHrp = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $hrp->id]);
        $anggotaHrp = User::factory()->create(['peran' => Peran::Anggota, 'divisi_id' => $hrp->id]);

        Agenda::query()->create([
            'divisi_id' => null,
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Rapat Pleno Dashboard',
            'jenis' => 'rapat',
            'lokasi' => 'Aula Biro',
            'waktu_mulai' => now()->addDay()->setTime(9, 0),
            'waktu_selesai' => now()->addDay()->setTime(11, 0),
            'perlu_pendaftaran' => false,
            'status' => 'disetujui',
        ]);

        Agenda::query()->create([
            'divisi_id' => $publika->id,
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Rapat Internal Publika',
            'jenis' => 'rapat',
            'lokasi' => 'Studio Publika',
            'waktu_mulai' => now()->addDays(2)->setTime(14, 0),
            'waktu_selesai' => now()->addDays(2)->setTime(16, 0),
            'perlu_pendaftaran' => false,
            'status' => 'disetujui',
        ]);

        $bulan = now()->addDay()->format('Y-m');

        foreach ([$superadmin, $ketua, $bhp] as $penggunaLintas) {
            $this->actingAs($penggunaLintas)
                ->get(route($penggunaLintas->peran->dashboardRoute(), ['bulan' => $bulan]))
                ->assertOk()
                ->assertSeeText('Kalender Kegiatan')
                ->assertSeeText('Rapat Pleno Dashboard')
                ->assertSeeText('Rapat Internal Publika');
        }

        foreach ([$kadivHrp, $anggotaHrp] as $penggunaHrp) {
            $this->actingAs($penggunaHrp)
                ->get(route($penggunaHrp->peran->dashboardRoute(), ['bulan' => $bulan]))
                ->assertOk()
                ->assertSeeText('Kalender Kegiatan')
                ->assertSeeText('Rapat Pleno Dashboard')
                ->assertDontSeeText('Rapat Internal Publika');
        }
    }

    public function test_pendaftaran_agenda_kuota_pembatalan_dan_ekspor_csv(): void
    {
        $hrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $publika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);

        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $kadivHrp = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $hrp->id]);
        $anggotaHrp1 = User::factory()->create(['name' => 'Peserta Satu', 'peran' => Peran::Anggota, 'divisi_id' => $hrp->id]);
        $anggotaHrp2 = User::factory()->create(['name' => 'Peserta Dua', 'peran' => Peran::Anggota, 'divisi_id' => $hrp->id]);
        $anggotaPublika = User::factory()->create(['name' => 'Luar Divisi', 'peran' => Peran::Anggota, 'divisi_id' => $publika->id]);

        $agenda = Agenda::query()->create([
            'divisi_id' => $hrp->id,
            'dibuat_oleh' => $kadivHrp->id,
            'nama_pembuat_snapshot' => $kadivHrp->name,
            'judul' => 'Workshop Internal HRP',
            'jenis' => 'kegiatan',
            'lokasi' => 'Ruang Studio',
            'waktu_mulai' => now()->addDays(2)->setTime(10, 0),
            'waktu_selesai' => now()->addDays(2)->setTime(12, 0),
            'kuota_peserta' => 1,
            'perlu_pendaftaran' => true,
            'status' => 'disetujui',
        ]);

        // Anggota luar divisi ditolak mendaftar agenda khusus HRP
        $this->actingAs($anggotaPublika)
            ->post(route('agenda.daftar', $agenda))
            ->assertForbidden();

        // Anggota HRP pertama berhasil mendaftar
        $this->actingAs($anggotaHrp1)
            ->post(route('agenda.daftar', $agenda), ['catatan' => 'Siap hadir tepat waktu'])
            ->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_agenda', [
            'agenda_id' => $agenda->id,
            'user_id' => $anggotaHrp1->id,
            'status' => 'terdaftar',
        ]);

        // Duplikat pendaftaran ditolak
        $this->actingAs($anggotaHrp1)
            ->post(route('agenda.daftar', $agenda))
            ->assertSessionHasErrors('pendaftaran');

        // Kuota penuh menolak anggota HRP kedua
        $this->actingAs($anggotaHrp2)
            ->post(route('agenda.daftar', $agenda))
            ->assertSessionHasErrors('pendaftaran');

        // Peserta pertama membatalkan -> slot terbuka untuk peserta kedua
        $this->actingAs($anggotaHrp1)
            ->delete(route('agenda.batal-daftar', $agenda))
            ->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_agenda', [
            'agenda_id' => $agenda->id,
            'user_id' => $anggotaHrp1->id,
            'status' => 'batal',
        ]);

        $this->actingAs($anggotaHrp2)
            ->post(route('agenda.daftar', $agenda))
            ->assertRedirect();

        // Ekspor Excel (.xlsx) daftar agenda dan pendaftar
        $this->actingAs($anggotaHrp2)
            ->get(route('agenda.ekspor'))
            ->assertForbidden();

        $this->actingAs($ketua)
            ->get(route('agenda.ekspor', ['bulan' => $agenda->waktu_mulai->format('Y-m')]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($kadivHrp)
            ->get(route('agenda.pendaftar.ekspor', $agenda))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
