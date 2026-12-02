<?php

declare(strict_types=1);

namespace App\Http\Controllers\AnggotaDivisi;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\LogAktivitas;
use App\Models\Persetujuan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class PersetujuanHapusAnggotaController extends Controller
{
    /**
     * @throws ValidationException
     */
    public function setujui(Request $request, Persetujuan $persetujuan): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->isSuperadmin()) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Superadmin yang dapat menyetujui penghapusan anggota.');
        }

        if ($persetujuan->tahap !== 'hapus_anggota' || $persetujuan->keputusan !== 'menunggu') {
            throw ValidationException::withMessages([
                'persetujuan' => 'Permintaan penghapusan ini sudah diproses sebelumnya.',
            ]);
        }

        DB::transaction(function () use ($pelaku, $persetujuan, $request): void {
            $anggota = User::query()->find($persetujuan->persetujuanable_id);

            $persetujuan->update([
                'keputusan' => 'disetujui',
                'penyetuju_id' => $pelaku->id,
                'nama_penyetuju_snapshot' => $pelaku->name,
                'jabatan_penyetuju_snapshot' => $pelaku->labelJabatan(),
                'diputuskan_pada' => now(),
            ]);

            if ($anggota !== null) {
                $namaTarget = $anggota->name;
                $dataLama = [
                    'id' => $anggota->id,
                    'name' => $anggota->name,
                    'email' => $anggota->email,
                    'nim' => $anggota->nim,
                    'peran' => $anggota->peran->value,
                ];

                Absensi::query()->where('user_id', $anggota->id)->delete();
                $anggota->delete();

                LogAktivitas::catat(
                    pelaku: $pelaku,
                    aksi: 'member_deletion_approved',
                    modul: 'anggota_divisi',
                    ringkasan: "Superadmin menyetujui penghapusan anggota {$namaTarget}.",
                    entitas: $persetujuan,
                    dataLama: $dataLama,
                    request: $request,
                );
            }
        });

        return back()->with('status', 'Permintaan penghapusan anggota disetujui dan data anggota telah dihapus.');
    }

    /**
     * @throws ValidationException
     */
    public function tolak(Request $request, Persetujuan $persetujuan): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->isSuperadmin()) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Superadmin yang dapat menolak penghapusan anggota.');
        }

        if ($persetujuan->tahap !== 'hapus_anggota' || $persetujuan->keputusan !== 'menunggu') {
            throw ValidationException::withMessages([
                'persetujuan' => 'Permintaan penghapusan ini sudah diproses sebelumnya.',
            ]);
        }

        $persetujuan->update([
            'keputusan' => 'ditolak',
            'penyetuju_id' => $pelaku->id,
            'nama_penyetuju_snapshot' => $pelaku->name,
            'jabatan_penyetuju_snapshot' => $pelaku->labelJabatan(),
            'diputuskan_pada' => now(),
        ]);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'member_deletion_rejected',
            modul: 'anggota_divisi',
            ringkasan: 'Superadmin menolak permintaan penghapusan anggota.',
            entitas: $persetujuan,
            request: $request,
        );

        return back()->with('status', 'Permintaan penghapusan anggota ditolak.');
    }
}
