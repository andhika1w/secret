<?php

namespace App\Providers;

use App\Models\Pengumuman;
use App\Models\Persetujuan;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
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

            if ($user !== null && $user->peran->wajibAbsen() && Schema::hasTable('sesi_absensi')) {
                $jumlahBelumAbsen = SesiAbsensi::query()
                    ->sedangDibuka()
                    ->terlihatOleh($user)
                    ->whereDoesntHave('absensi', static function (Builder $q) use ($user): void {
                        $q->where('user_id', $user->id);
                    })
                    ->count();
            }

            if ($user !== null && $user->peran->isSuperadmin() && Schema::hasTable('persetujuan')) {
                $jumlahHapusAnggotaPending = Persetujuan::query()
                    ->where('persetujuanable_type', User::class)
                    ->where('tahap', 'hapus_anggota')
                    ->where('keputusan', 'menunggu')
                    ->count();
            }

            if ($user !== null && Schema::hasTable('pengumuman_dibaca')) {
                $jumlahPengumumanBelumDibaca = Pengumuman::query()
                    ->terlihatOleh($user)
                    ->where('status', Pengumuman::STATUS_TERBIT)
                    ->whereIn('cakupan', [Pengumuman::CAKUPAN_INTERNAL, Pengumuman::CAKUPAN_DIVISI])
                    ->whereDoesntHave('pembaca', static function (Builder $q) use ($user): void {
                        $q->where('user_id', $user->id);
                    })
                    ->count();
            }

            $payload = [
                'authUser' => $user,
                'authPeran' => $user?->peran,
                'inisialUser' => $user !== null ? strtoupper(mb_substr($user->name, 0, 2)) : '',
                'navBelumAbsenCount' => $jumlahBelumAbsen,
                'navHapusAnggotaPendingCount' => $jumlahHapusAnggotaPending,
                'navPengumumanBelumDibacaCount' => $jumlahPengumumanBelumDibaca,
            ];

            $request->attributes->set($cacheKey, $payload);
            $view->with($payload);
        });
    }
}
