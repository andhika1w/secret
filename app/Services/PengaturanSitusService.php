<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PengaturanSistem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Mengelola konfigurasi konten & identitas situs publik berbasis tabel pengaturan_sistem.
 * Seluruh nilai di-cache sebagai array primitif agar aman dengan serializable_classes => false.
 */
class PengaturanSitusService
{
    public const CACHE_KEY = 'publik:pengaturan_situs:v1';

    /** @var array<string, string> */
    public const DEFAULTS = [
        // Identitas & Navbar / Footer
        'situs_nama' => 'BIRO TI',
        'situs_tagline' => 'Kuatkan Sinergi, Gerakkan Aksi',
        'situs_footer_deskripsi' => 'Organisasi mahasiswa tingkat program studi yang menjadi wadah kolaborasi riset, rekayasa perangkat lunak, kaderisasi, dan keterbukaan informasi bagi mahasiswa informatika.',

        // Hero Beranda
        'situs_hero_badge' => 'Selamat Datang di Biro TI',
        'situs_hero_judul_aksen' => 'Memberdayakan',
        'situs_hero_judul_utama' => 'Calon Pemimpin',
        'situs_hero_judul_italic' => 'Teknologi',
        'situs_hero_judul_akhir' => 'Masa Depan',
        'situs_hero_deskripsi' => 'Wadah resmi mahasiswa informatika untuk berkolaborasi dalam riset, rekayasa perangkat lunak, kaderisasi pengurus, dan pelayanan informasi publik yang transparan.',
        'situs_hero_marquee' => 'BIRO TI • ORGANISASI MAHASISWA INFORMATIKA • PERIODE 2026/2027 •',
        'situs_hero_gambar' => '',

        // Tentang Kami & Statistik Kustom
        'situs_tentang_deskripsi' => 'Biro Teknologi Informasi (Biro TI) adalah organisasi mahasiswa tingkat program studi yang berfokus pada pengembangan kompetensi rekayasa perangkat lunak, kaderisasi pengurus, dan pelayanan informasi terbuka.',
        'situs_stat_anggota_override' => '',
        'situs_stat_divisi_override' => '',
        'situs_stat_program_override' => '',
        'situs_stat_pengumuman_override' => '',

        // Kontak & Media Sosial
        'situs_alamat' => 'Gedung Fakultas Ilmu Komputer Lt. 2, Ruang Sekretariat Biro TI',
        'situs_email' => 'sekretariat@biroti.ac.id',
        'situs_instagram' => 'https://instagram.com',
        'situs_linkedin' => 'https://linkedin.com',
        'situs_github' => 'https://github.com',

        // Hero Halaman Profil (/profil-biro)
        'situs_profil_badge' => 'Kabinet Biro TI · 2026/2027',
        'situs_profil_judul_aksen' => 'Kekuatan Kami',
        'situs_profil_judul_utama' => 'Ada Pada Tim Kami',
        'situs_profil_deskripsi' => 'Kami persembahkan jajaran pengurus Biro TI yang berdedikasi!',
        'situs_profil_subdeskripsi' => 'Bersama, kita kuatkan formasi dan wujudkan aksi nyata!',
        'situs_profil_gambar' => '',
    ];

    /** @var array<string, string> */
    public const SLOT_GAMBAR = [
        'hero' => 'situs_hero_gambar',
        'profil' => 'situs_profil_gambar',
    ];

    /**
     * @return array<string, string>
     */
    public static function semua(): array
    {
        try {
            /** @var array<string, string> $nilai */
            $nilai = Cache::remember(self::CACHE_KEY, 300, static function (): array {
                $hasil = self::DEFAULTS;
                $rows = PengaturanSistem::query()
                    ->whereIn('kunci', array_keys(self::DEFAULTS))
                    ->pluck('nilai', 'kunci');

                foreach ($rows as $kunci => $val) {
                    if ($val !== null) {
                        $hasil[(string) $kunci] = (string) $val;
                    }
                }

                return $hasil;
            });

            return $nilai + self::DEFAULTS;
        } catch (QueryException) {
            return self::DEFAULTS;
        }
    }

    public static function nilai(string $kunci): string
    {
        $semua = self::semua();

        return $semua[$kunci] ?? (self::DEFAULTS[$kunci] ?? '');
    }

    public static function urlGambar(string $kunci, string $fallbackAsset = 'images/hero-beranda-1600.webp'): string
    {
        $path = trim(self::nilai($kunci));

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            return asset('storage/'.ltrim($path, '/'));
        }

        return asset($fallbackAsset);
    }

    public static function gambarKustomAda(string $kunci): bool
    {
        $path = trim(self::nilai($kunci));

        return $path !== '' && Storage::disk('public')->exists($path);
    }

    public static function urlAman(?string $url): ?string
    {
        $bersih = trim((string) $url);

        if ($bersih === '') {
            return null;
        }

        $scheme = strtolower((string) parse_url($bersih, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $bersih;
    }

    public static function bersihkanCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Daftar fallback poin Visi & Misi bila tabel visi_misi_publik masih kosong.
     *
     * @return array{visi: list<string>, misi: list<string>}
     */
    public static function defaultVisiMisi(): array
    {
        return [
            'misi' => [
                'Menyelenggarakan pelatihan teknis, studi kasus, dan pendampingan kompetisi teknologi secara berkala.',
                'Memperkuat kaderisasi inklusif agar setiap anggota bertumbuh sesuai minat divisi.',
                'Menghadirkan keterbukaan program, agenda, dan arsip publik melalui portal digital.',
                'Membangun sinergi aktif bersama dosen, alumni, komunitas teknologi, dan mitra industri.',
            ],
            'visi' => [
                'Menjadi pusat kolaborasi mahasiswa informatika yang unggul dalam riset dan rekayasa teknologi terapan.',
                'Mewujudkan tata kelola organisasi mahasiswa yang modern, transparan, dan akuntabel secara digital.',
                'Menghadirkan kontribusi nyata bagi sivitas akademika dan masyarakat luas melalui karya inovatif.',
            ],
        ];
    }
}
