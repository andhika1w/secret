<?php

namespace App\Providers;

use App\Models\BukuPeriode;
use App\Models\BukuPeriodeAnggota;
use App\Models\Divisi;
use App\Models\GaleriKegiatan;
use App\Models\PengaturanSistem;
use App\Models\Pengumuman;
use App\Models\PengurusIntiPublik;
use App\Models\Persetujuan;
use App\Models\Program;
use App\Models\SesiAbsensi;
use App\Models\Testimoni;
use App\Models\User;
use App\Models\VisiMisiPublik;
use App\Http\Controllers\BerandaController;
use App\Services\PengaturanSitusService;
use App\Services\PersetujuanBerjenjangService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Jaring pengaman: mode debug tidak pernah aktif di produksi walau .env salah konfigurasi,
        // agar stack trace & isi konfigurasi tidak bocor ke pengunjung.
        if ($this->app->isProduction() && config('app.debug')) {
            config(['app.debug' => false]);
            Log::warning('APP_DEBUG=true terdeteksi di lingkungan produksi dan telah dipaksa menjadi false. Perbaiki file .env.');
        }

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }

        if ($this->app->isProduction() && config('trustedproxy.proxies') === '*') {
            Log::warning('TRUSTED_PROXIES=* terdeteksi di produksi. Pastikan port server hanya dapat diakses oleh Load Balancer/Cloudflare agar IP presensi Wi-Fi kampus tidak dapat dipalsukan.');
        }

        // Invalidasi otomatis cache halaman publik (Beranda & Profil Biro) saat data berubah.
        $hapusCachePublik = static function (): void {
            BerandaController::hapusCachePublik();
        };

        foreach ([
            Program::class,
            Testimoni::class,
            Divisi::class,
            User::class,
            BukuPeriode::class,
            BukuPeriodeAnggota::class,
            VisiMisiPublik::class,
            GaleriKegiatan::class,
            PengurusIntiPublik::class,
            PengaturanSistem::class,
        ] as $modelPublik) {
            $modelPublik::saved($hapusCachePublik);
            $modelPublik::deleted($hapusCachePublik);
        }

        View::composer('layouts.publik', static function ($view): void {
            $view->with('situs', PengaturanSitusService::semua());
        });

        $hapusCachePengumuman = static function (): void {
            Cache::forget(Pengumuman::CACHE_KEY_JADWAL);
            BerandaController::hapusCachePublik();
        };

        Pengumuman::saved($hapusCachePengumuman);
        Pengumuman::deleted($hapusCachePengumuman);
        Pengumuman::restored($hapusCachePengumuman);

        View::composer([
            'layouts.base',
            'layouts.superadmin',
            'layouts.ketua',
            'layouts.bhp',
            'layouts.ketua-divisi',
            'layouts.anggota',
        ], static function ($view): void {
            $user = Auth::user();
            $cacheKey = '_layout_nav_data_'.($user?->getAuthIdentifier() ?? 'guest');
            $request = request();

            if ($request->attributes->has($cacheKey)) {
                $view->with($request->attributes->get($cacheKey));

                return;
            }

            $jumlahBelumAbsen = 0;
            $jumlahHapusAnggotaPending = 0;
            $jumlahPengumumanBelumDibaca = 0;
            $jumlahProkerAntrean = 0;

            if ($user !== null) {
                try {
                    if ($user->peran->wajibAbsen()) {
                        $jumlahBelumAbsen = SesiAbsensi::query()
                            ->sedangDibuka()
                            ->terlihatOleh($user)
                            ->whereDoesntHave('absensi', static function (Builder $q) use ($user): void {
                                $q->where('user_id', $user->id);
                            })
                            ->count();
                    }

                    if ($user->peran->isSuperadmin()) {
                        $jumlahHapusAnggotaPending = Persetujuan::query()
                            ->where('persetujuanable_type', User::class)
                            ->where('tahap', 'hapus_anggota')
                            ->where('keputusan', 'menunggu')
                            ->count();
                    }

                    $jumlahPengumumanBelumDibaca = Pengumuman::query()
                        ->terlihatOleh($user)
                        ->where('status', Pengumuman::STATUS_TERBIT)
                        ->whereIn('cakupan', [Pengumuman::CAKUPAN_INTERNAL, Pengumuman::CAKUPAN_DIVISI])
                        ->whereDoesntHave('pembaca', static function (Builder $q) use ($user): void {
                            $q->where('user_id', $user->id);
                        })
                        ->count();

                    $jumlahProkerAntrean = app(PersetujuanBerjenjangService::class)->jumlahAntreanUntuk($user);
                } catch (QueryException) {
                    // Fallback aman bila dipanggil sebelum seluruh migrasi dijalankan.
                }
            }

            $payload = [
                'authUser' => $user,
                'authPeran' => $user?->peran,
                'inisialUser' => $user !== null ? strtoupper(mb_substr($user->name, 0, 2)) : '',
                'navBelumAbsenCount' => $jumlahBelumAbsen,
                'navHapusAnggotaPendingCount' => $jumlahHapusAnggotaPending,
                'navPengumumanBelumDibacaCount' => $jumlahPengumumanBelumDibaca,
                'navProkerAntreanCount' => $jumlahProkerAntrean,
            ];

            $request->attributes->set($cacheKey, $payload);
            $view->with($payload);
        });
    }
}
