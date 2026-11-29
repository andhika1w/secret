<?php

declare(strict_types=1);

namespace Tests\Feature\Pengumuman;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengumumanPublikaScopeTest extends TestCase
{
    use RefreshDatabase;

    private Divisi $publika;

    private Divisi $ritek;

    private Divisi $hrp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->publika = Divisi::factory()->create(['kode' => 'PUBLIKA', 'nama' => 'Publika']);
        $this->ritek = Divisi::factory()->create(['kode' => 'RITEK', 'nama' => 'Ritek']);
        $this->hrp = Divisi::factory()->create(['kode' => 'HRP', 'nama' => 'HRP']);
    }

    public function test_guest_hanya_bisa_mengakses_pengumuman_umum_yang_terbit_atau_arsip(): void
    {
        $ketua = User::factory()->create(['peran' => Peran::Ketua]);

        $umumTerbit = Pengumuman::query()->create([
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Rilis Umum Aktif',
            'isi' => 'Konten publik.',
            'cakupan' => Pengumuman::CAKUPAN_UMUM,
            'status' => Pengumuman::STATUS_TERBIT,
            'dipublikasikan_pada' => now(),
        ]);

        $umumDraft = Pengumuman::query()->create([
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Draft Umum Rahasia',
            'isi' => 'Belum terbit.',
            'cakupan' => Pengumuman::CAKUPAN_UMUM,
            'status' => Pengumuman::STATUS_DRAFT,
        ]);

        $internal = Pengumuman::query()->create([
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Internal Biro',
            'isi' => 'Khusus internal.',
            'cakupan' => Pengumuman::CAKUPAN_INTERNAL,
            'status' => Pengumuman::STATUS_TERBIT,
            'dipublikasikan_pada' => now(),
        ]);

        $divisiRitek = Pengumuman::query()->create([
            'divisi_id' => $this->ritek->id,
            'dibuat_oleh' => $ketua->id,
            'nama_pembuat_snapshot' => $ketua->name,
            'judul' => 'Khusus Ritek',
            'isi' => 'Internal Ritek.',
            'cakupan' => Pengumuman::CAKUPAN_DIVISI,
            'status' => Pengumuman::STATUS_TERBIT,
            'dipublikasikan_pada' => now(),
        ]);

        $this->get(route('pengumuman.publik.index'))
            ->assertOk()
            ->assertSee('Rilis Umum Aktif')
            ->assertDontSee('Draft Umum Rahasia')
            ->assertDontSee('Internal Biro')
            ->assertDontSee('Khusus Ritek');

        $this->get(route('pengumuman.publik.show', $umumTerbit))->assertOk();
        $this->get(route('pengumuman.publik.show', $umumDraft))->assertForbidden();
        $this->get(route('pengumuman.publik.show', $internal))->assertForbidden();
        $this->get(route('pengumuman.publik.show', $divisiRitek))->assertForbidden();
    }

    public function test_anggota_publika_model_berjenjang_hanya_bisa_draft_dan_diblokir_dari_divisi_lain(): void
    {
        Storage::fake('local');

        $anggotaPublika = User::factory()->create([
            'peran' => Peran::Anggota,
            'divisi_id' => $this->publika->id,
        ]);

        $kadivRitek = User::factory()->create([
            'peran' => Peran::KetuaDivisi,
            'divisi_id' => $this->ritek->id,
        ]);

        // Form opsi di tampilan hanya menampilkan Publika dan tidak menampilkan Ritek
        $this->actingAs($anggotaPublika)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Divisi Publika')
            ->assertDontSee('Divisi Ritek');

        // Anggota Publika membuat draft Umum & Internal
        $this->actingAs($anggotaPublika)->post(route('pengumuman.store'), [
            'judul' => 'Draft Umum oleh Anggota Publika',
            'isi' => 'Isi draft.',
            'cakupan' => Pengumuman::CAKUPAN_UMUM,
            'aksi_simpan' => Pengumuman::STATUS_DRAFT,
        ])->assertSessionHasNoErrors();

        $draft = Pengumuman::query()->where('judul', 'Draft Umum oleh Anggota Publika')->firstOrFail();
        $this->assertSame(Pengumuman::STATUS_DRAFT, $draft->status);

        // Anggota Publika ditolak jika mencoba langsung menerbitkan saat store
        $this->actingAs($anggotaPublika)->post(route('pengumuman.store'), [
            'judul' => 'Maksa Terbit',
            'isi' => 'Tidak boleh.',
            'cakupan' => Pengumuman::CAKUPAN_UMUM,
            'aksi_simpan' => Pengumuman::STATUS_TERBIT,
        ])->assertForbidden();

        // Anggota Publika ditolak menerbitkan atau mengarsipkan draft
        $this->actingAs($anggotaPublika)->post(route('pengumuman.publish', $draft))->assertForbidden();
        $this->actingAs($anggotaPublika)->post(route('pengumuman.archive', $draft))->assertForbidden();

        // Anggota Publika ditolak membuat pengumuman untuk Divisi Ritek
        $this->actingAs($anggotaPublika)->post(route('pengumuman.store'), [
            'judul' => 'Menarget Ritek',
            'isi' => 'Ditolak.',
            'cakupan' => Pengumuman::CAKUPAN_DIVISI,
            'divisi_id' => $this->ritek->id,
            'aksi_simpan' => Pengumuman::STATUS_DRAFT,
        ])->assertForbidden();

        // Pengumuman + lampiran milik Ritek tersembunyi & mengembalikan 403 untuk Publika
        $file = UploadedFile::fake()->create('rahasia-ritek.pdf', 100, 'application/pdf');
        $path = Storage::disk('local')->putFile('pengumuman', $file);

        $pengumumanRitek = Pengumuman::query()->create([
            'divisi_id' => $this->ritek->id,
            'dibuat_oleh' => $kadivRitek->id,
            'nama_pembuat_snapshot' => $kadivRitek->name,
            'judul' => 'Rahasia Divisi Ritek',
            'isi' => 'Tidak boleh bocor ke Publika.',
            'cakupan' => Pengumuman::CAKUPAN_DIVISI,
            'status' => Pengumuman::STATUS_TERBIT,
            'dipublikasikan_pada' => now(),
            'path_lampiran' => $path,
            'nama_lampiran_asli' => 'rahasia-ritek.pdf',
        ]);

        $this->actingAs($anggotaPublika)
            ->get(route('pengumuman.index', ['cari' => 'Rahasia Divisi Ritek']))
            ->assertOk()
            ->assertDontSee('Rahasia Divisi Ritek');

        $this->actingAs($anggotaPublika)->get(route('pengumuman.show', $pengumumanRitek->id))->assertForbidden();
        $this->actingAs($anggotaPublika)->get(route('pengumuman.lampiran', $pengumumanRitek->id))->assertForbidden();
    }

    public function test_ketua_publika_terbitkan_internal_pantau_read_receipt_dan_terisolasi_dari_divisi_lain(): void
    {
        $ketuaPublika = User::factory()->create([
            'peran' => Peran::KetuaDivisi,
            'divisi_id' => $this->publika->id,
        ]);
        $anggotaBiasa = User::factory()->create([
            'peran' => Peran::Anggota,
            'divisi_id' => $this->hrp->id,
        ]);
        $kadivRitek = User::factory()->create([
            'peran' => Peran::KetuaDivisi,
            'divisi_id' => $this->ritek->id,
        ]);

        $this->actingAs($ketuaPublika)->post(route('pengumuman.store'), [
            'judul' => 'Pengumuman Internal oleh Publika',
            'isi' => 'Wajib dibaca seluruh anggota biro.',
            'cakupan' => Pengumuman::CAKUPAN_INTERNAL,
            'aksi_simpan' => Pengumuman::STATUS_TERBIT,
        ])->assertSessionHasNoErrors();

        $internal = Pengumuman::query()->where('judul', 'Pengumuman Internal oleh Publika')->firstOrFail();

        // Anggota divisi lain membaca pengumuman internal -> tercatat sebagai read receipt
        $this->actingAs($anggotaBiasa)->get(route('pengumuman.show', $internal->id))->assertOk();

        $this->assertDatabaseHas('pengumuman_dibaca', [
            'pengumuman_id' => $internal->id,
            'user_id' => $anggotaBiasa->id,
        ]);

        // Ketua Publika memantau statistik read receipt
        $this->actingAs($ketuaPublika)
            ->get(route('pengumuman.show', $internal->id))
            ->assertOk()
            ->assertSee('Statistik Status Baca')
            ->assertSee($anggotaBiasa->name);

        // Ketua Publika diblokir dari pengumuman Divisi Ritek
        $pengumumanRitek = Pengumuman::query()->create([
            'divisi_id' => $this->ritek->id,
            'dibuat_oleh' => $kadivRitek->id,
            'nama_pembuat_snapshot' => $kadivRitek->name,
            'judul' => 'Agenda Internal Ritek',
            'isi' => 'Khusus Ritek.',
            'cakupan' => Pengumuman::CAKUPAN_DIVISI,
            'status' => Pengumuman::STATUS_TERBIT,
            'dipublikasikan_pada' => now(),
        ]);

        $this->actingAs($ketuaPublika)->get(route('pengumuman.show', $pengumumanRitek->id))->assertForbidden();
    }

    public function test_mutasi_keluar_dari_publika_otomatis_mencabut_izin_umum_dan_internal(): void
    {
        $user = User::factory()->create([
            'peran' => Peran::Anggota,
            'divisi_id' => $this->publika->id,
        ]);

        // Saat di Publika, boleh membuat draft Umum
        $this->actingAs($user)->post(route('pengumuman.store'), [
            'judul' => 'Draft Saat Masih di Publika',
            'isi' => 'Konten.',
            'cakupan' => Pengumuman::CAKUPAN_UMUM,
            'aksi_simpan' => Pengumuman::STATUS_DRAFT,
        ])->assertSessionHasNoErrors();

        // Mutasi ke divisi HRP -> hak kelola Umum & Internal otomatis gugur
        $user->update(['divisi_id' => $this->hrp->id]);

        $this->actingAs($user->fresh())->post(route('pengumuman.store'), [
            'judul' => 'Coba Buat Umum Setelah Mutasi',
            'isi' => 'Harus 403.',
            'cakupan' => Pengumuman::CAKUPAN_UMUM,
            'aksi_simpan' => Pengumuman::STATUS_DRAFT,
        ])->assertForbidden();

        $this->actingAs($user->fresh())->post(route('pengumuman.store'), [
            'judul' => 'Coba Buat Internal Setelah Mutasi',
            'isi' => 'Harus 403.',
            'cakupan' => Pengumuman::CAKUPAN_INTERNAL,
            'aksi_simpan' => Pengumuman::STATUS_DRAFT,
        ])->assertForbidden();
    }

    public function test_superadmin_dapat_memulihkan_soft_delete_dan_audit_log_tercatat(): void
    {
        $superadmin = User::factory()->create(['peran' => Peran::SuperadminPembimbing]);
        $ketuaPublika = User::factory()->create([
            'peran' => Peran::KetuaDivisi,
            'divisi_id' => $this->publika->id,
        ]);

        $this->actingAs($ketuaPublika)->post(route('pengumuman.store'), [
            'judul' => 'Rilis Terhapus Sementara',
            'isi' => 'Konten.',
            'cakupan' => Pengumuman::CAKUPAN_UMUM,
            'aksi_simpan' => Pengumuman::STATUS_TERBIT,
        ])->assertSessionHasNoErrors();

        $pengumuman = Pengumuman::query()->where('judul', 'Rilis Terhapus Sementara')->firstOrFail();

        $this->assertDatabaseHas('log_aktivitas', [
            'entitas_tipe' => Pengumuman::class,
            'entitas_id' => $pengumuman->id,
            'aksi' => 'announcement_published',
        ]);

        $this->actingAs($ketuaPublika)->delete(route('pengumuman.destroy', $pengumuman))->assertRedirect();
        $this->assertSoftDeleted('pengumuman', ['id' => $pengumuman->id]);

        // Non-superadmin tidak boleh memulihkan
        $this->actingAs($ketuaPublika)->post(route('pengumuman.restore', $pengumuman->id))->assertForbidden();

        // Superadmin memulihkan
        $this->actingAs($superadmin)->post(route('pengumuman.restore', $pengumuman->id))->assertRedirect();
        $this->assertNotSoftDeleted('pengumuman', ['id' => $pengumuman->id]);
    }
}
