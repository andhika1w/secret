<?php

declare(strict_types=1);

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\AnggotaDivisiController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->peran->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::prefix('pengumuman-publik')->name('pengumuman.publik.')->group(function (): void {
    Route::get('/', [PengumumanController::class, 'publikIndex'])->name('index');
    Route::get('/{pengumuman}', [PengumumanController::class, 'publikShow'])->name('show');
    Route::get('/{pengumuman}/lampiran', [PengumumanController::class, 'publikLampiran'])->name('lampiran');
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
        Route::get('/sesi/{sesi}', [AbsensiController::class, 'show'])->name('sesi.show');
        Route::post('/sesi/{sesi}/hadir', [AbsensiController::class, 'hadir'])->name('hadir');
        Route::post('/sesi/{sesi}/manual', [AbsensiController::class, 'catatManual'])->name('manual');
        Route::patch('/sesi/{sesi}/toggle', [AbsensiController::class, 'toggleSesi'])->name('sesi.toggle');
    });

    Route::prefix('anggota-divisi')->name('anggota-divisi.')->group(function (): void {
        Route::get('/', [AnggotaDivisiController::class, 'index'])->name('index');
        Route::post('/divisi', [AnggotaDivisiController::class, 'storeDivisi'])->name('divisi.store');
        Route::put('/divisi/{divisi}', [AnggotaDivisiController::class, 'updateDivisi'])->name('divisi.update');
        Route::delete('/divisi/{divisi}', [AnggotaDivisiController::class, 'destroyDivisi'])->name('divisi.destroy');

        Route::post('/anggota', [AnggotaDivisiController::class, 'storeAnggota'])->name('anggota.store');
        Route::put('/anggota/{anggota}', [AnggotaDivisiController::class, 'updateAnggota'])->name('anggota.update');
        Route::delete('/anggota/{anggota}', [AnggotaDivisiController::class, 'destroyAnggota'])->name('anggota.destroy');

        Route::post('/persetujuan-hapus/{persetujuan}/setujui', [AnggotaDivisiController::class, 'setujuiHapusAnggota'])->name('hapus.setujui');
        Route::post('/persetujuan-hapus/{persetujuan}/tolak', [AnggotaDivisiController::class, 'tolakHapusAnggota'])->name('hapus.tolak');
    });

    Route::prefix('pengumuman')->name('pengumuman.')->group(function (): void {
        Route::get('/', [PengumumanController::class, 'index'])->name('index');
        Route::post('/', [PengumumanController::class, 'store'])->name('store');
        Route::get('/{pengumuman}', [PengumumanController::class, 'show'])->whereNumber('pengumuman')->name('show');
        Route::put('/{pengumuman}', [PengumumanController::class, 'update'])->whereNumber('pengumuman')->name('update');
        Route::post('/{pengumuman}/terbitkan', [PengumumanController::class, 'terbitkan'])->whereNumber('pengumuman')->name('publish');
        Route::post('/{pengumuman}/arsipkan', [PengumumanController::class, 'arsipkan'])->whereNumber('pengumuman')->name('archive');
        Route::delete('/{pengumuman}', [PengumumanController::class, 'destroy'])->whereNumber('pengumuman')->name('destroy');
        Route::post('/{pengumuman}/pulihkan', [PengumumanController::class, 'pulihkan'])->whereNumber('pengumuman')->name('restore');
        Route::get('/{pengumuman}/lampiran', [PengumumanController::class, 'unduhLampiran'])->whereNumber('pengumuman')->name('lampiran');
    });

    Route::prefix('agenda')->name('agenda.')->group(function (): void {
        Route::get('/', [AgendaController::class, 'index'])->name('index');
        Route::post('/', [AgendaController::class, 'store'])->name('store');
        Route::put('/{agenda}', [AgendaController::class, 'update'])->whereNumber('agenda')->name('update');
        Route::delete('/{agenda}', [AgendaController::class, 'destroy'])->whereNumber('agenda')->name('destroy');
    });

    Route::prefix('profil')->name('profil.')->group(function (): void {
        Route::get('/', [ProfilController::class, 'edit'])->name('edit');
        Route::put('/kontak', [ProfilController::class, 'updateKontak'])->name('kontak.update');
        Route::put('/sandi', [ProfilController::class, 'updateSandi'])->name('sandi.update');
    });
});
