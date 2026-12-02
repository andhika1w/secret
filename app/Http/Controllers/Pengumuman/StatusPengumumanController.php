<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pengumuman;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Pengumuman;
use App\Policies\PengumumanPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class StatusPengumumanController extends Controller
{
    public function __construct(public PengumumanPolicy $policy) {}

    public function terbitkan(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $request->user()->load('divisi');

        if (! $this->policy->terbitkanAtauArsipkan($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki izin menerbitkan atau menjadwalkan pengumuman ini.');
        }

        $validated = $request->validate([
            'aksi_terbit' => ['nullable', 'string', Rule::in([Pengumuman::STATUS_TERBIT, Pengumuman::STATUS_TERJADWAL])],
            'dijadwalkan_pada' => ['nullable', 'required_if:aksi_terbit,terjadwal', 'date', 'after:now'],
        ]);

        $aksi = (string) ($validated['aksi_terbit'] ?? Pengumuman::STATUS_TERBIT);

        if ($aksi === Pengumuman::STATUS_TERJADWAL) {
            $pengumuman->update([
                'status' => Pengumuman::STATUS_TERJADWAL,
                'dijadwalkan_pada' => $validated['dijadwalkan_pada'],
                'diterbitkan_oleh' => $user->id,
                'nama_penerbit_snapshot' => $user->name,
                'diarsipkan_pada' => null,
            ]);

            LogAktivitas::catat(
                pelaku: $user,
                aksi: 'announcement_scheduled',
                modul: 'pengumuman',
                ringkasan: "Menjadwalkan pengumuman '{$pengumuman->judul}'.",
                entitas: $pengumuman,
                dataBaru: ['dijadwalkan_pada' => $pengumuman->dijadwalkan_pada?->toDateTimeString()],
                request: $request,
            );

            return back()->with('status', 'Pengumuman berhasil dijadwalkan.');
        }

        $pengumuman->update([
            'status' => Pengumuman::STATUS_TERBIT,
            'dipublikasikan_pada' => now(),
            'dijadwalkan_pada' => null,
            'diarsipkan_pada' => null,
            'diterbitkan_oleh' => $user->id,
            'nama_penerbit_snapshot' => $user->name,
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_published',
            modul: 'pengumuman',
            ringkasan: "Menerbitkan pengumuman '{$pengumuman->judul}' (cakupan: {$pengumuman->cakupan}).",
            entitas: $pengumuman,
            request: $request,
        );

        return back()->with('status', 'Pengumuman resmi diterbitkan.');
    }

    public function arsipkan(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $request->user()->load('divisi');

        if (! $this->policy->terbitkanAtauArsipkan($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki izin mengarsipkan pengumuman ini.');
        }

        $pengumuman->update([
            'status' => Pengumuman::STATUS_ARSIP,
            'diarsipkan_pada' => now(),
            'disematkan' => false,
        ]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_archived',
            modul: 'pengumuman',
            ringkasan: "Mengarsipkan pengumuman '{$pengumuman->judul}'.",
            entitas: $pengumuman,
            request: $request,
        );

        return back()->with('status', 'Pengumuman dipindahkan ke arsip.');
    }

    public function destroy(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $request->user()->load('divisi');

        if (! $this->policy->terbitkanAtauArsipkan($user, $pengumuman)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki izin menghapus pengumuman ini.');
        }

        $judul = $pengumuman->judul;
        $pengumuman->delete();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_deleted',
            modul: 'pengumuman',
            ringkasan: "Menghapus sementara (soft delete) pengumuman '{$judul}'.",
            entitas: $pengumuman,
            request: $request,
        );

        return redirect()
            ->route('pengumuman.index')
            ->with('status', "Pengumuman '{$judul}' telah dihapus sementara.");
    }

    public function pulihkan(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();

        if (! $this->policy->pulihkan($user)) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Superadmin yang dapat memulihkan pengumuman yang terhapus.');
        }

        $pengumuman = Pengumuman::withTrashed()->findOrFail($id);
        $pengumuman->restore();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'announcement_restored',
            modul: 'pengumuman',
            ringkasan: "Superadmin memulihkan pengumuman '{$pengumuman->judul}'.",
            entitas: $pengumuman,
            request: $request,
        );

        return redirect()
            ->route('pengumuman.show', $pengumuman)
            ->with('status', 'Pengumuman berhasil dipulihkan.');
    }
}
