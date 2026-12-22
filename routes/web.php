<?php

declare(strict_types=1);

use App\Http\Controllers\Absensi\AbsensiController;
use App\Http\Controllers\Absensi\PencatatanAbsensiController;
use App\Http\Controllers\Absensi\RekapAbsensiController;
use App\Http\Controllers\Agenda\AgendaController;
use App\Http\Controllers\Agenda\EksporAgendaController;
use App\Http\Controllers\Agenda\KelolaAgendaController;
use App\Http\Controllers\Agenda\PendaftaranAgendaController;
use App\Http\Controllers\AnggotaDivisi\AnggotaController;
use App\Http\Controllers\AnggotaDivisi\AnggotaDivisiController;
use App\Http\Controllers\AnggotaDivisi\DivisiController;
use App\Http\Controllers\AnggotaDivisi\PersetujuanHapusAnggotaController;
use App\Http\Controllers\ArsipDokumenController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KontenPublik\BukuPeriodeController;
use App\Http\Controllers\KontenPublik\GaleriKegiatanController;
use App\Http\Controllers\KontenPublik\KontenPublikController;
use App\Http\Controllers\KontenPublik\PengaturanSitusController;
use App\Http\Controllers\KontenPublik\PengurusIntiPublikController;
use App\Http\Controllers\KontenPublik\ProgramPublikController;
use App\Http\Controllers\KontenPublik\SubscriberPublikController;
use App\Http\Controllers\KontenPublik\TestimoniPublikController;
use App\Http\Controllers\KontenPublik\VisiMisiController;
use App\Http\Controllers\Pengumuman\KelolaPengumumanController;
use App\Http\Controllers\Pengumuman\PengumumanController;
use App\Http\Controllers\Pengumuman\PengumumanPublikController;
use App\Http\Controllers\Pengumuman\StatusPengumumanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\Proker\LpjController;
use App\Http\Controllers\Proker\PersetujuanProkerController;
use App\Http\Controllers\Proker\ProkerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/program', [BerandaController::class, 'program'])->name('program.index');

