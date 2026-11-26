<?php

namespace App\Providers;

use App\Enums\Peran;
use App\Models\SesiAbsensi;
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

            $view->with('navBelumAbsenCount', $jumlahBelumAbsen);
        });
    }
}
