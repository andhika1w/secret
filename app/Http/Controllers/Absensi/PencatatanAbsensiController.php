<?php

declare(strict_types=1);

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\LogAktivitas;
use App\Models\SesiAbsensi;
use App\Models\User;
use App\Services\WifiKampusValidator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class PencatatanAbsensiController extends Controller
{
    public function __construct(public WifiKampusValidator $wifiValidator) {}

    /**
     * Presensi mandiri oleh semua peran wajib absen (semua orang kecuali Superadmin).
     *
     * @throws ValidationException
     */
    public function hadir(Request $request, SesiAbsensi $sesi): RedirectResponse
    {
        $user = $request->user();

        if (! $user->peran->wajibAbsen()) {
            abort(Response::HTTP_FORBIDDEN, 'Superadmin dibebaskan dari pengisian presensi kegiatan.');
        }

        $sesi->load(['divisi', 'agenda']);
        $divisiIdSesi = $sesi->divisiIdEfektif();

        if ($divisiIdSesi !== null && ! $user->adalahPimpinanLintasDivisi() && $user->divisi_id !== $divisiIdSesi) {
            abort(Response::HTTP_FORBIDDEN, 'Sesi presensi ini khusus untuk divisi lain.');
        }

        if (! $sesi->sedangBerlangsung()) {
            throw ValidationException::withMessages([
                'presensi' => 'Sesi presensi belum dibuka atau sudah ditutup.',
            ]);
        }

        if ($sesi->kode_token !== null && $sesi->kode_token !== '') {
            $tokenInput = strtoupper(trim((string) $request->input('kode_token')));

            if (! hash_equals(strtoupper($sesi->kode_token), $tokenInput)) {
                throw ValidationException::withMessages([
                    'kode_token' => 'Kode token presensi tidak sesuai.',
                ]);
            }
        }

        $sudahAbsen = Absensi::query()
            ->where('sesi_absensi_id', $sesi->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($sudahAbsen) {
            throw ValidationException::withMessages([
                'presensi' => 'Presensi Anda sudah tercatat pada sesi ini dan tidak dapat diubah kembali.',
            ]);
        }

        $ipKlien = $request->ip();
        $terverifikasiWifi = $this->wifiValidator->apakahIpKampus($ipKlien);

        if ($this->wifiValidator->wajibWifiAktif($sesi) && ! $terverifikasiWifi) {
            $pesanWifi = $this->wifiValidator->daftarCidr() === []
                ? 'Validasi Wi-Fi kampus sedang aktif, tetapi rentang IP kampus belum dikonfigurasi oleh pengurus.'
                : "Presensi ditolak: alamat IP Anda ({$ipKlien}) berada di luar jaringan Wi-Fi kampus.";

            throw ValidationException::withMessages([
                'presensi' => $pesanWifi,
            ]);
        }

        try {
            $catatan = Absensi::query()->create([
                'sesi_absensi_id' => $sesi->id,
                'user_id' => $user->id,
                'nama_peserta_snapshot' => $user->name,
                'divisi_id_snapshot' => $user->divisi_id,
                'status' => 'hadir',
                'metode' => 'mandiri',
                'waktu_absen' => now(),
                'alamat_ip' => $ipKlien,
                'terverifikasi_wifi_kampus' => $terverifikasiWifi,
                'dicatat_oleh' => $user->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'presensi' => 'Presensi Anda sudah tercatat pada sesi ini dan tidak dapat diubah kembali.',
            ]);
        }

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'attendance_checked_in',
            modul: 'absensi',
            ringkasan: 'Absen mandiri',
            entitas: $catatan,
            dataBaru: [
                'sesi_absensi_id' => $sesi->id,
                'status' => 'hadir',
                'terverifikasi_wifi_kampus' => $terverifikasiWifi,
            ],
            request: $request,
        );

        return back()->with('status', 'Presensi kehadiran Anda berhasil dicatat.');
    }

    public function catatManual(Request $request, SesiAbsensi $sesi): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaKelolaAbsensi()) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Ketua atau Sekretaris BHP yang dapat mencatat presensi manual.');
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'status' => ['required', 'string', Rule::in(['hadir', 'izin', 'sakit', 'alfa'])],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $peserta = User::query()->findOrFail((int) $validated['user_id']);

        if (! $peserta->peran->wajibAbsen()) {
            abort(Response::HTTP_FORBIDDEN, 'Superadmin tidak termasuk peserta wajib presensi.');
        }

        $sesi->loadMissing(['divisi', 'agenda']);
        $divisiIdSesi = $sesi->divisiIdEfektif();

        if ($divisiIdSesi !== null && ! $peserta->adalahPimpinanLintasDivisi() && $peserta->divisi_id !== $divisiIdSesi) {
            abort(Response::HTTP_FORBIDDEN, 'Peserta berada di luar cakupan divisi sesi presensi ini.');
        }

        $catatan = Absensi::query()->updateOrCreate(
            [
                'sesi_absensi_id' => $sesi->id,
                'user_id' => $peserta->id,
            ],
            [
                'nama_peserta_snapshot' => $peserta->name,
                'divisi_id_snapshot' => $peserta->divisi_id,
                'status' => $validated['status'],
                'metode' => 'manual_bhp',
                'waktu_absen' => now(),
                'alamat_ip' => $request->ip(),
                'terverifikasi_wifi_kampus' => false,
                'keterangan' => $validated['keterangan'] ?? null,
                'dicatat_oleh' => $pelaku->id,
            ]
        );

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'attendance_manual_override',
            modul: 'absensi',
            ringkasan: "Diabsenkan oleh {$pelaku->peran->label()}",
            entitas: $catatan,
            dataBaru: [
                'peserta_id' => $peserta->id,
                'status' => $validated['status'],
                'keterangan' => $validated['keterangan'] ?? null,
            ],
            request: $request,
        );

        return back()->with('status', "Status presensi {$peserta->name} diperbarui menjadi ".strtoupper($validated['status']).'.');
    }
}