Route::prefix('pengumuman-publik')->name('pengumuman.publik.')->group(function (): void {
    Route::get('/', [PengumumanPublikController::class, 'index'])->name('index');
    Route::get('/{pengumuman}', [PengumumanPublikController::class, 'show'])->whereNumber('pengumuman')->name('show');
    Route::get('/{pengumuman}/lampiran', [PengumumanPublikController::class, 'lampiran'])->whereNumber('pengumuman')->name('lampiran');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/dashboard/superadmin', [DashboardController::class, 'superadmin'])
        ->middleware('grup:superadmin')
        ->name('dashboard.superadmin');

    Route::get('/dashboard/ketua', [DashboardController::class, 'ketua'])
        ->middleware('grup:ketua')
        ->name('dashboard.ketua');

    Route::get('/dashboard/bhp', [DashboardController::class, 'bhp'])
        ->middleware('grup:bhp')
        ->name('dashboard.bhp');

    Route::get('/dashboard/ketua-divisi', [DashboardController::class, 'ketuaDivisi'])
        ->middleware('grup:ketua-divisi')
        ->name('dashboard.ketua-divisi');

    Route::get('/dashboard/anggota', [DashboardController::class, 'anggota'])
        ->middleware('grup:anggota')
        ->name('dashboard.anggota');

    Route::prefix('absensi')->name('absensi.')->group(function (): void {
        Route::get('/', [AbsensiController::class, 'index'])->name('index');
        Route::post('/sesi', [AbsensiController::class, 'storeSesi'])->name('sesi.store');
        Route::patch('/pengaturan-wifi', [AbsensiController::class, 'updateWifi'])->name('wifi.update');
        Route::get('/sesi/{sesi}', [RekapAbsensiController::class, 'show'])->name('sesi.show');
        Route::get('/sesi/{sesi}/ekspor', [RekapAbsensiController::class, 'ekspor'])->name('sesi.ekspor');
        Route::get('/sesi/{sesi}/cetak', [RekapAbsensiController::class, 'cetak'])->name('sesi.cetak');
        Route::post('/sesi/{sesi}/hadir', [PencatatanAbsensiController::class, 'hadir'])
            ->middleware('throttle:15,1')
            ->name('hadir');
        Route::post('/sesi/{sesi}/manual', [PencatatanAbsensiController::class, 'catatManual'])->name('manual');
        Route::patch('/sesi/{sesi}/toggle', [AbsensiController::class, 'toggleSesi'])->name('sesi.toggle');
    });

    Route::prefix('anggota-divisi')->name('anggota-divisi.')->group(function (): void {
        Route::get('/', [AnggotaDivisiController::class, 'index'])->name('index');
        Route::get('/ekspor', [AnggotaDivisiController::class, 'ekspor'])->name('ekspor');
        Route::post('/divisi', [DivisiController::class, 'store'])->name('divisi.store');
        Route::put('/divisi/{divisi}', [DivisiController::class, 'update'])->name('divisi.update');
        Route::delete('/divisi/{divisi}', [DivisiController::class, 'destroy'])->name('divisi.destroy');

        Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
        Route::put('/anggota/{anggota}', [AnggotaController::class, 'update'])->name('anggota.update');
        Route::delete('/anggota/{anggota}', [AnggotaController::class, 'destroy'])->name('anggota.destroy');

        Route::post('/persetujuan-hapus/{persetujuan}/setujui', [PersetujuanHapusAnggotaController::class, 'setujui'])->name('hapus.setujui');
        Route::post('/persetujuan-hapus/{persetujuan}/tolak', [PersetujuanHapusAnggotaController::class, 'tolak'])->name('hapus.tolak');
    });

    Route::prefix('pengumuman')->name('pengumuman.')->group(function (): void {
        Route::get('/', [PengumumanController::class, 'index'])->name('index');
        Route::post('/', [KelolaPengumumanController::class, 'store'])->name('store');
        Route::get('/{pengumuman}', [PengumumanController::class, 'show'])->whereNumber('pengumuman')->name('show');
        Route::put('/{pengumuman}', [KelolaPengumumanController::class, 'update'])->whereNumber('pengumuman')->name('update');
        Route::post('/{pengumuman}/terbitkan', [StatusPengumumanController::class, 'terbitkan'])->whereNumber('pengumuman')->name('publish');
        Route::post('/{pengumuman}/arsipkan', [StatusPengumumanController::class, 'arsipkan'])->whereNumber('pengumuman')->name('archive');
        Route::delete('/{pengumuman}', [StatusPengumumanController::class, 'destroy'])->whereNumber('pengumuman')->name('destroy');
        Route::post('/{pengumuman}/pulihkan', [StatusPengumumanController::class, 'pulihkan'])->whereNumber('pengumuman')->name('restore');
        Route::get('/{pengumuman}/lampiran', [PengumumanController::class, 'unduhLampiran'])->whereNumber('pengumuman')->name('lampiran');
    });

    Route::prefix('agenda')->name('agenda.')->group(function (): void {
        Route::get('/', [AgendaController::class, 'index'])->name('index');
        Route::get('/ekspor', [EksporAgendaController::class, 'ekspor'])->name('ekspor');
        Route::post('/', [KelolaAgendaController::class, 'store'])->name('store');
        Route::put('/{agenda}', [KelolaAgendaController::class, 'update'])->whereNumber('agenda')->name('update');
        Route::delete('/{agenda}', [KelolaAgendaController::class, 'destroy'])->whereNumber('agenda')->name('destroy');
        Route::post('/{agenda}/daftar', [PendaftaranAgendaController::class, 'daftar'])->whereNumber('agenda')->name('daftar');
        Route::delete('/{agenda}/daftar', [PendaftaranAgendaController::class, 'batalDaftar'])->whereNumber('agenda')->name('batal-daftar');
        Route::get('/{agenda}/pendaftar/ekspor', [EksporAgendaController::class, 'eksporPendaftar'])->whereNumber('agenda')->name('pendaftar.ekspor');
    });

    Route::prefix('arsip-dokumen')->name('arsip-dokumen.')->group(function (): void {
        Route::get('/', [ArsipDokumenController::class, 'index'])->name('index');
        Route::post('/', [ArsipDokumenController::class, 'store'])->name('store');
        Route::get('/{arsip}/unduh', [ArsipDokumenController::class, 'unduh'])->whereNumber('arsip')->name('unduh');
        Route::delete('/{arsip}', [ArsipDokumenController::class, 'destroy'])->whereNumber('arsip')->name('destroy');
    });

    Route::prefix('proker')->name('proker.')->group(function (): void {
        Route::get('/', [ProkerController::class, 'index'])->name('index');
        Route::get('/ekspor', [ProkerController::class, 'ekspor'])->name('ekspor');
        Route::post('/', [ProkerController::class, 'store'])->name('store');
        Route::get('/{proker}', [ProkerController::class, 'show'])->whereNumber('proker')->name('show');
        Route::put('/{proker}', [ProkerController::class, 'update'])->whereNumber('proker')->name('update');
        Route::delete('/{proker}', [ProkerController::class, 'destroy'])->whereNumber('proker')->name('destroy');
        Route::post('/{proker}/ajukan', [ProkerController::class, 'ajukan'])->whereNumber('proker')->name('ajukan');
        Route::get('/{proker}/proposal', [ProkerController::class, 'unduhProposal'])->whereNumber('proker')->name('proposal');
        Route::post('/{proker}/keputusan', [PersetujuanProkerController::class, 'putuskanProker'])->whereNumber('proker')->name('keputusan');

        Route::post('/{proker}/lpj', [LpjController::class, 'store'])->whereNumber('proker')->name('lpj.store');
        Route::put('/lpj/{lpj}', [LpjController::class, 'update'])->whereNumber('lpj')->name('lpj.update');
        Route::post('/lpj/{lpj}/ajukan', [LpjController::class, 'ajukan'])->whereNumber('lpj')->name('lpj.ajukan');
        Route::get('/lpj/{lpj}/berkas', [LpjController::class, 'unduhBerkas'])->whereNumber('lpj')->name('lpj.berkas');
        Route::post('/lpj/{lpj}/keputusan', [PersetujuanProkerController::class, 'putuskanLpj'])->whereNumber('lpj')->name('lpj.keputusan');
    });

    Route::prefix('konten-publik')->name('konten-publik.')->group(function (): void {
        Route::get('/', [KontenPublikController::class, 'index'])->name('index');

        Route::post('/program', [ProgramPublikController::class, 'store'])->name('program.store');
        Route::put('/program/{program}', [ProgramPublikController::class, 'update'])->whereNumber('program')->name('program.update');
        Route::delete('/program/{program}', [ProgramPublikController::class, 'destroy'])->whereNumber('program')->name('program.destroy');

        Route::post('/testimoni', [TestimoniPublikController::class, 'store'])->name('testimoni.store');
        Route::put('/testimoni/{testimoni}', [TestimoniPublikController::class, 'update'])->whereNumber('testimoni')->name('testimoni.update');
        Route::delete('/testimoni/{testimoni}', [TestimoniPublikController::class, 'destroy'])->whereNumber('testimoni')->name('testimoni.destroy');

        Route::patch('/subscriber/{subscriber}/toggle', [SubscriberPublikController::class, 'toggle'])->whereNumber('subscriber')->name('subscriber.toggle');
        Route::delete('/subscriber/{subscriber}', [SubscriberPublikController::class, 'destroy'])->whereNumber('subscriber')->name('subscriber.destroy');
        Route::get('/subscriber/ekspor', [SubscriberPublikController::class, 'ekspor'])->name('subscriber.ekspor');

        Route::post('/buku', [BukuPeriodeController::class, 'store'])->name('buku.store');
        Route::put('/buku/{buku}', [BukuPeriodeController::class, 'update'])->whereNumber('buku')->name('buku.update');
        Route::delete('/buku/{buku}', [BukuPeriodeController::class, 'destroy'])->whereNumber('buku')->name('buku.destroy');
        Route::post('/buku/{buku}/impor-aktif', [BukuPeriodeController::class, 'imporAktif'])->whereNumber('buku')->name('buku.impor-aktif');
        Route::post('/buku/{buku}/anggota', [BukuPeriodeController::class, 'storeAnggota'])->whereNumber('buku')->name('buku.anggota.store');
        Route::put('/buku/{buku}/anggota/{anggota}', [BukuPeriodeController::class, 'updateAnggota'])->whereNumber('buku')->whereNumber('anggota')->name('buku.anggota.update');
        Route::delete('/buku/{buku}/anggota/{anggota}', [BukuPeriodeController::class, 'destroyAnggota'])->whereNumber('buku')->whereNumber('anggota')->name('buku.anggota.destroy');

        Route::get('/pengaturan-situs', [PengaturanSitusController::class, 'edit'])->name('situs.edit');
        Route::put('/pengaturan-situs', [PengaturanSitusController::class, 'update'])->name('situs.update');
        Route::delete('/pengaturan-situs/gambar/{slot}', [PengaturanSitusController::class, 'hapusGambar'])->whereIn('slot', ['hero'])->name('situs.gambar.destroy');

        Route::get('/visi-misi', [VisiMisiController::class, 'index'])->name('visi-misi.index');
        Route::post('/visi-misi', [VisiMisiController::class, 'store'])->name('visi-misi.store');
        Route::put('/visi-misi/{visiMisi}', [VisiMisiController::class, 'update'])->whereNumber('visiMisi')->name('visi-misi.update');
        Route::delete('/visi-misi/{visiMisi}', [VisiMisiController::class, 'destroy'])->whereNumber('visiMisi')->name('visi-misi.destroy');

        Route::get('/galeri', [GaleriKegiatanController::class, 'index'])->name('galeri.index');
        Route::post('/galeri', [GaleriKegiatanController::class, 'store'])->name('galeri.store');
        Route::put('/galeri/{galeri}', [GaleriKegiatanController::class, 'update'])->whereNumber('galeri')->name('galeri.update');
        Route::delete('/galeri/{galeri}', [GaleriKegiatanController::class, 'destroy'])->whereNumber('galeri')->name('galeri.destroy');

        Route::get('/pengurus-inti', [PengurusIntiPublikController::class, 'index'])->name('pengurus-inti.index');
        Route::post('/pengurus-inti', [PengurusIntiPublikController::class, 'store'])->name('pengurus-inti.store');
        Route::post('/pengurus-inti/impor-aktif', [PengurusIntiPublikController::class, 'imporAktif'])->name('pengurus-inti.impor-aktif');
        Route::put('/pengurus-inti/{pengurusInti}', [PengurusIntiPublikController::class, 'update'])->whereNumber('pengurusInti')->name('pengurus-inti.update');
        Route::delete('/pengurus-inti/{pengurusInti}', [PengurusIntiPublikController::class, 'destroy'])->whereNumber('pengurusInti')->name('pengurus-inti.destroy');
    });

    Route::prefix('profil')->name('profil.')->group(function (): void {
        Route::get('/', [ProfilController::class, 'edit'])->name('edit');
        Route::post('/foto', [ProfilController::class, 'updateFoto'])->name('foto.update');
        Route::delete('/foto', [ProfilController::class, 'destroyFoto'])->name('foto.destroy');
        Route::put('/kontak', [ProfilController::class, 'updateKontak'])->name('kontak.update');
        Route::put('/sandi', [ProfilController::class, 'updateSandi'])
            ->middleware('throttle:6,1')
            ->name('sandi.update');
    });
});
