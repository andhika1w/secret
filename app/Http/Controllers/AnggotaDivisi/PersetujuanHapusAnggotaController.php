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
use Illuminate\Support\Facades\Storage;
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

        $fotoLama = DB::transaction(function () use ($pelaku, $persetujuan, $request): ?string {
            $terkunci = Persetujuan::query()
                ->whereKey($persetujuan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->persetujuanable_type !== User::class) {
                abort(Response::HTTP_NOT_FOUND, 'Tipe entitas persetujuan tidak valid.');
            }

            if ($terkunci->tahap !== 'hapus_anggota' || $terkunci->keputusan !== 'menunggu') {
                throw ValidationException::withMessages([
                    'persetujuan' => 'Permintaan penghapusan ini sudah diproses sebelumnya.',
                ]);
            }

            $anggota = User::query()
                ->whereKey($terkunci->persetujuanable_id)
                ->lockForUpdate()
                ->first();

            if ($anggota !== null) {
                if ($anggota->id === $pelaku->id) {
                    throw ValidationException::withMessages([
                        'persetujuan' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.',
                    ]);
                }

                if ($anggota->peran->isSuperadmin()) {
                    abort(Response::HTTP_FORBIDDEN, 'Akun Superadmin tidak dapat dihapus melalui modul ini.');
                }
            }

            $terkunci->update([
                'keputusan' => 'disetujui',
                'penyetuju_id' => $pelaku->id,
                'nama_penyetuju_snapshot' => $pelaku->name,
                'jabatan_penyetuju_snapshot' => $pelaku->labelJabatan(),
                'diputuskan_pada' => now(),
            ]);

            $fotoDihapus = null;

            if ($anggota !== null) {
                $namaTarget = $anggota->name;
                $fotoDihapus = $anggota->foto_profil;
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
                    entitas: $terkunci,
                    dataLama: $dataLama,
                    request: $request,
                );
            }

            return $fotoDihapus;
        });

        if ($fotoLama && Storage::disk('public')->exists($fotoLama)) {
            Storage::disk('public')->delete($fotoLama);
        }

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

        DB::transaction(function () use ($pelaku, $persetujuan, $request): void {
            $terkunci = Persetujuan::query()
                ->whereKey($persetujuan->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->persetujuanable_type !== User::class) {
                abort(Response::HTTP_NOT_FOUND, 'Tipe entitas persetujuan tidak valid.');
            }

            if ($terkunci->tahap !== 'hapus_anggota' || $terkunci->keputusan !== 'menunggu') {
                throw ValidationException::withMessages([
                    'persetujuan' => 'Permintaan penghapusan ini sudah diproses sebelumnya.',
                ]);
            }

            $terkunci->update([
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
                entitas: $terkunci,
                request: $request,
            );
        });

        return back()->with('status', 'Permintaan penghapusan anggota ditolak.');
    }
}
