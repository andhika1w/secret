<?php

declare(strict_types=1);

namespace Tests\Feature\KontenPublik;

use App\Enums\Peran;
use App\Models\BukuPeriode;
use App\Models\Divisi;
use App\Models\GaleriKegiatan;
use App\Models\Pengumuman;
use App\Models\PengurusIntiPublik;
use App\Models\Program;
use App\Models\User;
use App\Models\VisiMisiPublik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaturanSitusTest extends TestCase
{
    use RefreshDatabase;

    public function test_anggota_ditolak_mengakses_menu_pengaturan_situs_visi_misi_dan_galeri(): void
    {
        $anggota = User::factory()->create(['peran' => Peran::Anggota]);

        $this->actingAs($anggota)->get(route('konten-publik.situs.edit'))->assertForbidden();
        $this->actingAs($anggota)->put(route('konten-publik.situs.update'), ['bagian' => 'hero'])->assertForbidden();
        $this->actingAs($anggota)->get(route('konten-publik.visi-misi.index'))->assertForbidden();
        $this->actingAs($anggota)->post(route('konten-publik.visi-misi.store'), ['jenis' => 'visi', 'isi' => 'Ilegal'])->assertForbidden();
        $this->actingAs($anggota)->get(route('konten-publik.galeri.index'))->assertForbidden();
    }

    public function test_submenu_sidebar_muncul_dan_pengaturan_situs_tampil_di_publik(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);

        $this->actingAs($ketua)
            ->get(route('dashboard.ketua'))
            ->assertOk()
            ->assertSeeText('Pengaturan Situs')
            ->assertSeeText('Visi & Misi')
            ->assertSeeText('Galeri Kegiatan');

        // Tolak tautan media sosial berbahaya (javascript:)
        $this->actingAs($ketua)
            ->put(route('konten-publik.situs.update'), [
                'bagian' => 'kontak',
                'situs_instagram' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('situs_instagram');

        // Simpan pengaturan hero, tentang, statistik override, kontak, dan profil
        $this->actingAs($ketua)
            ->put(route('konten-publik.situs.update'), [
                'bagian' => 'hero',
                'situs_nama' => 'BIRO TI KUSTOM',
                'situs_tagline' => 'Tagline Uji Coba',
                'situs_hero_badge' => 'Halo Mahasiswa Baru',
                'situs_hero_judul_aksen' => 'Membangun',
                'situs_hero_judul_utama' => 'Generasi',
                'situs_hero_judul_italic' => 'Inovatif',
                'situs_hero_judul_akhir' => 'Kampus',
                'situs_hero_marquee' => 'MARQUEE UJI 2026',
            ])
            ->assertRedirect(route('konten-publik.situs.edit', ['bagian' => 'hero']));

        $this->actingAs($ketua)
            ->put(route('konten-publik.situs.update'), [
                'bagian' => 'tentang',
                'situs_tentang_deskripsi' => 'Deskripsi tentang biro terbaru.',
                'situs_stat_anggota_override' => 125,
            ])
            ->assertRedirect(route('konten-publik.situs.edit', ['bagian' => 'tentang']));

        $this->actingAs($ketua)
            ->put(route('konten-publik.situs.update'), [
                'bagian' => 'kontak',
                'situs_alamat' => 'Gedung H Lt. 3 Ruang 301',
                'situs_email' => 'halo@biroti.test',
                'situs_instagram' => 'https://instagram.com/biroti.test',
            ])
            ->assertRedirect(route('konten-publik.situs.edit', ['bagian' => 'kontak']));

        $this->get('/')
            ->assertOk()
            ->assertSeeText('BIRO TI KUSTOM')
            ->assertSeeText('Tagline Uji Coba')
            ->assertSeeText('Halo Mahasiswa Baru')
            ->assertSeeText('MARQUEE UJI 2026')
            ->assertSeeText('Deskripsi tentang biro terbaru.')
            ->assertSeeText('125+')
            ->assertSeeText('Gedung H Lt. 3 Ruang 301')
            ->assertSeeText('halo@biroti.test')
            ->assertSee('https://instagram.com/biroti.test', false);
    }

    public function test_crud_visi_misi_tampil_di_beranda(): void
    {
        $sekretaris = User::factory()->create(['peran' => Peran::BhpSekretaris]);

        $this->actingAs($sekretaris)
            ->post(route('konten-publik.visi-misi.store'), [
                'jenis' => 'visi',
                'isi' => 'Visi Uji Pertama Biro TI',
                'aktif' => '1',
            ])
            ->assertRedirect(route('konten-publik.visi-misi.index'));

        $this->actingAs($sekretaris)
            ->post(route('konten-publik.visi-misi.store'), [
                'jenis' => 'misi',
                'isi' => 'Misi Uji Pertama Biro TI',
                'aktif' => '1',
            ])
            ->assertRedirect(route('konten-publik.visi-misi.index'));

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Visi Uji Pertama Biro TI')
            ->assertSeeText('Misi Uji Pertama Biro TI');

        $visi = VisiMisiPublik::query()->where('jenis', 'visi')->firstOrFail();

        $this->actingAs($sekretaris)
            ->put(route('konten-publik.visi-misi.update', $visi), [
                'jenis' => 'visi',
                'isi' => 'Visi Uji Diperbarui',
                'urutan' => 1,
                'aktif' => '1',
            ])
            ->assertRedirect(route('konten-publik.visi-misi.index'));

        $this->get('/')->assertOk()->assertSeeText('Visi Uji Diperbarui');

        $this->actingAs($sekretaris)
            ->delete(route('konten-publik.visi-misi.destroy', $visi))
            ->assertRedirect(route('konten-publik.visi-misi.index'));

        $this->assertDatabaseMissing('visi_misi_publik', ['id' => $visi->id]);
    }

    public function test_crud_galeri_kegiatan_unggah_tampil_dan_hapus_berkas(): void
    {
        Storage::fake('public');

        $superadmin = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);

        $this->actingAs($superadmin)
            ->post(route('konten-publik.galeri.store'), [
                'judul' => 'Workshop Laravel 2026',
                'kategori' => 'Pelatihan',
                'keterangan' => 'Dokumentasi pelatihan pengembangan web.',
                'tanggal_kegiatan' => '2026-12-20',
                'aktif' => '1',
                'foto' => UploadedFile::fake()->image('workshop.jpg', 800, 600),
            ])
            ->assertRedirect(route('konten-publik.galeri.index'));

        $item = GaleriKegiatan::query()->where('judul', 'Workshop Laravel 2026')->firstOrFail();
        Storage::disk('public')->assertExists($item->path_foto);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Galeri')
            ->assertSeeText('Workshop Laravel 2026');

        $this->actingAs($superadmin)
            ->delete(route('konten-publik.galeri.destroy', $item))
            ->assertRedirect(route('konten-publik.galeri.index'));

        $this->assertDatabaseMissing('galeri_kegiatan', ['id' => $item->id]);
        Storage::disk('public')->assertMissing($item->path_foto);
    }

    public function test_urutan_halaman_buku_tidak_boleh_bentrok_dalam_satu_divisi(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $buku = BukuPeriode::query()->create([
            'judul' => 'Edisi 2026/2027',
            'periode' => '2026/2027',
            'aktif' => true,
            'dibuat_oleh' => $ketua->id,
        ]);

        $this->actingAs($ketua)
            ->post(route('konten-publik.buku.anggota.store', $buku), [
                'nama' => 'Anggota Pertama',
                'jabatan' => 'Anggota',
                'divisi' => 'Divisi Ritek',
                'urutan' => 2,
            ])
            ->assertSessionHasNoErrors();

        // Nomor halaman sama di divisi yang sama -> DITOLAK
        $this->actingAs($ketua)
            ->post(route('konten-publik.buku.anggota.store', $buku), [
                'nama' => 'Anggota Kedua',
                'jabatan' => 'Anggota',
                'divisi' => 'Divisi Ritek',
                'urutan' => 2,
            ])
            ->assertSessionHasErrors([
                'urutan' => 'Halaman tersebut sudah terisi.',
            ]);

        // Nomor halaman sama di divisi berbeda -> DIIZINKAN
        $this->actingAs($ketua)
            ->post(route('konten-publik.buku.anggota.store', $buku), [
                'nama' => 'Anggota Publika',
                'jabatan' => 'Anggota',
                'divisi' => 'Divisi Publika',
                'urutan' => 2,
            ])
            ->assertSessionHasNoErrors();

        // Saat memilih dari akun (user_id), jabatan & divisi wajib mengikuti data akun asli (tidak bisa diubah)
        $divisiHrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
        $akunHrp = User::factory()->create([
            'name' => 'Kader HRP Asli',
            'peran' => Peran::KetuaDivisi,
            'jabatan' => 'Ketua Divisi HRP',
            'divisi_id' => $divisiHrp->id,
        ]);

        $this->actingAs($ketua)
            ->post(route('konten-publik.buku.anggota.store', $buku), [
                'user_id' => $akunHrp->id,
                'nama' => 'Kader HRP Asli',
                'jabatan' => 'Ketua Umum',
                'divisi' => 'Badan Pengurus Harian',
                'urutan' => 5,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('buku_periode_anggota', [
            'buku_periode_id' => $buku->id,
            'user_id' => $akunHrp->id,
            'jabatan' => 'Ketua Divisi HRP',
            'divisi' => 'Divisi HRP',
        ]);

        // Saat UPDATE anggota yang tertaut akun, upaya mengubah jabatan/divisi tetap diabaikan server
        $entriTertaut = $buku->anggota()->where('user_id', $akunHrp->id)->firstOrFail();

        $this->actingAs($ketua)
            ->put(route('konten-publik.buku.anggota.update', [$buku, $entriTertaut]), [
                'nama' => 'Kader HRP Asli',
                'jabatan' => 'Ketua Umum',
                'divisi' => 'Badan Pengurus Harian',
                'urutan' => 5,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('buku_periode_anggota', [
            'id' => $entriTertaut->id,
            'jabatan' => 'Ketua Divisi HRP',
            'divisi' => 'Divisi HRP',
        ]);

        // Bypass urutan = null saat pindah divisi ke nomor halaman yang sudah terpakai -> DITOLAK
        $entriManual = $buku->anggota()->where('nama', 'Anggota Publika')->firstOrFail();

        $this->actingAs($ketua)
            ->put(route('konten-publik.buku.anggota.update', [$buku, $entriManual]), [
                'nama' => 'Anggota Publika',
                'jabatan' => 'Anggota',
                'divisi' => 'Divisi Ritek',
                'urutan' => null,
            ])
            ->assertSessionHasErrors([
                'urutan' => 'Halaman tersebut sudah terisi.',
            ]);

        // Validasi format email pada storeAnggota & updateAnggota
        $this->actingAs($ketua)
            ->post(route('konten-publik.buku.anggota.store', $buku), [
                'nama' => 'Email Salah',
                'jabatan' => 'Anggota',
                'divisi' => 'Divisi Ritek',
                'email' => 'bukan-email-valid',
                'urutan' => 9,
            ])
            ->assertSessionHasErrors('email');

        $this->actingAs($ketua)
            ->put(route('konten-publik.buku.anggota.update', [$buku, $entriManual]), [
                'nama' => 'Anggota Publika',
                'jabatan' => 'Anggota',
                'divisi' => 'Divisi Publika',
                'email' => 'masih-bukan-email',
                'urutan' => 2,
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_hak_akses_konten_publik_sesuai_kebijakan_peran(): void
    {
        $divisiPublika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);
        $divisiRitek = Divisi::factory()->create(['kode' => 'RITEK', 'nama' => 'Ritek']);

        $superadmin = User::factory()->create(['peran' => Peran::SuperadminKaprodi]);
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $ketuaPublika = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $divisiPublika->id]);
        $sekretaris = User::factory()->create(['peran' => Peran::BhpSekretaris]);

        $ketuaRitek = User::factory()->create(['peran' => Peran::KetuaDivisi, 'divisi_id' => $divisiRitek->id]);
        $bendahara = User::factory()->create(['peran' => Peran::BhpBendahara]);
        $anggota = User::factory()->create(['peran' => Peran::Anggota, 'divisi_id' => $divisiPublika->id]);

        foreach ([$superadmin, $ketua, $ketuaPublika, $sekretaris] as $penggunaBerwenang) {
            $this->assertTrue($penggunaBerwenang->bisaKelolaKontenPublik());
            $this->actingAs($penggunaBerwenang)->get(route('konten-publik.index'))->assertOk();
        }

        foreach ([$ketuaRitek, $bendahara, $anggota] as $penggunaDitolak) {
            $this->assertFalse($penggunaDitolak->bisaKelolaKontenPublik());
            $this->actingAs($penggunaDitolak)->get(route('konten-publik.index'))->assertForbidden();
        }
    }

    public function test_admin_dapat_mengelola_gambar_judul_dan_keterangan_program_unggulan(): void
    {
        Storage::fake('public');

        $ketua = User::factory()->create(['peran' => Peran::Ketua]);

        // Tambah kegiatan unggulan tanpa gambar (dibiarkan kosong dulu)
        $this->actingAs($ketua)
            ->post(route('konten-publik.program.store'), [
                'judul' => 'SEMNASTI',
                'kategori' => 'Seminar Nasional Teknik Informatika',
                'ringkasan' => 'Seminar tahunan mahasiswa informatika seputar perkembangan AI.',
                'periode' => '2026/2027',
                'status' => 'berjalan',
                'urutan' => 1,
                'unggulan' => '1',
                'aktif' => '1',
            ])
            ->assertRedirect(route('konten-publik.index', ['tab' => 'program']));

        $program = Program::query()->where('judul', 'SEMNASTI')->firstOrFail();
        $this->assertNull($program->gambar);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('01')
            ->assertSeeText('Seminar Nasional Teknik Informatika')
            ->assertSeeText('SEMNASTI')
            ->assertSeeText('Dokumentasi belum diunggah');

        // Admin mengubah gambar, judul kegiatan, dan keterangan
        $this->actingAs($ketua)
            ->put(route('konten-publik.program.update', $program), [
                'judul' => 'SEMNASTI 2026',
                'kategori' => 'Seminar Nasional Teknik Informatika',
                'ringkasan' => 'Keterangan kegiatan diperbarui lengkap dengan foto dokumentasi.',
                'tautan' => 'https://semnasti.biroti.test',
                'gambar' => UploadedFile::fake()->image('semnasti.jpg', 1200, 750),
                'periode' => '2026/2027',
                'status' => 'berjalan',
                'urutan' => 1,
                'unggulan' => '1',
                'aktif' => '1',
            ])
            ->assertRedirect(route('konten-publik.index', ['tab' => 'program']));

        $program->refresh();
        $this->assertNotNull($program->gambar);
        Storage::disk('public')->assertExists($program->gambar);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('SEMNASTI 2026')
            ->assertSeeText('Keterangan kegiatan diperbarui lengkap dengan foto dokumentasi.')
            ->assertSeeText('Official Website')
            ->assertSee('https://semnasti.biroti.test', false);

        // Hapus program juga membersihkan berkas gambar
        $pathLama = $program->gambar;
        $this->actingAs($ketua)
            ->delete(route('konten-publik.program.destroy', $program))
            ->assertRedirect(route('konten-publik.index', ['tab' => 'program']));

        Storage::disk('public')->assertMissing($pathLama);
    }

    public function test_kelola_pengurus_inti_publik_tambah_ubah_foto_dan_hapus(): void
    {
        Storage::fake('public');

        $ketua = User::factory()->create(['peran' => Peran::Ketua]);
        $anggota = User::factory()->create(['peran' => Peran::Anggota]);

        $this->actingAs($anggota)->get(route('konten-publik.pengurus-inti.index'))->assertForbidden();

        $this->actingAs($ketua)
            ->get(route('konten-publik.pengurus-inti.index'))
            ->assertOk()
            ->assertSeeText('Kelola Pengurus Inti');

        $this->actingAs($ketua)
            ->post(route('konten-publik.pengurus-inti.store'), [
                'nama' => 'Raka Pratama',
                'jabatan' => 'Ketua Umum',
                'urutan' => 1,
                'aktif' => '1',
            ])
            ->assertRedirect(route('konten-publik.pengurus-inti.index'));

        $entri = PengurusIntiPublik::query()->where('nama', 'Raka Pratama')->firstOrFail();
        $this->assertNull($entri->foto);

        $this->get('/')
            ->assertOk()
            ->assertSee('Raka Pratama')
            ->assertSee('Ketua Umum');

        $this->actingAs($ketua)
            ->put(route('konten-publik.pengurus-inti.update', $entri), [
                'nama' => 'Raka Pratama Updated',
                'jabatan' => 'Ketua Umum Biro TI',
                'urutan' => 1,
                'aktif' => '1',
                'foto' => UploadedFile::fake()->image('ketua.jpg', 600, 800),
            ])
            ->assertRedirect(route('konten-publik.pengurus-inti.index'));

        $entri->refresh();
        $this->assertNotNull($entri->foto);
        Storage::disk('public')->assertExists($entri->foto);

        $fotoLama = $entri->foto;
        $this->actingAs($ketua)
            ->delete(route('konten-publik.pengurus-inti.destroy', $entri))
            ->assertRedirect(route('konten-publik.pengurus-inti.index'));

        $this->assertDatabaseMissing('pengurus_inti_publik', ['id' => $entri->id]);
        Storage::disk('public')->assertMissing($fotoLama);
    }

    public function test_pengumuman_publik_menampilkan_ruang_gambar_dan_mendukung_unggah_gambar_sampul(): void
    {
        Storage::fake('public');

        $ketua = User::factory()->create(['peran' => Peran::Ketua]);

        $this->actingAs($ketua)
            ->post(route('pengumuman.store'), [
                'judul' => 'Rilis Dengan Gambar Sampul',
                'isi' => 'Pengumuman resmi dengan gambar sampul.',
                'cakupan' => Pengumuman::CAKUPAN_UMUM,
                'aksi_simpan' => Pengumuman::STATUS_TERBIT,
                'gambar' => UploadedFile::fake()->image('pengumuman.jpg', 1200, 675),
            ])
            ->assertRedirect();

        $pengumuman = Pengumuman::query()->where('judul', 'Rilis Dengan Gambar Sampul')->firstOrFail();
        $this->assertNotNull($pengumuman->gambar);
        Storage::disk('public')->assertExists($pengumuman->gambar);

        $this->get('/')
            ->assertOk()
            ->assertSee('Rilis Dengan Gambar Sampul')
            ->assertSee($pengumuman->urlGambar(), false);

        $this->get(route('pengumuman.publik.show', $pengumuman))
            ->assertOk()
            ->assertSee($pengumuman->urlGambar(), false);

        $gambarLama = $pengumuman->gambar;
        $this->actingAs($ketua)
            ->put(route('pengumuman.update', $pengumuman), [
                'judul' => 'Rilis Tanpa Gambar',
                'isi' => 'Gambar dihapus.',
                'cakupan' => Pengumuman::CAKUPAN_UMUM,
                'hapus_gambar' => '1',
            ])
            ->assertRedirect();

        $pengumuman->refresh();
        $this->assertNull($pengumuman->gambar);
        Storage::disk('public')->assertMissing($gambarLama);

        $this->get('/')
            ->assertOk()
            ->assertSee('Rilis Tanpa Gambar')
            ->assertSeeText('Gambar belum diunggah');
    }

    public function test_buku_divisi_tampil_di_bawah_pengurus_inti_berisi_ketua_dan_anggota_divisi(): void
    {
        $divRitek = Divisi::factory()->create(['kode' => 'RITEK', 'nama' => 'Ritek', 'aktif' => true]);
        $divPublika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika', 'aktif' => true]);

        User::factory()->create([
            'name' => 'Ketua Umum Biro',
            'peran' => Peran::Ketua,
            'aktif' => true,
        ]);
        User::factory()->create([
            'name' => 'Kevin Ketua Ritek',
            'peran' => Peran::KetuaDivisi,
            'jabatan' => 'Ketua Divisi Ritek',
            'divisi_id' => $divRitek->id,
            'aktif' => true,
        ]);
        User::factory()->create([
            'name' => 'Alya Anggota Publika',
            'peran' => Peran::Anggota,
            'jabatan' => 'Anggota',
            'divisi_id' => $divPublika->id,
            'aktif' => true,
        ]);

        $response = $this->get('/');
        $response->assertOk()
            ->assertSee('id="buku-divisi"', false)
            ->assertSee('Kevin Ketua Ritek')
            ->assertSee('Alya Anggota Publika')
            ->assertSee('Divisi Ritek')
            ->assertSee('Divisi Publika');

        $html = $response->getContent();
        $posPengurusInti = strpos($html, 'id="pengurus-inti"');
        $posBukuDivisi = strpos($html, 'id="buku-divisi"');
        $this->assertNotFalse($posPengurusInti);
        $this->assertNotFalse($posBukuDivisi);
        $this->assertGreaterThan($posPengurusInti, $posBukuDivisi);
    }

    public function test_kelola_buku_lengkap_tema_sampul_bulk_geser_bab_dan_berjajar_di_beranda(): void
    {
        Storage::fake('public');

        $divRitek = Divisi::factory()->create(['kode' => 'RITEK', 'nama' => 'Ritek', 'aktif' => true]);
        $divPublika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika', 'aktif' => true]);

        $ketua = User::factory()->create(['peran' => Peran::Ketua, 'aktif' => true]);
        $anggotaBiasa = User::factory()->create(['peran' => Peran::Anggota, 'divisi_id' => $divPublika->id, 'aktif' => true]);

        $akunRitek1 = User::factory()->create([
            'name' => 'Budi Ritek Satu',
            'email' => 'budi.rahasia@biro.ac.id',
            'peran' => Peran::KetuaDivisi,
            'jabatan' => 'Ketua Divisi Ritek',
            'divisi_id' => $divRitek->id,
            'aktif' => true,
        ]);
        $akunRitek2 = User::factory()->create([
            'name' => 'Sari Ritek Dua',
            'email' => 'sari.rahasia@biro.ac.id',
            'peran' => Peran::Anggota,
            'jabatan' => 'Anggota',
            'divisi_id' => $divRitek->id,
            'aktif' => true,
        ]);

        // Anggota biasa ditolak mengakses halaman Kelola Buku
        $this->actingAs($anggotaBiasa)->get(route('konten-publik.buku.index'))->assertForbidden();

        // Ketua dapat membuka halaman Kelola Buku khusus
        $this->actingAs($ketua)
            ->get(route('konten-publik.buku.index'))
            ->assertOk()
            ->assertSeeText('Kelola Buku');

        // 1. Buat Buku 1 dengan tema sampul emerald & gambar sampul kustom
        $this->actingAs($ketua)
            ->post(route('konten-publik.buku.store'), [
                'judul' => 'Buku Kabinet Harapan',
                'periode' => 'KABINET HARAPAN',
                'subjudul' => 'Harapan Selalu Ada',
                'tema_sampul' => 'emerald',
                'gambar_sampul' => UploadedFile::fake()->image('sampul-1.jpg', 764, 1024),
                'urutan' => 1,
                'aktif' => '1',
            ])
            ->assertRedirect();

        $buku1 = BukuPeriode::query()->where('judul', 'Buku Kabinet Harapan')->firstOrFail();
        $this->assertSame('emerald', $buku1->tema_sampul);
        $this->assertNotNull($buku1->gambar_sampul);
        Storage::disk('public')->assertExists($buku1->gambar_sampul);

        // 2. Buat Buku 2 dengan tema maroon agar tampil berjajar di Beranda
        $this->actingAs($ketua)
            ->post(route('konten-publik.buku.store'), [
                'judul' => 'Buku Kabinet Inovasi',
                'periode' => 'KABINET INOVASI',
                'subjudul' => 'Kolaborasi Digital',
                'tema_sampul' => 'maroon',
                'urutan' => 2,
                'aktif' => '1',
            ])
            ->assertRedirect();

        $buku2 = BukuPeriode::query()->where('judul', 'Buku Kabinet Inovasi')->firstOrFail();
        $this->assertSame('maroon', $buku2->tema_sampul);

        // 3. Tambah anggota massal (checklist) ke Buku 1 + tambah 1 anggota divisi lain
        $this->actingAs($ketua)
            ->post(route('konten-publik.buku.anggota.bulk', $buku1), [
                'user_ids' => [$akunRitek1->id, $akunRitek2->id, $anggotaBiasa->id],
            ])
            ->assertRedirect(route('konten-publik.buku.index', ['buku' => $buku1->id]));

        $this->assertSame(3, $buku1->anggota()->count());

        // 4. Geser urutan halaman di Divisi Ritek (Sari naik dari halaman 2 ke halaman 1)
        $entriBudi = $buku1->anggota()->where('user_id', $akunRitek1->id)->firstOrFail();
        $entriSari = $buku1->anggota()->where('user_id', $akunRitek2->id)->firstOrFail();
        $this->assertSame(1, $entriBudi->urutan);
        $this->assertSame(2, $entriSari->urutan);

        $this->actingAs($ketua)
            ->patch(route('konten-publik.buku.anggota.geser', [$buku1, $entriSari]), [
                'arah' => 'naik',
            ])
            ->assertRedirect(route('konten-publik.buku.index', ['buku' => $buku1->id]));

        $this->assertSame(1, $entriSari->fresh()->urutan);
        $this->assertSame(2, $entriBudi->fresh()->urutan);

        // 5. Atur pembatas bab: Divisi Ritek urutan 1 dengan judul kustom, Divisi Publika urutan 2 tanpa halaman pembatas
        $this->actingAs($ketua)
            ->put(route('konten-publik.buku.bab.update', $buku1), [
                'bab' => [
                    [
                        'kunci' => 'Divisi Ritek',
                        'urutan' => 1,
                        'judul_tampil' => 'BAB RISET & REKAYASA',
                        'deskripsi' => 'Inovasi perangkat lunak dan kecerdasan buatan Biro TI.',
                        'tampil_pembatas' => '1',
                    ],
                    [
                        'kunci' => 'Divisi Publika',
                        'urutan' => 2,
                        'judul_tampil' => 'BAB PUBLIKA',
                        'deskripsi' => 'Media kreatif.',
                    ],
                ],
            ])
            ->assertRedirect(route('konten-publik.buku.index', ['buku' => $buku1->id]));

        $payloadBuku1 = $buku1->fresh(['anggota'])->toFlipbookPayload();
        // Halaman 0: pembatas BAB RISET & REKAYASA, Halaman 1: Sari, Halaman 2: Budi, Halaman 3: anggota Publika (tanpa pembatas bab)
        $this->assertCount(4, $payloadBuku1['halaman']);
        $this->assertSame('divider', $payloadBuku1['halaman'][0]['tipe']);
        $this->assertSame('BAB RISET & REKAYASA', $payloadBuku1['halaman'][0]['judul']);
        $this->assertSame('member', $payloadBuku1['halaman'][1]['tipe']);
        $this->assertSame('Sari Ritek Dua', $payloadBuku1['halaman'][1]['nama']);
        $this->assertSame('member', $payloadBuku1['halaman'][3]['tipe']);

        // Pastikan email anggota tidak bocor ke payload flipbook publik
        $this->assertArrayNotHasKey('email', $payloadBuku1['halaman'][1]);

        // 6. Beranda menampilkan kedua buku aktif secara berjejer di rak tanpa email anggota
        $this->get('/')
            ->assertOk()
            ->assertSee('bti-shelf-book', false)
            ->assertSee('KABINET HARAPAN')
            ->assertSee('KABINET INOVASI')
            ->assertSee('BAB RISET')
            ->assertSee('Inovasi perangkat lunak dan kecerdasan buatan Biro TI.')
            ->assertDontSee('budi.rahasia@biro.ac.id')
            ->assertDontSee('sari.rahasia@biro.ac.id');

        // 7. Hapus gambar sampul lewat update, lalu hapus buku ke-2
        $sampulLama = $buku1->gambar_sampul;
        $this->actingAs($ketua)
            ->put(route('konten-publik.buku.update', $buku1), [
                'judul' => 'Buku Kabinet Harapan',
                'periode' => 'KABINET HARAPAN',
                'tema_sampul' => 'royal',
                'hapus_gambar_sampul' => '1',
                'aktif' => '1',
            ])
            ->assertRedirect(route('konten-publik.buku.index', ['buku' => $buku1->id]));

        $this->assertNull($buku1->fresh()->gambar_sampul);
        $this->assertSame('royal', $buku1->fresh()->tema_sampul);
        Storage::disk('public')->assertMissing($sampulLama);
    }
}
