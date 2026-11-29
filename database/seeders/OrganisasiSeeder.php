<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\Pengumuman;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class OrganisasiSeeder extends Seeder
{
    public function run(): void
    {
        $periode = '2026/2027';

        $daftarDivisi = [
            'PUBLIKA' => [
                'nama' => 'Publika',
                'deskripsi' => 'Publikasi, komunikasi media, dan dokumentasi kegiatan biro.',
            ],
            'HRP' => [
                'nama' => 'HRP',
                'deskripsi' => 'Human Resource & People: kaderisasi dan pengembangan anggota.',
            ],
            'FUNDRAISING' => [
                'nama' => 'Fundraising',
                'deskripsi' => 'Penggalangan dana, kewirausahaan, dan kemitraan biro.',
            ],
            'RITEK' => [
                'nama' => 'Ritek',
                'deskripsi' => 'Riset dan teknologi informasi biro.',
            ],
        ];

        $divisiByKode = [];

        foreach ($daftarDivisi as $kode => $detail) {
            $divisiByKode[$kode] = Divisi::query()->updateOrCreate(
                ['kode' => $kode],
                [
                    'nama' => $detail['nama'],
                    'deskripsi' => $detail['deskripsi'],
                    'aktif' => true,
                ]
            );
        }

        $password = Hash::make('password');

        $akunBawaan = [
            [
                'email' => 'ketua@biro.ac.id',
                'nim' => 'f11.2024.00012',
                'name' => 'Raka Pratama',
                'peran' => Peran::Ketua,
                'jabatan' => 'Ketua Umum',
                'divisi_id' => null,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'pembimbing@biro.ac.id',
                'nim' => null,
                'name' => 'Dr. Hendra Wijaya, M.Kom.',
                'peran' => Peran::SuperadminPembimbing,
                'jabatan' => 'Pembimbing Biro',
                'divisi_id' => null,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'kaprodi@biro.ac.id',
                'nim' => null,
                'name' => 'Prof. Siti Aminah, M.T.',
                'peran' => Peran::SuperadminKaprodi,
                'jabatan' => 'Kepala Program Studi',
                'divisi_id' => null,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'sekretaris@biro.ac.id',
                'nim' => 'f11.2024.00034',
                'name' => 'Nadia Putri',
                'peran' => Peran::BhpSekretaris,
                'jabatan' => 'Sekretaris Umum',
                'divisi_id' => null,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'bendahara@biro.ac.id',
                'nim' => 'f11.2024.00051',
                'name' => 'Bagas Saputra',
                'peran' => Peran::BhpBendahara,
                'jabatan' => 'Bendahara Umum',
                'divisi_id' => null,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'kadiv.publika@biro.ac.id',
                'nim' => 'f11.2025.00108',
                'name' => 'Dimas Ardiansyah',
                'peran' => Peran::KetuaDivisi,
                'jabatan' => 'Ketua Divisi Publika',
                'divisi_id' => $divisiByKode['PUBLIKA']->id,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'kadiv.hrp@biro.ac.id',
                'nim' => 'f11.2025.00119',
                'name' => 'Salsa Maharani',
                'peran' => Peran::KetuaDivisi,
                'jabatan' => 'Ketua Divisi HRP',
                'divisi_id' => $divisiByKode['HRP']->id,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'kadiv.fundraising@biro.ac.id',
                'nim' => 'f11.2025.00142',
                'name' => 'Fajar Nugroho',
                'peran' => Peran::KetuaDivisi,
                'jabatan' => 'Ketua Divisi Fundraising',
                'divisi_id' => $divisiByKode['FUNDRAISING']->id,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'kadiv.ritek@biro.ac.id',
                'nim' => 'f11.2025.00167',
                'name' => 'Kevin Wijaya',
                'peran' => Peran::KetuaDivisi,
                'jabatan' => 'Ketua Divisi Ritek',
                'divisi_id' => $divisiByKode['RITEK']->id,
                'akun_jabatan' => true,
            ],
            [
                'email' => 'anggota@biro.ac.id',
                'nim' => 'f11.2026.00213',
                'name' => 'Alya Rahmawati',
                'peran' => Peran::Anggota,
                'jabatan' => 'Anggota',
                'divisi_id' => $divisiByKode['PUBLIKA']->id,
                'akun_jabatan' => false,
            ],
        ];

        foreach ($akunBawaan as $akun) {
            User::query()->updateOrCreate(
                ['email' => $akun['email']],
                [
                    'divisi_id' => $akun['divisi_id'],
                    'name' => $akun['name'],
                    'nim' => $akun['nim'],
                    'password' => $password,
                    'peran' => $akun['peran'],
                    'jabatan' => $akun['jabatan'],
                    'periode_aktif' => $periode,
                    'akun_jabatan' => $akun['akun_jabatan'],
                    'aktif' => true,
                    'email_verified_at' => now(),
                ]
            );
        }

        DB::table('pengaturan_sistem')->upsert(
            [
                [
                    'kunci' => 'absensi_wajib_wifi_kampus',
                    'nilai' => '0',
                    'keterangan' => 'Nonaktif selama pengembangan; aktifkan (1) saat produksi di Wi-Fi kampus.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'kunci' => 'periode_kepengurusan_aktif',
                    'nilai' => $periode,
                    'keterangan' => 'Label periode kepengurusan berjalan.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ],
            ['kunci'],
            ['nilai', 'keterangan', 'updated_at']
        );

        $sekretaris = User::query()->where('email', 'sekretaris@biro.ac.id')->first();

        if ($sekretaris !== null) {
            $agendaPleno = Agenda::query()->updateOrCreate(
                ['judul' => 'Rapat Pleno Kepengurusan Biro TI'],
                [
                    'divisi_id' => null,
                    'dibuat_oleh' => $sekretaris->id,
                    'nama_pembuat_snapshot' => $sekretaris->name,
                    'deskripsi' => 'Koordinasi program kerja lintas divisi dan evaluasi operasional.',
                    'lokasi' => 'Ruang Sekretariat Biro TI',
                    'waktu_mulai' => now()->subMinutes(30),
                    'waktu_selesai' => now()->addHours(4),
                    'perlu_pendaftaran' => false,
                    'status' => 'disetujui',
                ]
            );

            SesiAbsensi::query()->updateOrCreate(
                [
                    'agenda_id' => $agendaPleno->id,
                    'judul_sesi' => 'Sesi Presensi Pleno Utama',
                ],
                [
                    'dibuka_oleh' => $sekretaris->id,
                    'nama_pembuka_snapshot' => $sekretaris->name,
                    'waktu_buka' => now()->subMinutes(15),
                    'waktu_tutup' => now()->addHours(4),
                    'wajib_wifi_kampus' => false,
                    'kode_token' => null,
                    'aktif' => true,
                ]
            );
        }

        if (Schema::hasTable('pengumuman_dibaca')) {
            $kadivPublika = User::query()->where('email', 'kadiv.publika@biro.ac.id')->first();
            $anggotaPublika = User::query()->where('email', 'anggota@biro.ac.id')->first();
            $kadivRitek = User::query()->where('email', 'kadiv.ritek@biro.ac.id')->first();

            if ($kadivPublika !== null) {
                Pengumuman::query()->updateOrCreate(
                    ['judul' => 'Open Recruitment Anggota Baru Biro TI 2026'],
                    [
                        'divisi_id' => null,
                        'dibuat_oleh' => $kadivPublika->id,
                        'nama_pembuat_snapshot' => $kadivPublika->name,
                        'diterbitkan_oleh' => $kadivPublika->id,
                        'nama_penerbit_snapshot' => $kadivPublika->name,
                        'isi' => 'Pendaftaran anggota baru Biro TI dibuka untuk seluruh mahasiswa aktif. Silakan cek jadwal seleksi di portal publik.',
                        'cakupan' => Pengumuman::CAKUPAN_UMUM,
                        'status' => Pengumuman::STATUS_TERBIT,
                        'disematkan' => true,
                        'dipublikasikan_pada' => now()->subDay(),
                    ]
                );

                Pengumuman::query()->updateOrCreate(
                    ['judul' => 'Pembaruan SOP Kehadiran Kegiatan Internal Biro'],
                    [
                        'divisi_id' => null,
                        'dibuat_oleh' => $kadivPublika->id,
                        'nama_pembuat_snapshot' => $kadivPublika->name,
                        'diterbitkan_oleh' => $kadivPublika->id,
                        'nama_penerbit_snapshot' => $kadivPublika->name,
                        'isi' => 'Seluruh pengurus dan anggota wajib mengisi presensi melalui menu Presensi saat sesi dibuka.',
                        'cakupan' => Pengumuman::CAKUPAN_INTERNAL,
                        'status' => Pengumuman::STATUS_TERBIT,
                        'disematkan' => false,
                        'dipublikasikan_pada' => now()->subHours(6),
                    ]
                );
            }

            if ($anggotaPublika !== null) {
                Pengumuman::query()->updateOrCreate(
                    ['judul' => 'Draft Konten Media Sosial Bulan Ini'],
                    [
                        'divisi_id' => $divisiByKode['PUBLIKA']->id,
                        'dibuat_oleh' => $anggotaPublika->id,
                        'nama_pembuat_snapshot' => $anggotaPublika->name,
                        'isi' => 'Usulan kalender konten publikasi Divisi Publika untuk ditinjau Ketua Divisi Publika.',
                        'cakupan' => Pengumuman::CAKUPAN_DIVISI,
                        'status' => Pengumuman::STATUS_DRAFT,
                        'disematkan' => false,
                    ]
                );
            }

            if ($kadivRitek !== null) {
                Pengumuman::query()->updateOrCreate(
                    ['judul' => 'Internal Ritek: Jadwal Sprint Pengembangan Aplikasi'],
                    [
                        'divisi_id' => $divisiByKode['RITEK']->id,
                        'dibuat_oleh' => $kadivRitek->id,
                        'nama_pembuat_snapshot' => $kadivRitek->name,
                        'diterbitkan_oleh' => $kadivRitek->id,
                        'nama_penerbit_snapshot' => $kadivRitek->name,
                        'isi' => 'Pengumuman khusus internal Divisi Ritek yang tidak boleh terlihat oleh Divisi Publika maupun divisi lain.',
                        'cakupan' => Pengumuman::CAKUPAN_DIVISI,
                        'status' => Pengumuman::STATUS_TERBIT,
                        'disematkan' => false,
                        'dipublikasikan_pada' => now()->subHours(3),
                    ]
                );
            }
        }
    }
}
