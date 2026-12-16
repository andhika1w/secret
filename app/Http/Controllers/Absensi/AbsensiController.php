<?php

declare(strict_types=1);

namespace App\Http\Controllers\Absensi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Absensi\StoreSesiAbsensiRequest;
use App\Models\Absensi;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\PengaturanSistem;
use App\Models\SesiAbsensi;
use App\Services\WifiKampusValidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AbsensiController extends Controller
{
    public function index(Request $request, WifiKampusValidator $wifiValidator): View
    {
        $user = $request->user()->load('divisi');

        $sesiQuery = SesiAbsensi::query()
            ->with(['divisi', 'agenda.divisi'])
            ->withCount([
                'absensi as hadir_count' => static function (Builder $q): void {
                    $q->where('status', 'hadir');
                },
            ])
            ->terlihatOleh($user)
            ->orderByDesc('waktu_buka');

        $daftarSesi = $sesiQuery->get();

        $absensiSayaBySesi = $user->peran->wajibAbsen()
            ? Absensi::query()
                ->where('user_id', $user->id)
                ->whereIn('sesi_absensi_id', $daftarSesi->pluck('id'))
                ->get()
                ->keyBy('sesi_absensi_id')
            : collect();

        $sesiSedangDibuka = $daftarSesi->filter(static fn (SesiAbsensi $sesi): bool => $sesi->sedangBerlangsung());

        $bisaKelola = $user->peran->bisaKelolaAbsensi();
        $prefillAgendaId = $bisaKelola ? ($request->integer('agenda_id') ?: null) : null;

        return view('absensi.index', [
            'user' => $user,
            'daftarSesi' => $daftarSesi,
            'sesiSedangDibuka' => $sesiSedangDibuka,
            'absensiSayaBySesi' => $absensiSayaBySesi,
            'bisaKelola' => $bisaKelola,
            'bisaLihatRekap' => $user->peran->bisaLihatRekapAbsensi(),
            'wajibAbsen' => $user->peran->wajibAbsen(),
            'daftarDivisi' => $bisaKelola ? Divisi::query()->where('aktif', true)->orderBy('nama')->get() : collect(),
            'daftarAgenda' => $bisaKelola
                ? Agenda::query()->whereNotIn('status', ['ditolak'])->orderByDesc('waktu_mulai')->limit(30)->get()
                : collect(),
            'prefillAgendaId' => $prefillAgendaId,
            'wifiGlobalAktif' => PengaturanSistem::bool('absensi_wajib_wifi_kampus', false),
            'daftarCidrWifi' => (string) PengaturanSistem::nilai('daftar_cidr_wifi_kampus', ''),
            'ipSaatIni' => $request->ip(),
            'cidrSaatIni' => $wifiValidator->formatSebagaiCidr($request->ip()),
        ]);
    }

    public function storeSesi(StoreSesiAbsensiRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $sesi = DB::transaction(function () use ($user, $validated, $request): SesiAbsensi {
            $agenda = null;
            $lokasiInput = trim((string) ($validated['lokasi'] ?? ''));

            if ($validated['mode_sesi'] === 'agenda') {
                $agenda = Agenda::query()->findOrFail((int) $validated['agenda_id']);
                $divisiId = $agenda->divisi_id;
                $lokasi = $lokasiInput !== '' ? $lokasiInput : $agenda->lokasi;
            } else {
                $divisiId = ! empty($validated['divisi_id']) ? (int) $validated['divisi_id'] : null;
                $lokasi = $lokasiInput !== '' ? $lokasiInput : null;
            }

            $sesiBaru = SesiAbsensi::query()->create([
                'agenda_id' => $agenda?->id,
                'divisi_id' => $divisiId,
                'dibuka_oleh' => $user->id,
                'nama_pembuka_snapshot' => $user->name,
                'judul_sesi' => trim((string) $validated['judul_sesi']),
                'lokasi' => $lokasi,
                'waktu_buka' => $validated['waktu_buka'],
                'waktu_tutup' => $validated['waktu_tutup'],
                'kode_token' => ! empty($validated['kode_token']) ? strtoupper(trim((string) $validated['kode_token'])) : null,
                'wajib_wifi_kampus' => (bool) ($validated['wajib_wifi_kampus'] ?? false),
                'aktif' => true,
            ]);

            $ringkasan = $agenda !== null
                ? "Membuka sesi presensi '{$sesiBaru->judul_sesi}' pada agenda '{$agenda->judul}'."
                : "Membuka sesi presensi mandiri '{$sesiBaru->judul_sesi}'.";

            LogAktivitas::catat(
                pelaku: $user,
                aksi: 'attendance_session_opened',
                modul: 'absensi',
                ringkasan: $ringkasan,
                entitas: $sesiBaru,
                dataBaru: [
                    'mode_sesi' => $validated['mode_sesi'],
                    'agenda_id' => $agenda?->id,
                    'divisi_id' => $divisiId,
                    'waktu_buka' => $sesiBaru->waktu_buka?->toDateTimeString(),
                    'waktu_tutup' => $sesiBaru->waktu_tutup?->toDateTimeString(),
                    'wajib_wifi_kampus' => $sesiBaru->wajib_wifi_kampus,
                ],
                request: $request,
            );

            return $sesiBaru;
        });

        return redirect()
            ->route('absensi.sesi.show', $sesi)
            ->with('status', 'Sesi presensi baru berhasil dibuka.');
    }

    public function toggleSesi(Request $request, SesiAbsensi $sesi): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaKelolaAbsensi()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $statusLama = $sesi->aktif;
        $sesi->update(['aktif' => ! $statusLama]);

        $labelStatus = $sesi->aktif ? 'diaktifkan kembali' : 'ditutup';

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: $sesi->aktif ? 'attendance_session_reopened' : 'attendance_session_closed',
            modul: 'absensi',
            ringkasan: "Sesi presensi '{$sesi->judul_sesi}' {$labelStatus}.",
            entitas: $sesi,
            dataLama: ['aktif' => $statusLama],
            dataBaru: ['aktif' => $sesi->aktif],
            request: $request,
        );

        return back()->with('status', "Sesi presensi '{$sesi->judul_sesi}' berhasil {$labelStatus}.");
    }

    public function updateWifi(Request $request, WifiKampusValidator $wifiValidator): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaKelolaAbsensi()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validate([
            'wajib_wifi' => ['nullable', 'boolean'],
            'daftar_cidr' => ['nullable', 'string', 'max:2000'],
        ]);

        $mentahCidr = (string) ($validated['daftar_cidr'] ?? '');
        $cidrTidakValid = $wifiValidator->cariCidrTidakValid($mentahCidr);

        if ($cidrTidakValid !== []) {
            throw ValidationException::withMessages([
                'daftar_cidr' => 'Format IP/CIDR tidak valid: '.implode(', ', $cidrTidakValid).'. Contoh valid: 103.18.24.0/24 atau 127.0.0.1/32.',
            ]);
        }

        $aktif = $request->boolean('wajib_wifi') ? '1' : '0';
        $daftarCidr = implode(', ', $wifiValidator->parseDaftarCidr($mentahCidr));

        PengaturanSistem::query()->updateOrCreate(
            ['kunci' => 'absensi_wajib_wifi_kampus'],
            [
                'nilai' => $aktif,
                'keterangan' => 'Sakelar validasi IP Wi-Fi kampus untuk presensi mandiri.',
                'diperbarui_oleh' => $pelaku->id,
            ]
        );

        PengaturanSistem::query()->updateOrCreate(
            ['kunci' => 'daftar_cidr_wifi_kampus'],
            [
                'nilai' => $daftarCidr,
                'keterangan' => 'Daftar IP/CIDR Wi-Fi kampus (dipisahkan koma atau baris baru).',
                'diperbarui_oleh' => $pelaku->id,
            ]
        );

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'attendance_wifi_config_updated',
            modul: 'absensi',
            ringkasan: 'Memperbarui konfigurasi validasi Wi-Fi kampus (status: '.($aktif === '1' ? 'Aktif' : 'Nonaktif').').',
            dataBaru: [
                'absensi_wajib_wifi_kampus' => $aktif,
                'daftar_cidr_wifi_kampus' => $daftarCidr,
            ],
            request: $request,
        );

        return back()->with('status', 'Pengaturan validasi Wi-Fi kampus berhasil disimpan.');
    }
}
