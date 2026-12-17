<?php

declare(strict_types=1);

namespace Tests\Feature\Performance;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\Pengumuman;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicCacheInvalidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_menggunakan_cache_nol_query_dan_otomatis_segar_saat_konten_diubah(): void
    {
        $divisi = Divisi::query()->create(['kode' => 'RITEK', 'nama' => 'Ritek', 'aktif' => true]);

        Program::query()->create([
            'divisi_id' => $divisi->id,
            'judul' => 'Program Awal Cache',
            'slug' => 'program-awal-cache',
            'kategori' => 'Riset',
            'ringkasan' => 'Ringkasan program awal.',
            'periode' => '2026/2027',
            'status' => 'berjalan',
            'unggulan' => true,
            'urutan' => 1,
            'aktif' => true,
        ]);

        // Kunjungan pertama memanaskan cache Beranda & jadwal pengumuman
        $this->get('/')->assertOk()->assertSee('Program Awal Cache');

        // Kunjungan kedua harus 0 query SQL sama sekali
        DB::enableQueryLog();
        DB::flushQueryLog();

        $this->get('/')->assertOk()->assertSee('Program Awal Cache');
        $jumlahQueryKedua = count(DB::getQueryLog());

        DB::disableQueryLog();
        $this->assertSame(0, $jumlahQueryKedua);

        // Saat admin menambah program baru, cache otomatis terhapus dan langsung tampil di Beranda
        Program::query()->create([
            'divisi_id' => $divisi->id,
            'judul' => 'Program Baru Seketika',
            'slug' => 'program-baru-seketika',
            'kategori' => 'Inovasi',
            'ringkasan' => 'Langsung tampil tanpa menunggu TTL habis.',
            'periode' => '2026/2027',
            'status' => 'berjalan',
            'unggulan' => true,
            'urutan' => 2,
            'aktif' => true,
        ]);

        $this->get('/')->assertOk()->assertSee('Program Baru Seketika');
    }

    public function test_pengumuman_terjadwal_otomatis_terbit_tepat_waktu_dan_menyegarkan_cache_beranda(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua, 'jabatan' => 'Ketua']);

        Pengumuman::query()->create([
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'diterbitkan_oleh' => $ketua->id,
            'nama_penerbit_snapshot' => $ketua->name,
            'judul' => 'Rilis Terjadwal Otomatis',
            'isi' => 'Isi rilis terjadwal.',
            'cakupan' => Pengumuman::CAKUPAN_UMUM,
            'status' => Pengumuman::STATUS_TERJADWAL,
            'dijadwalkan_pada' => now()->addMinutes(10),
        ]);

        // Sebelum jatuh tempo belum tampil di Beranda
        $this->get('/')->assertOk()->assertDontSee('Rilis Terjadwal Otomatis');

        // Setelah melewati waktu jadwal, otomatis terbit & cache Beranda disegarkan
        $this->travel(11)->minutes();

        $this->get('/')->assertOk()->assertSee('Rilis Terjadwal Otomatis');
    }
}
