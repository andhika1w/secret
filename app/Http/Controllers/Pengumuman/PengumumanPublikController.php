<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pengumuman;

use App\Http\Controllers\Controller;
use App\Models\Pengumuman;
use App\Policies\PengumumanPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengumumanPublikController extends Controller
{
    public function __construct(public PengumumanPolicy $policy) {}

    public function index(Request $request): View
    {
        Pengumuman::sinkronkanTerjadwal();

        $tab = (string) $request->query('tab', Pengumuman::STATUS_TERBIT);

        if (! in_array($tab, [Pengumuman::STATUS_TERBIT, Pengumuman::STATUS_ARSIP], true)) {
            $tab = Pengumuman::STATUS_TERBIT;
        }

        $cari = trim((string) $request->query('cari', ''));

        $query = Pengumuman::query()
            ->terlihatOleh(null)
            ->where('status', $tab)
            ->orderByDesc('disematkan')
            ->orderByDesc('dipublikasikan_pada')
            ->orderByDesc('id');

        if ($cari !== '') {
            $query->where(static function (Builder $q) use ($cari): void {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('isi', 'like', "%{$cari}%");
            });
        }

        return view('pengumuman.publik-index', [
            'daftarPengumuman' => $query->get(),
            'tab' => $tab,
            'cari' => $cari,
        ]);
    }

    public function show(Pengumuman $pengumuman): View
    {
        Pengumuman::sinkronkanTerjadwal();
        $pengumuman->refresh();

        if (! $this->policy->lihat(null, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Pengumuman ini hanya untuk kalangan internal.');
        }

        return view('pengumuman.publik-show', [
            'pengumuman' => $pengumuman,
        ]);
    }

    public function lampiran(Pengumuman $pengumuman): StreamedResponse
    {
        Pengumuman::sinkronkanTerjadwal();
        $pengumuman->refresh();

        if (! $this->policy->lihat(null, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Lampiran ini tidak tersedia untuk akses publik.');
        }

        if ($pengumuman->path_lampiran === null || ! Storage::disk('local')->exists($pengumuman->path_lampiran)) {
            abort(Response::HTTP_NOT_FOUND, 'Berkas lampiran tidak ditemukan.');
        }

        $namaUnduh = basename((string) ($pengumuman->nama_lampiran_asli ?? basename($pengumuman->path_lampiran)));
        $namaUnduh = preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', '-', $namaUnduh) ?: basename($pengumuman->path_lampiran);

        return Storage::disk('local')->download(
            $pengumuman->path_lampiran,
            $namaUnduh,
        );
    }
}
