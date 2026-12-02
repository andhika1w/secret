<?php

namespace Tests\Feature\Arsip;

use App\Enums\Peran;
use App\Models\ArsipDokumen;
use App\Models\Divisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArsipDokumenTest extends TestCase
{
    use RefreshDatabase;

    public function test_visibilitas_arsip_mengisolasi_anggota_dan_antar_divisi(): void
    {
        $hrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $publika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);

        $sekretaris = User::factory()->create(['peran' => Peran::BhpSekretaris]);
        $kadivHrp = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $hrp->id]);
        $anggotaHrp = User::factory()->create(['peran' => Peran::Anggota, 'divisi_id' => $hrp->id]);
        $anggotaPublika = User::factory()->create(['peran' => Peran::Anggota, 'divisi_id' => $publika->id]);

        $dokPublik = ArsipDokumen::query()->create([
            'divisi_id' => null,
            'diunggah_oleh' => $sekretaris->id,
            'nama_pengunggah_snapshot' => $sekretaris->name,
            'judul' => 'SOP Organisasi Umum',
            'kategori' => 'sop',
            'visibilitas' => ArsipDokumen::VISIBILITAS_PUBLIK,
            'path_file' => 'arsip-dokumen/sop.pdf',
            'nama_file_asli' => 'sop.pdf',
            'ukuran_bytes' => 1024,
        ]);

        $dokInternal = ArsipDokumen::query()->create([
            'divisi_id' => null,
            'diunggah_oleh' => $sekretaris->id,
            'nama_pengunggah_snapshot' => $sekretaris->name,
            'judul' => 'Notulen Rapat Inti Rahasia',
            'kategori' => 'notulen',
            'visibilitas' => ArsipDokumen::VISIBILITAS_INTERNAL,
            'path_file' => 'arsip-dokumen/notulen-inti.pdf',
            'nama_file_asli' => 'notulen-inti.pdf',
            'ukuran_bytes' => 2048,
        ]);

        $dokHrp = ArsipDokumen::query()->create([
            'divisi_id' => $hrp->id,
            'diunggah_oleh' => $kadivHrp->id,
            'nama_pengunggah_snapshot' => $kadivHrp->name,
            'judul' => 'Modul Kaderisasi HRP',
            'kategori' => 'lainnya',
            'visibilitas' => ArsipDokumen::VISIBILITAS_DIVISI,
            'path_file' => 'arsip-dokumen/modul-hrp.pdf',
            'nama_file_asli' => 'modul-hrp.pdf',
            'ukuran_bytes' => 3072,
        ]);

        $this->actingAs($anggotaHrp)
            ->get(route('arsip-dokumen.index'))
            ->assertOk()
            ->assertSeeText($dokPublik->judul)
            ->assertSeeText($dokHrp->judul)
            ->assertDontSeeText($dokInternal->judul);

        $this->actingAs($anggotaPublika)
            ->get(route('arsip-dokumen.index'))
            ->assertOk()
            ->assertSeeText($dokPublik->judul)
            ->assertDontSeeText($dokHrp->judul)
            ->assertDontSeeText($dokInternal->judul);

        $this->actingAs($anggotaPublika)
            ->get(route('arsip-dokumen.unduh', $dokHrp))
            ->assertForbidden();

        $this->actingAs($anggotaHrp)
            ->get(route('arsip-dokumen.unduh', $dokInternal))
            ->assertForbidden();

        $this->actingAs($kadivHrp)
            ->get(route('arsip-dokumen.index'))
            ->assertOk()
            ->assertSeeText($dokPublik->judul)
            ->assertSeeText($dokHrp->judul)
            ->assertSeeText($dokInternal->judul);
    }

    public function test_pengurus_bisa_unggah_unduh_dan_hapus_arsip_sesuai_wewenang(): void
    {
        Storage::fake('local');

        $hrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $publika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);

        $sekretaris = User::factory()->create(['peran' => Peran::BhpSekretaris]);
        $kadivHrp = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $hrp->id]);
        $anggotaHrp = User::factory()->create(['peran' => Peran::Anggota, 'divisi_id' => $hrp->id]);

        $this->actingAs($anggotaHrp)
            ->post(route('arsip-dokumen.store'), [
                'judul' => 'Dokumen Dilarang',
                'kategori' => 'sop',
                'visibilitas' => ArsipDokumen::VISIBILITAS_PUBLIK,
                'berkas' => UploadedFile::fake()->create('dilarang.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($kadivHrp)
            ->post(route('arsip-dokumen.store'), [
                'judul' => 'Tidak Boleh Lintas Divisi',
                'kategori' => 'proposal',
                'visibilitas' => ArsipDokumen::VISIBILITAS_DIVISI,
                'divisi_id' => $publika->id,
                'berkas' => UploadedFile::fake()->create('lintas.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($kadivHrp)
            ->post(route('arsip-dokumen.store'), [
                'judul' => 'Proposal Program HRP',
                'kategori' => 'proposal',
                'visibilitas' => ArsipDokumen::VISIBILITAS_DIVISI,
                'berkas' => UploadedFile::fake()->create('proposal-hrp.pdf', 250, 'application/pdf'),
            ])
            ->assertRedirect();

        $arsip = ArsipDokumen::query()->where('judul', 'Proposal Program HRP')->firstOrFail();
        $this->assertSame($hrp->id, $arsip->divisi_id);
        Storage::disk('local')->assertExists($arsip->path_file);

        $this->actingAs($anggotaHrp)
            ->get(route('arsip-dokumen.unduh', $arsip))
            ->assertOk();

        $this->actingAs($anggotaHrp)
            ->delete(route('arsip-dokumen.destroy', $arsip))
            ->assertForbidden();

        $this->actingAs($sekretaris)
            ->delete(route('arsip-dokumen.destroy', $arsip))
            ->assertRedirect();

        $this->assertDatabaseMissing('arsip_dokumen', ['id' => $arsip->id]);
        Storage::disk('local')->assertMissing($arsip->path_file);
    }
}
