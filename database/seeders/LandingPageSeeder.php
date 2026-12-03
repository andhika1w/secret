<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Divisi;
use App\Models\Faq;
use App\Models\Program;
use App\Models\Testimoni;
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
                'unggulan' => true,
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

        $daftarTestimoni = [
            [
                'nama' => 'Nadia Kusuma Putri',
                'jabatan' => 'Alumni & Perekayasa Perangkat Lunak',
                'angkatan' => '2022',
                'isi' => 'Pengalaman mengelola proyek nyata dan presentasi teknis di Biro TI menjadi bekal terbesar saya saat menghadapi wawancara kerja pertama di bidang teknologi.',
                'urutan' => 1,
            ],
            [
                'nama' => 'Rizky Pratama',
                'jabatan' => 'Ketua Divisi Riset & Teknologi',
                'angkatan' => '2024',
                'isi' => 'Lingkungan diskusi di sini sangat terbuka. Setiap anggota bebas mengusulkan ide riset baru dan langsung mendapat bimbingan dari rekan lintas angkatan.',
                'urutan' => 2,
            ],
            [
                'nama' => 'Salsabila Maharani',
                'jabatan' => 'Sekretaris Umum Periode Sebelumnya',
                'angkatan' => '2023',
                'isi' => 'Biro TI mengajarkan disiplin administrasi, manajemen waktu, dan kolaborasi tim yang rapi melalui sistem portal digital yang transparan.',
                'urutan' => 3,
            ],
            [
                'nama' => 'Bagas Aditya Nugraha',
                'jabatan' => 'Anggota Divisi Publika',
                'angkatan' => '2025',
                'isi' => 'Sejak semester awal saya diberi kepercayaan merancang kampanye informasi dan dokumentasi acara besar kampus sehingga portofolio berkembang cepat.',
                'urutan' => 4,
            ],
            [
                'nama' => 'Aulia Rahman',
                'jabatan' => 'Alumni & Analis Sistem',
                'angkatan' => '2021',
                'isi' => 'Jejaring persaudaraan dan kebiasaan berbagi ilmu di Biro TI tetap terasa hingga setelah lulus. Banyak peluang kolaborasi proyek bermula dari sini.',
                'urutan' => 5,
            ],
        ];

        foreach ($daftarTestimoni as $item) {
            Testimoni::query()->updateOrCreate(
                ['nama' => $item['nama'], 'jabatan' => $item['jabatan']],
                [
                    ...$item,
                    'aktif' => true,
                ],
            );
        }

        $daftarFaq = [
            [
                'pertanyaan' => 'Siapa saja yang dapat bergabung menjadi anggota Biro TI?',
                'jawaban' => 'Seluruh mahasiswa aktif Program Studi Informatika dari berbagai angkatan dapat mendaftar saat masa rekrutmen terbuka diumumkan melalui portal pengumuman resmi.',
                'kategori' => 'Keanggotaan',
                'urutan' => 1,
            ],
            [
                'pertanyaan' => 'Bagaimana cara mendaftar dan memantau jadwal rekrutmen pengurus?',
                'jawaban' => 'Informasi jadwal, persyaratan berkas, dan tahapan seleksi selalu dipublikasikan di halaman Pengumuman Publik serta dikirimkan melalui buletin surel bagi pelanggan.',
                'kategori' => 'Keanggotaan',
                'urutan' => 2,
            ],
            [
                'pertanyaan' => 'Apakah mahasiswa baru tanpa pengalaman pemrograman boleh ikut kegiatan?',
                'jawaban' => 'Tentu boleh. Program pelatihan dan kelas bimbingan disusun berjenjang mulai dari tingkat dasar sehingga mahasiswa baru dapat belajar bersama dari nol.',
                'kategori' => 'Program',
                'urutan' => 3,
            ],
            [
                'pertanyaan' => 'Apa perbedaan halaman publik dengan Portal Internal Biro TI?',
                'jawaban' => 'Halaman publik terbuka untuk umum guna melihat profil, program kerja, dan pengumuman resmi. Portal Internal digunakan oleh anggota dan pengurus terdaftar untuk presensi, kalender agenda, dan arsip dokumen.',
                'kategori' => 'Portal',
                'urutan' => 4,
            ],
            [
                'pertanyaan' => 'Bagaimana cara mengajukan kerja sama media atau kegiatan bersama Biro TI?',
                'jawaban' => 'Silakan kirimkan proposal singkat atau surat permohonan kerja sama melalui alamat surel resmi sekretariat@biroti.ac.id untuk ditindaklanjuti oleh pengurus harian.',
                'kategori' => 'Kolaborasi',
                'urutan' => 5,
            ],
        ];

        foreach ($daftarFaq as $item) {
            Faq::query()->updateOrCreate(
                ['pertanyaan' => $item['pertanyaan']],
                [
                    ...$item,
                    'aktif' => true,
                ],
            );
        }
    }
}
