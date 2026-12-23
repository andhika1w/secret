<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Divisi;
use App\Models\Program;
use Illuminate\Database\Seeder;

class LandingPageSeeder extends Seeder
{
    public function run(): void
    {
        $divisiByKode = Divisi::query()
            ->pluck('id', 'kode')
            ->mapWithKeys(static fn (int $id, string $kode): array => [strtoupper($kode) => $id]);

        $daftarProgram = [
            [
                'slug' => 'sekolah-rekayasa-perangkat-lunak',
                'divisi_kode' => 'RITEK',
                'judul' => 'Sekolah Rekayasa Perangkat Lunak',
                'kategori' => 'Akademik & Riset',
                'ringkasan' => 'Pelatihan intensif pemrograman web modern, manajemen basis data, dan kolaborasi Git bersama praktisi serta senior untuk mahasiswa informatika.',
                'periode' => '2026/2027',
                'status' => 'berjalan',
                'unggulan' => true,
                'urutan' => 1,
            ],
            [
                'slug' => 'latihan-kepemimpinan-dan-kaderisasi',
                'divisi_kode' => 'HRP',
                'judul' => 'Latihan Kepemimpinan & Kaderisasi',
                'kategori' => 'Kaderisasi',
                'ringkasan' => 'Program pembinaan terstruktur bagi calon pengurus baru guna membentuk karakter kepemimpinan, komunikasi tim, dan tata kelola organisasi.',
                'periode' => '2026/2027',
                'status' => 'berjalan',
                'unggulan' => true,
                'urutan' => 2,
            ],
            [
                'slug' => 'festival-inovasi-digital-kampus',
                'divisi_kode' => 'PUBLIKA',
                'judul' => 'Festival Inovasi Digital Kampus',
                'kategori' => 'Kompetisi & Seminar',
                'ringkasan' => 'Pameran karya aplikasi mahasiswa, seminar teknologi nasional, serta kompetisi desain antarmuka dan pengembangan produk digital.',
                'periode' => '2026/2027',
                'status' => 'terjadwal',
                'unggulan' => true,
                'urutan' => 3,
            ],
            [
                'slug' => 'desa-binaan-literasi-digital',
                'divisi_kode' => 'FUNDRAISING',
                'judul' => 'Desa Binaan & Literasi Digital',
                'kategori' => 'Pengabdian Masyarakat',
                'ringkasan' => 'Pendampingan pemanfaatan perangkat digital bagi pelaku usaha lokal dan sekolah mitra sekitar kampus secara berkelanjutan.',
                'periode' => '2026/2027',
                'status' => 'terjadwal',
                'unggulan' => false,
                'urutan' => 4,
            ],
            [
                'slug' => 'klinik-tugas-akhir-dan-portofolio',
                'divisi_kode' => 'RITEK',
                'judul' => 'Klinik Tugas Akhir & Portofolio',
                'kategori' => 'Akademik & Riset',
                'ringkasan' => 'Sesi bedah arsitektur proyek, tinjauan kode terbuka, dan penyusunan portofolio karier bagi mahasiswa tingkat menengah hingga akhir.',
                'periode' => '2026/2027',
                'status' => 'berjalan',
                'unggulan' => false,
                'urutan' => 5,
            ],
            [
                'slug' => 'buletin-digital-dan-arsip-terbuka',
                'divisi_kode' => 'PUBLIKA',
                'judul' => 'Buletin Digital & Arsip Terbuka',
                'kategori' => 'Publikasi',
                'ringkasan' => 'Penerbitan dokumentasi kegiatan, rilis resmi organisasi, dan majalah teknologi mahasiswa yang dapat diakses publik.',
                'periode' => '2026/2027',
                'status' => 'selesai',
                'unggulan' => false,
                'urutan' => 6,
            ],
        ];

        foreach ($daftarProgram as $item) {
            $divisiId = $divisiByKode->get($item['divisi_kode']);
            unset($item['divisi_kode']);

            Program::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    ...$item,
                    'divisi_id' => $divisiId,
                    'aktif' => true,
                ],
            );
        }
    }
}
