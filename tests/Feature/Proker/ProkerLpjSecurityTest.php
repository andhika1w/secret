<?php

declare(strict_types=1);

namespace Tests\Feature\Proker;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\Lpj;
use App\Models\Proker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProkerLpjSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_yang_dinonaktifkan_langsung_diputus_sesinya_oleh_middleware(): void
    {
        $bhp = User::factory()->create([
            'peran' => Peran::BhpSekretaris,
            'jabatan' => 'Sekretaris',
            'aktif' => false,
        ]);

        $response = $this->actingAs($bhp)->get(route('proker.index'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_isolasi_divisi_mencegah_akses_silang_antar_ketua_divisi(): void
    {
        Storage::fake('local');

        $divisiA = Divisi::query()->create(['kode' => 'RPL', 'nama' => 'Divisi RPL', 'aktif' => true]);
        $divisiB = Divisi::query()->create(['kode' => 'JAR', 'nama' => 'Divisi Jaringan', 'aktif' => true]);

        $kadivA = User::factory()->create([
            'divisi_id' => $divisiA->id,
            'peran' => Peran::KetuaDivisi,
            'jabatan' => 'Ketua Divisi RPL',
        ]);
        $kadivB = User::factory()->create([
            'divisi_id' => $divisiB->id,
            'peran' => Peran::KetuaDivisi,
            'jabatan' => 'Ketua Divisi Jaringan',
        ]);

        $this->actingAs($kadivA)->post(route('proker.store'), [
            'judul' => 'Bootcamp Laravel Internal',
            'periode' => '2026/2027',
            'deskripsi' => 'Pelatihan keamanan aplikasi web.',
            'anggaran_rencana' => 1500000,
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-12',
            'berkas_proposal' => UploadedFile::fake()->create('proposal.pdf', 120, 'application/pdf'),
        ]);

        $prokerA = Proker::query()->firstOrFail();

        $this->actingAs($kadivB)->get(route('proker.show', $prokerA))->assertForbidden();
        $this->actingAs($kadivB)->get(route('proker.proposal', $prokerA))->assertForbidden();
        $this->actingAs($kadivB)->put(route('proker.update', $prokerA), [
            'judul' => 'Bajak Judul',
            'periode' => '2026/2027',
            'deskripsi' => 'Tidak boleh lolos.',
            'anggaran_rencana' => 0,
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-12',
        ])->assertForbidden();
        $this->actingAs($kadivB)->delete(route('proker.destroy', $prokerA))->assertForbidden();
    }

    public function test_alur_persetujuan_4_tahap_wajib_catatan_revisi_dan_lindungi_jejak_audit(): void
    {
        Storage::fake('local');

        $divisi = Divisi::query()->create(['kode' => 'RPL', 'nama' => 'Divisi RPL', 'aktif' => true]);
        $kadiv = User::factory()->create(['divisi_id' => $divisi->id, 'peran' => Peran::KetuaDivisi, 'jabatan' => 'Kadiv RPL']);
        $bhp = User::factory()->create(['peran' => Peran::BhpSekretaris, 'jabatan' => 'Sekretaris']);
        $ketua = User::factory()->create(['peran' => Peran::Ketua, 'jabatan' => 'Ketua Biro']);
        $pembimbing = User::factory()->create(['peran' => Peran::SuperadminPembimbing, 'jabatan' => 'Pembimbing']);
        $kaprodi = User::factory()->create(['peran' => Peran::SuperadminKaprodi, 'jabatan' => 'Kaprodi']);
        $anggota = User::factory()->create(['divisi_id' => $divisi->id, 'peran' => Peran::Anggota, 'jabatan' => 'Anggota']);

        // Buat & langsung ajukan Proker (Putaran 1)
        $this->actingAs($kadiv)->post(route('proker.store'), [
            'judul' => 'Seminar Keamanan Siber',
            'periode' => '2026/2027',
            'deskripsi' => 'Seminar tahunan keamanan siber mahasiswa.',
            'anggaran_rencana' => 2500000,
            'tanggal_mulai' => '2026-12-15',
            'tanggal_selesai' => '2026-12-16',
            'langsung_ajukan' => '1',
        ]);

        $proker = Proker::query()->firstOrFail();
        $this->assertSame(Proker::STATUS_DIAJUKAN, $proker->status);

        // Ketua tidak bisa melompati giliran BHP
        $this->actingAs($ketua)->post(route('proker.keputusan', $proker), [
            'keputusan' => 'disetujui',
        ])->assertForbidden();

        // Revisi tanpa catatan minimal 10 karakter wajib ditolak validasi
        $this->actingAs($bhp)->post(route('proker.keputusan', $proker), [
            'keputusan' => 'revisi',
            'catatan' => 'pendek',
        ])->assertSessionHasErrors('catatan');

        // BHP & Ketua menyetujui, lalu Pembimbing (Tahap 3) meminta revisi
        $this->actingAs($bhp)->post(route('proker.keputusan', $proker), ['keputusan' => 'disetujui']);
        $this->actingAs($ketua)->post(route('proker.keputusan', $proker), ['keputusan' => 'disetujui']);

        // Banner antrean muncul di Dashboard Pembimbing saat gilirannya tiba
        $this->actingAs($pembimbing)->get(route('dashboard.superadmin'))
            ->assertOk()
            ->assertSee('Menunggu Keputusan Anda (1 Dokumen)')
            ->assertSee('Seminar Keamanan Siber');

        $this->actingAs($pembimbing)->post(route('proker.keputusan', $proker), [
            'keputusan' => 'revisi',
            'catatan' => 'Mohon lengkapi rincian narasumber dan RAB sertifikat.',
        ])->assertRedirect(route('proker.show', $proker));

        $proker->refresh();
        $this->assertSame(Proker::STATUS_PERLU_REVISI, $proker->status);

        // Banner perbaikan muncul di Dashboard Ketua Divisi saat status Perlu Revisi
        $this->actingAs($kadiv)->get(route('dashboard.ketua-divisi'))
            ->assertOk()
            ->assertSee('Perlu Perbaikan Divisi Anda (1 Dokumen)');

        // Proker berstatus Perlu Revisi TIDAK BOLEH dihapus agar riwayat audit putaran 1 utuh
        $this->actingAs($kadiv)->delete(route('proker.destroy', $proker))->assertForbidden();
        $this->assertDatabaseHas('proker', ['id' => $proker->id]);

        // Ajukan ulang (Putaran 2) -> LANGSUNG kembali ke Pembimbing (status disetujui_ketua) tanpa mengulang BHP & Ketua!
        $this->actingAs($kadiv)->post(route('proker.ajukan', $proker));
        $proker->refresh();
        $this->assertSame(Proker::STATUS_DISETUJUI_KETUA, $proker->status);

        // LPJ masih terkunci sebelum Kaprodi menyetujui Proker
        $this->actingAs($kadiv)->post(route('proker.lpj.store', $proker), [
            'realisasi_anggaran' => 2400000,
            'ringkasan' => 'Berjalan lancar.',
            'berkas_lpj' => UploadedFile::fake()->create('lpj.pdf', 150, 'application/pdf'),
        ])->assertSessionHasErrors('lpj');

        $this->actingAs($pembimbing)->post(route('proker.keputusan', $proker), ['keputusan' => 'disetujui']);
        $this->actingAs($kaprodi)->post(route('proker.keputusan', $proker), ['keputusan' => 'disetujui']);

        $proker->refresh();
        $this->assertTrue($proker->sudahFinal());
        $this->assertSame(8, $proker->persetujuan()->count()); // 4 tahap putaran 1 + 4 tahap putaran 2

        // Setelah Proker Final, Kadiv mengunggah draf LPJ
        $this->actingAs($kadiv)->post(route('proker.lpj.store', $proker), [
            'realisasi_anggaran' => 2400000,
            'ringkasan' => 'Kegiatan terlaksana dengan 120 peserta.',
            'berkas_lpj' => UploadedFile::fake()->create('lpj-final.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('proker.show', $proker));

        $lpj = Lpj::query()->where('proker_id', $proker->id)->firstOrFail();

        // Pengiriman LPJ kedua pada Proker yang sama wajib ditolak
        $this->actingAs($kadiv)->post(route('proker.lpj.store', $proker), [
            'realisasi_anggaran' => 2400000,
            'ringkasan' => 'Duplikat LPJ.',
            'berkas_lpj' => UploadedFile::fake()->create('lpj-duplikat.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('lpj');

        // Anggota bisa melihat Proker Final, tetapi TIDAK BISA mengunduh LPJ yang belum disetujui final Ketua
        $this->actingAs($anggota)->get(route('proker.show', $proker))
            ->assertOk()
            ->assertDontSee('Kegiatan terlaksana dengan 120 peserta.');
        $this->actingAs($anggota)->get(route('proker.lpj.berkas', $lpj))->assertForbidden();

        // Ajukan & setujui LPJ dalam 2 tahap ringkas (Verifikasi BHP -> Ketua Final)
        $this->actingAs($kadiv)->post(route('proker.lpj.ajukan', $lpj));
        $this->actingAs($bhp)->post(route('proker.lpj.keputusan', $lpj), ['keputusan' => 'disetujui']);
        $this->actingAs($ketua)->post(route('proker.lpj.keputusan', $lpj), ['keputusan' => 'disetujui']);

        $lpj->refresh();
        $this->assertTrue($lpj->sudahFinal());
        $this->assertSame(Lpj::STATUS_DISETUJUI_KETUA, $lpj->status);

        // Pembimbing tidak perlu & tidak bisa memutuskan LPJ yang sudah final di tahap Ketua
        $this->actingAs($pembimbing)->post(route('proker.lpj.keputusan', $lpj), ['keputusan' => 'disetujui'])->assertForbidden();

        // Anggota kini langsung dapat mengunduh LPJ setelah disetujui Ketua
        $this->actingAs($anggota)->get(route('proker.lpj.berkas', $lpj))->assertOk();
    }

    public function test_unggah_proposal_mendukung_hingga_3_berkas_dan_menolak_lebih_dari_3_berkas(): void
    {
        Storage::fake('local');

        $divisi = Divisi::query()->create(['kode' => 'RPL', 'nama' => 'Divisi RPL', 'aktif' => true]);
        $kadiv = User::factory()->create([
            'divisi_id' => $divisi->id,
            'peran' => Peran::KetuaDivisi,
            'jabatan' => 'Kadiv RPL',
        ]);

        // 4 berkas proposal wajib ditolak (maksimal 3)
        $this->actingAs($kadiv)->post(route('proker.store'), [
            'judul' => 'Proker Empat Berkas',
            'periode' => '2026/2027',
            'deskripsi' => 'Uji batas maksimal 3 berkas.',
            'anggaran_rencana' => 500000,
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-21',
            'berkas_proposal' => [
                UploadedFile::fake()->create('satu.pdf', 50, 'application/pdf'),
                UploadedFile::fake()->create('dua.pdf', 50, 'application/pdf'),
                UploadedFile::fake()->create('tiga.pdf', 50, 'application/pdf'),
                UploadedFile::fake()->create('empat.pdf', 50, 'application/pdf'),
            ],
        ])->assertSessionHasErrors('berkas_proposal');

        // 3 berkas proposal lolos, tersimpan, dan masing-masing dapat diunduh
        $this->actingAs($kadiv)->post(route('proker.store'), [
            'judul' => 'Proker Tiga Berkas',
            'periode' => '2026/2027',
            'deskripsi' => 'Proposal utama, RAB, dan susunan acara.',
            'anggaran_rencana' => 1200000,
            'tanggal_mulai' => '2026-12-20',
            'tanggal_selesai' => '2026-12-21',
            'berkas_proposal' => [
                UploadedFile::fake()->create('proposal-utama.pdf', 80, 'application/pdf'),
                UploadedFile::fake()->create('rab-kegiatan.xlsx', 40, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
                UploadedFile::fake()->create('susunan-acara.docx', 40, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ],
        ])->assertSessionHasNoErrors();

        $proker = Proker::query()->where('judul', 'Proker Tiga Berkas')->firstOrFail();
        $daftar = $proker->daftarProposal();

        $this->assertCount(3, $daftar);

        $this->actingAs($kadiv)->get(route('proker.proposal', ['proker' => $proker, 'berkas' => 0]))->assertOk();
        $this->actingAs($kadiv)->get(route('proker.proposal', ['proker' => $proker, 'berkas' => 1]))->assertOk();
        $this->actingAs($kadiv)->get(route('proker.proposal', ['proker' => $proker, 'berkas' => 2]))->assertOk();
        $this->actingAs($kadiv)->get(route('proker.proposal', ['proker' => $proker, 'berkas' => 3]))->assertNotFound();

        // Saat draf dihapus, ketiga berkas di storage ikut dibersihkan
        $paths = $proker->semuaPathProposal();
        $this->actingAs($kadiv)->delete(route('proker.destroy', $proker))->assertRedirect(route('proker.index'));

        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }
    }
}
