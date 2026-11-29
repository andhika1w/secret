<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Http\Requests\Absensi\StoreSesiAbsensiRequest;
use App\Models\Absensi;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\PengaturanSistem;
use App\Models\SesiAbsensi;
use App\Models\User;
use App\Services\WifiKampusValidator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AbsensiController extends Controller
{
    public function __construct(public WifiKampusValidator $wifiValidator) {}

    public function index(Request $request): View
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

    public function show(Request $request, SesiAbsensi $sesi): View
    {
        $user = $request->user()->load('divisi');

        if (! $user->peran->bisaLihatRekapAbsensi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anggota tidak dapat mengakses rekap kehadiran peserta lain.');
        }

        $sesi->load(['divisi', 'agenda.divisi']);
        $divisiIdSesi = $sesi->divisiIdEfektif();

        if ($user->peran === Peran::KetuaDivisi) {
            if ($divisiIdSesi !== null && $divisiIdSesi !== $user->divisi_id) {
                abort(Response::HTTP_FORBIDDEN, 'Anda hanya dapat melihat rekap sesi divisi Anda sendiri.');
            }
        }

        $filterDivisiId = $request->integer('divisi_id') ?: null;

        $pesertaQuery = User::query()
            ->with('divisi')
            ->where('aktif', true)
            ->whereIn('peran', Peran::nilaiWajibAbsen())
            ->orderBy('name');

        if ($divisiIdSesi !== null) {
            $pesertaQuery->where('divisi_id', $divisiIdSesi);
        } elseif ($user->peran === Peran::KetuaDivisi) {
            $pesertaQuery->where('divisi_id', $user->divisi_id);
        } elseif ($filterDivisiId !== null) {
            $pesertaQuery->where('divisi_id', $filterDivisiId);
        }

        $daftarPesertaWajib = $pesertaQuery->get();

        $absensiByUser = $sesi->absensi()
            ->with('divisiSnapshot')
            ->get()
            ->keyBy('user_id');

        $ringkasan = [
            'wajib' => $daftarPesertaWajib->count(),
            'hadir' => 0,
            'izin_sakit' => 0,
            'alfa' => 0,
            'belum' => 0,
        ];

        foreach ($daftarPesertaWajib as $peserta) {
            $catatan = $absensiByUser->get($peserta->id);

            if ($catatan === null) {
                $ringkasan['belum']++;
            } elseif ($catatan->status === 'hadir') {
                $ringkasan['hadir']++;
            } elseif (in_array($catatan->status, ['izin', 'sakit'], true)) {
                $ringkasan['izin_sakit']++;
            } else {
                $ringkasan['alfa']++;
            }
        }

        $absensiSaya = $user->peran->wajibAbsen() ? $absensiByUser->get($user->id) : null;

        $bisaFilterDivisi = $divisiIdSesi === null && $user->peran !== Peran::KetuaDivisi;

        return view('absensi.show', [
            'user' => $user,
            'sesi' => $sesi,
            'daftarPesertaWajib' => $daftarPesertaWajib,
            'absensiByUser' => $absensiByUser,
            'ringkasan' => $ringkasan,
            'absensiSaya' => $absensiSaya,
            'wajibAbsen' => $user->peran->wajibAbsen(),
            'bisaKelola' => $user->peran->bisaKelolaAbsensi(),
            'bisaFilterDivisi' => $bisaFilterDivisi,
            'filterDivisiId' => $filterDivisiId,
            'daftarDivisi' => $bisaFilterDivisi ? Divisi::query()->where('aktif', true)->orderBy('nama')->get() : collect(),
            'wifiWajibAktif' => $this->wifiValidator->wajibWifiAktif($sesi),
        ]);
    }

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

        if ($divisiIdSesi !== null && $user->divisi_id !== null && $user->divisi_id !== $divisiIdSesi) {
            abort(Response::HTTP_FORBIDDEN, 'Sesi presensi ini khusus untuk divisi lain.');
        }

        if (! $sesi->sedangBerlangsung()) {
            throw ValidationException::withMessages([
                'presensi' => 'Sesi presensi belum dibuka atau sudah ditutup.',
            ]);
        }

        if ($sesi->kode_token !== null && $sesi->kode_token !== '') {
            $tokenInput = trim((string) $request->input('kode_token'));

            if (strcasecmp($tokenInput, $sesi->kode_token) !== 0) {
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

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'attendance_checked_in',
            modul: 'absensi',
            ringkasan: "{$user->name} ({$user->labelJabatan()}) melakukan presensi mandiri pada '{$sesi->judul_sesi}'.",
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
            ringkasan: "Mencatat status '{$validated['status']}' secara manual untuk {$peserta->name} pada '{$sesi->judul_sesi}'.",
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

    public function updateWifi(Request $request): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaKelolaAbsensi()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validate([
            'wajib_wifi' => ['nullable', 'boolean'],
            'daftar_cidr' => ['nullable', 'string', 'max:2000'],
        ]);

        $aktif = $request->boolean('wajib_wifi') ? '1' : '0';
        $daftarCidr = trim((string) ($validated['daftar_cidr'] ?? ''));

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
