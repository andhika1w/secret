<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agenda;

use App\Http\Controllers\Controller;
use App\Models\Agenda;
use App\Models\LogAktivitas;
use App\Models\PendaftaranAgenda;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengelola pendaftaran dan pembatalan peserta pada agenda kegiatan.
 */
class PendaftaranAgendaController extends Controller
{
    /**
     * Mendaftarkan pengguna yang login sebagai peserta agenda.
     *
     * @throws ValidationException
     */
    public function daftar(Request $request, Agenda $agenda): RedirectResponse
    {
        $user = $request->user();

        $terlihat = Agenda::query()
            ->terlihatOleh($user)
            ->whereKey($agenda->id)
            ->exists();

        if (! $terlihat) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses mendaftar pada agenda ini.');
        }

        if (! $agenda->perlu_pendaftaran) {
            throw ValidationException::withMessages([
                'pendaftaran' => 'Agenda ini tidak membuka pendaftaran peserta.',
            ]);
        }

        if ($agenda->statusJadwal() === 'selesai') {
            throw ValidationException::withMessages([
                'pendaftaran' => 'Pendaftaran ditutup karena agenda sudah selesai.',
            ]);
        }

        DB::transaction(function () use ($agenda, $user, $request): void {
            $agendaTerkunci = Agenda::query()->whereKey($agenda->id)->lockForUpdate()->firstOrFail();

            $sudahTerdaftar = PendaftaranAgenda::query()
                ->where('agenda_id', $agendaTerkunci->id)
                ->where('user_id', $user->id)
                ->where('status', PendaftaranAgenda::STATUS_TERDAFTAR)
                ->exists();

            if ($sudahTerdaftar) {
                throw ValidationException::withMessages([
                    'pendaftaran' => 'Anda sudah terdaftar sebagai peserta pada agenda ini.',
                ]);
            }

            if ($agendaTerkunci->kuota_peserta !== null) {
                $jumlahAktif = $agendaTerkunci->pendaftarAktif()->count();

                if ($jumlahAktif >= $agendaTerkunci->kuota_peserta) {
                    throw ValidationException::withMessages([
                        'pendaftaran' => 'Kuota peserta untuk agenda ini sudah penuh.',
                    ]);
                }
            }

            $pendaftaran = PendaftaranAgenda::query()->updateOrCreate(
                [
                    'agenda_id' => $agendaTerkunci->id,
                    'user_id' => $user->id,
                ],
                [
                    'status' => PendaftaranAgenda::STATUS_TERDAFTAR,
                    'didaftar_pada' => now(),
                ],
            );

            LogAktivitas::catat(
                pelaku: $user,
                aksi: 'agenda_registered',
                modul: 'agenda',
                ringkasan: "Mendaftar sebagai peserta agenda '{$agendaTerkunci->judul}'.",
                entitas: $pendaftaran,
                dataBaru: ['agenda_id' => $agendaTerkunci->id],
                request: $request,
            );
        });

        return back()->with('status', "Anda berhasil terdaftar pada agenda '{$agenda->judul}'.");
    }

    /**
     * Membatalkan pendaftaran peserta milik pengguna sendiri.
     *
     * @throws ValidationException
     */
    public function batalDaftar(Request $request, Agenda $agenda): RedirectResponse
    {
        $user = $request->user();

        if ($agenda->statusJadwal() === 'selesai') {
            throw ValidationException::withMessages([
                'pendaftaran' => 'Pendaftaran tidak dapat dibatalkan karena agenda sudah selesai.',
            ]);
        }

        $pendaftaran = PendaftaranAgenda::query()
            ->where('agenda_id', $agenda->id)
            ->where('user_id', $user->id)
            ->where('status', PendaftaranAgenda::STATUS_TERDAFTAR)
            ->first();

        if ($pendaftaran === null) {
            throw ValidationException::withMessages([
                'pendaftaran' => 'Data pendaftaran aktif Anda pada agenda ini tidak ditemukan.',
            ]);
        }

        $pendaftaran->update(['status' => PendaftaranAgenda::STATUS_BATAL]);

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'agenda_registration_cancelled',
            modul: 'agenda',
            ringkasan: "Membatalkan pendaftaran agenda '{$agenda->judul}'.",
            entitas: $pendaftaran,
            dataBaru: ['agenda_id' => $agenda->id],
            request: $request,
        );

        return back()->with('status', "Pendaftaran Anda pada agenda '{$agenda->judul}' telah dibatalkan.");
    }
}
