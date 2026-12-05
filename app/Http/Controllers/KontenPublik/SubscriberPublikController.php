<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Subscriber;
use App\Services\ExcelExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberPublikController extends Controller
{
    public function toggle(Request $request, Subscriber $subscriber): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah status pelanggan buletin.');
        }

        $statusBaru = ! $subscriber->aktif;
        $subscriber->update([
            'aktif' => $statusBaru,
        ]);

        $label = $statusBaru ? 'diaktifkan' : 'dinonaktifkan';

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_subscriber_toggled',
            modul: 'konten_publik',
            ringkasan: "Pelanggan buletin {$subscriber->email} {$label}.",
            entitas: $subscriber,
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'subscriber'])
            ->with('status', "Status pelanggan {$subscriber->email} berhasil {$label}.");
    }

    public function destroy(Request $request, Subscriber $subscriber): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang menghapus pelanggan buletin.');
        }

        $email = $subscriber->email;
        $subscriber->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_subscriber_deleted',
            modul: 'konten_publik',
            ringkasan: "Menghapus pelanggan buletin {$email}.",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.index', ['tab' => 'subscriber'])
            ->with('status', "Pelanggan {$email} berhasil dihapus.");
    }

    public function ekspor(Request $request, ExcelExporter $exporter): StreamedResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengekspor daftar pelanggan buletin.');
        }

        $daftar = Subscriber::query()
            ->orderByDesc('berlangganan_pada')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        foreach ($daftar as $index => $item) {
            $rows[] = [
                $index + 1,
                $item->email,
                $item->aktif ? 'Aktif' : 'Nonaktif',
                $item->berlangganan_pada?->format('d/m/Y H:i') ?? '-',
            ];
        }

        $filename = 'pelanggan-buletin-biro-ti-'.now()->format('Ymd-His').'.xlsx';

        return $exporter->downloadReport($filename, [
            'sheetName' => 'Pelanggan Buletin',
            'title' => 'DAFTAR PELANGGAN BULETIN BIRO TI',
            'subtitle' => 'Rekapitulasi Surel Pelanggan Newsletter Landing Page',
            'metaLeft' => [
                ['label' => 'Judul Laporan', 'value' => 'Daftar Pelanggan Buletin Publik'],
                ['label' => 'Tanggal Cetak', 'value' => now()->format('d M Y, H:i').' WIB'],
                ['label' => 'Dicetak Oleh', 'value' => "{$user->name} ({$user->labelJabatan()})"],
            ],
            'metaRight' => [
                ['label' => 'Total Terdaftar', 'value' => $daftar->count().' surel', 'highlight' => true],
                ['label' => 'Status Aktif', 'value' => $daftar->where('aktif', true)->count().' surel'],
                ['label' => 'Status Nonaktif', 'value' => $daftar->where('aktif', false)->count().' surel'],
            ],
            'sectionTitle' => 'DAFTAR ALAMAT SUREL PELANGGAN',
            'columns' => [
                ['header' => 'No', 'width' => 8, 'align' => 'center'],
                ['header' => 'Alamat Surel', 'width' => 38, 'align' => 'left'],
                ['header' => 'Status', 'width' => 16, 'align' => 'center'],
                ['header' => 'Waktu Berlangganan', 'width' => 24, 'align' => 'center'],
            ],
            'rows' => $rows,
            'minEmptyRows' => 10,
            'autoNumberFirstCol' => true,
            'autoNumberCheckCol' => 'B',
        ]);
    }
}
