<?php

namespace App\Providers;

use App\Enums\Peran;
use App\Models\Pengumuman;
use App\Models\Persetujuan;
use App\Models\SesiAbsensi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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
        View::composer('layouts.app', static function ($view): void {
            $user = Auth::user();
            $jumlahBelumAbsen = 0;
            $jumlahHapusAnggotaPending = 0;
            $jumlahPengumumanBelumDibaca = 0;

            if ($user !== null && $user->peran->wajibAbsen() && Schema::hasTable('sesi_absensi')) {
                $jumlahBelumAbsen = SesiAbsensi::query()
                    ->sedangDibuka()
                    ->whereHas('agenda', static function (Builder $q) use ($user): void {
                        if (in_array($user->peran, [Peran::KetuaDivisi, Peran::Anggota], true)) {
                            $q->whereNull('divisi_id')->orWhere('divisi_id', $user->divisi_id);
                        }
                    })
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

            $view->with('navBelumAbsenCount', $jumlahBelumAbsen);
            $view->with('navHapusAnggotaPendingCount', $jumlahHapusAnggotaPending);
            $view->with('navPengumumanBelumDibacaCount', $jumlahPengumumanBelumDibaca);
        });
    }
}
