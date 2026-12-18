<p align="center">
  <img src="public/images/logo-biro-ti.png" alt="Logo Biro TI" width="96">
</p>

<h1 align="center">Portal Biro TI</h1>

<p align="center">
  Sistem Informasi Manajemen Organisasi Mahasiswa: presensi, agenda, program kerja &amp; LPJ berjenjang, pengumuman, arsip, dan situs publik dalam satu aplikasi.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
  <img src="https://img.shields.io/badge/Alpine.js-3-8BC0D0?logo=alpinedotjs&logoColor=white" alt="Alpine.js 3">
  <img src="https://img.shields.io/badge/Vite-8-646CFF?logo=vite&logoColor=white" alt="Vite 8">
  <img src="https://img.shields.io/badge/License-MIT-green" alt="MIT License">
</p>

---

## Daftar Isi

- [Tentang Proyek](#tentang-proyek)
- [Fitur Utama](#fitur-utama)
- [Peran &amp; Hak Akses](#peran--hak-akses)
- [Teknologi](#teknologi)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Instalasi](#instalasi)
- [Akun Demo](#akun-demo)
- [Menjalankan Pengujian](#menjalankan-pengujian)
- [Struktur Direktori](#struktur-direktori)
- [Deploy ke Produksi](#deploy-ke-produksi)
- [Keamanan](#keamanan)
- [Lisensi](#lisensi)

## Tentang Proyek

**Portal Biro TI** adalah aplikasi web berbasis Laravel untuk mengelola operasional organisasi mahasiswa tingkat program studi. Aplikasi ini terbagi menjadi dua bagian:

1. **Situs publik** — beranda, profil pengurus, program kerja, pengumuman publik, testimoni, FAQ, dan buletin.
2. **Portal internal** — dashboard per peran untuk mengelola presensi, agenda, proker/LPJ, anggota, pengumuman, dan arsip dokumen.

## Fitur Utama

### Presensi & Sesi Kehadiran
- Buka sesi presensi **mandiri** atau **terkait agenda**, dengan kode token opsional.
- **Validasi Wi-Fi kampus** berbasis daftar IP/CIDR, lengkap dengan tombol *Masukkan IP Saat Ini*.
- Rekap kehadiran per sesi (Hadir, Izin/Sakit, Belum/Alfa), koreksi manual, dan isolasi data per divisi.
- Ekspor rekap ke **Excel (.xlsx)** dan cetak **Berita Acara & Daftar Hadir A4**.

### Kalender & Agenda Kegiatan
- Kalender bulanan dengan filter cakupan divisi, jenis agenda, kata kunci, dan "Ditunjuk ke saya".
- Penunjukan (tag) anggota, pendaftaran peserta dengan kuota, serta pembatalan pendaftaran.
- Ekspor daftar agenda & pendaftar ke Excel.
- Widget kalender tampil di dashboard seluruh peran sesuai visibilitasnya.

### Program Kerja & LPJ Berjenjang
- Pengajuan proker oleh Ketua Divisi dengan unggahan hingga **3 berkas proposal**.
- Alur persetujuan proker 4 tahap: **Verifikasi BHP → Ketua → Pembimbing Biro → Kaprodi**.
- LPJ hanya dapat diajukan setelah proker disetujui final, dengan alur **Verifikasi BHP → Ketua**.
- Catatan revisi wajib; pengajuan ulang langsung kembali ke tahap yang meminta revisi.
- Lencana antrean dan banner "Giliran Saya" pada sidebar dan dashboard.

### Anggota, Divisi & Organisasi
- CRUD anggota dan divisi, ekspor data anggota, serta persetujuan penghapusan anggota oleh Superadmin.
- Buku anggota per periode kepengurusan.
- Log aktivitas (jejak audit) lintas modul.

### Pengumuman, Arsip & Konten Publik
- Pengumuman internal dengan cakupan (biro/divisi), sematkan, penjadwalan, dan status dibaca.
- Arsip dokumen dengan hak unggah sesuai lingkup peran.
- Pengelolaan konten publik: program, testimoni, FAQ, dan pelanggan buletin.

## Peran & Hak Akses

| Peran | Dashboard | Wewenang Utama |
|---|---|---|
| **Superadmin** (Pembimbing Biro &amp; Kaprodi) | `/dashboard/superadmin` | Pengawas tertinggi, persetujuan proker tahap akhir, persetujuan hapus anggota, log audit. Tidak wajib presensi. |
| **Ketua** | `/dashboard/ketua` | Kelola operasional, anggota &amp; divisi, sesi presensi, agenda lintas divisi, persetujuan proker/LPJ. |
| **BHP – Sekretaris** | `/dashboard/bhp` | Kelola sesi presensi &amp; Wi-Fi kampus, verifikasi proker/LPJ, arsip lintas divisi. |
| **BHP – Bendahara** | `/dashboard/bhp` | Verifikasi anggaran proker &amp; realisasi LPJ, pantau rekap kehadiran. |
| **Ketua Divisi** | `/dashboard/ketua-divisi` | Ajukan proker &amp; LPJ, kelola agenda divisi, pantau anggota &amp; presensi divisinya sendiri. |
| **Anggota** | `/dashboard/anggota` | Isi presensi, lihat agenda &amp; pengumuman, daftar kegiatan, kelola profil. |

Hak akses didefinisikan terpusat pada enum [`app/Enums/Peran.php`](app/Enums/Peran.php).

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Frontend | Blade, Tailwind CSS v4, Alpine.js 3, Vite 8 |
| Basis Data | MySQL/MariaDB (produksi), SQLite (pengujian) |
| Pengujian | PHPUnit 12 |
| Kualitas Kode | Laravel Pint |

## Persyaratan Sistem

- PHP **8.3** atau lebih baru dengan ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, dan `zip`
- Composer 2
- Node.js 20+ dan npm
- MySQL 8 / MariaDB 10.6+ (atau SQLite untuk pengembangan cepat)

> Pengguna Windows dapat memakai [Laragon](https://laragon.org/) yang sudah menyertakan PHP, MySQL, dan Node.js.

## Instalasi

```bash
# 1. Klon repositori
git clone https://github.com/<username>/<nama-repo>.git
cd <nama-repo>

# 2. Pasang dependensi
composer install
npm install

# 3. Siapkan berkas lingkungan
cp .env.example .env   # atau buat .env secara manual (lihat contoh di bawah)
php artisan key:generate

# 4. Migrasi & isi data awal
php artisan migrate --seed

# 5. Tautkan storage publik (untuk foto profil & lampiran)
php artisan storage:link

# 6. Build aset frontend
npm run build

# 7. Jalankan server pengembangan
php artisan serve
```

Buka `http://127.0.0.1:8000` di peramban.

### Contoh konfigurasi `.env` minimal

```dotenv
APP_NAME="Portal Biro TI"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=biro_ti
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

> Selama pengembangan, gunakan `npm run dev` agar perubahan Blade/CSS langsung termuat tanpa build ulang.

## Akun Demo

Seeder `OrganisasiSeeder` membuat akun contoh berikut. Login dapat menggunakan **email atau NIM**, dengan kata sandi bawaan `password`.

| Peran | Email |
|---|---|
| Pembimbing Biro (Superadmin) | `pembimbing@biro.ac.id` |
| Kaprodi (Superadmin) | `kaprodi@biro.ac.id` |
| Ketua | `ketua@biro.ac.id` |
| Sekretaris (BHP) | `sekretaris@biro.ac.id` |
| Bendahara (BHP) | `bendahara@biro.ac.id` |
| Ketua Divisi Publika | `kadiv.publika@biro.ac.id` |
| Ketua Divisi HRP | `kadiv.hrp@biro.ac.id` |
| Ketua Divisi Fundraising | `kadiv.fundraising@biro.ac.id` |
| Ketua Divisi Ritek | `kadiv.ritek@biro.ac.id` |
| Anggota | `anggota@biro.ac.id` |

> [!CAUTION]
> Akun demo hanya untuk pengembangan lokal. **Jangan** menjalankan seeder ini di server produksi, atau segera ganti seluruh kata sandi setelah seeding.

## Menjalankan Pengujian

Pengujian memakai SQLite in-memory, sehingga ekstensi `pdo_sqlite` harus aktif.

```bash
php artisan test
```

Menjalankan kelompok pengujian tertentu:

```bash
php artisan test --filter=AbsensiTest
php artisan test tests/Feature/Proker
```

> Jika `pdo_sqlite` tidak aktif secara default (misalnya di Laragon), jalankan:
> `php -d extension=pdo_sqlite vendor/bin/phpunit`

## Struktur Direktori

```text
app/
├── Enums/Peran.php              # Definisi peran & hak akses terpusat
├── Http/
│   ├── Controllers/             # Absensi, Agenda, Proker, Anggota, Pengumuman, Publik, dll.
│   └── Middleware/              # SecurityHeaders, EnsureAkunAktif
├── Models/                      # Eloquent model (User, Agenda, SesiAbsensi, Proker, Lpj, ...)
└── Services/                    # PersetujuanBerjenjangService, WifiKampusValidator, DashboardDataService
database/
├── migrations/
└── seeders/                     # OrganisasiSeeder, LandingPageSeeder
resources/
├── css/app.css                  # Token desain & Tailwind CSS v4
└── views/
    ├── layouts/                 # Kerangka portal, sidebar per peran, layout publik
    ├── dashboard/               # Dashboard 5 peran
    ├── absensi/                 # Presensi, rekap, cetak berita acara
    ├── agenda/                  # Kalender, daftar agenda, modal
    └── proker/                  # Proker & LPJ berjenjang
routes/web.php
tests/Feature/                   # Pengujian fitur per modul
```

## Deploy ke Produksi

1. Atur `.env` produksi:
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://domain-anda.ac.id
   ```
2. Pasang dependensi tanpa paket pengembangan dan optimalkan:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. Arahkan *document root* web server ke folder `public/`.
4. Jika server berada di balik Nginx/Cloudflare, sesuaikan konfigurasi proksi tepercaya pada `config/trustedproxy.php` agar deteksi IP untuk validasi Wi-Fi kampus akurat.

Folder `tests/`, `node_modules/`, dan berkas pengembangan lain tidak diperlukan di server produksi.

## Keamanan

- Middleware **SecurityHeaders**: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy`, dan `Strict-Transport-Security` saat HTTPS.
- Pemaksaan HTTPS dan pengamanan `APP_DEBUG` di lingkungan produksi.
- Middleware **EnsureAkunAktif** langsung mengeluarkan akun yang dinonaktifkan.
- Otorisasi berbasis peran dan isolasi data per divisi pada setiap modul.
- Proteksi CSRF bawaan Laravel dan pembatasan percobaan login.

Jika menemukan celah keamanan, mohon laporkan secara pribadi kepada pengelola repositori dan jangan membukanya sebagai *issue* publik.

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).

---

<p align="center">
  Dibuat untuk <strong>Biro Teknologi Informasi</strong> &middot; <em>Kuatkan Sinergi, Gerakkan Aksi</em>
</p>
