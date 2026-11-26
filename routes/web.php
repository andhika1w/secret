<?php

declare(strict_types=1);

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route(Auth::user()->peran->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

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
});
