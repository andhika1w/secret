<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Agenda;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mengelola kalender, jadwal agenda kegiatan, ruangan, dan penunjukan anggota.
 */
class AgendaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('divisi');

        $bulanParam = trim((string) $request->query('bulan', ''));
        $bulanObj = now()->startOfMonth();

        if ($bulanParam !== '' && preg_match('/^\d{4}-\d{2}$/', $bulanParam) === 1) {
            try {
                $parsed = Carbon::createFromFormat('Y-m', $bulanParam);
                if ($parsed !== false) {
                    $bulanObj = $parsed->startOfMonth();
                }
            } catch (Throwable) {
                $bulanObj = now()->startOfMonth();
            }
        }

        $awalBulan = $bulanObj->copy()->startOfMonth();
        $akhirBulan = $bulanObj->copy()->endOfMonth();
        $bulanAktif = $awalBulan->format('Y-m');
        $bulanSebelumnya = $awalBulan->copy()->subMonth()->format('Y-m');
        $bulanBerikutnya = $awalBulan->copy()->addMonth()->format('Y-m');

        $mulaiGrid = $awalBulan->copy()->startOfWeek(Carbon::MONDAY);
        $akhirGrid = $akhirBulan->copy()->endOfWeek(Carbon::SUNDAY);

        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $labelBulan = ($namaBulan[$awalBulan->month] ?? $awalBulan->format('F')).' '.$awalBulan->year;

        $rawDivisi = trim((string) $request->query('divisi_id', ''));
        $filterJenis = trim((string) $request->query('jenis', ''));
        $hanyaDitunjuk = $request->boolean('hanya_ditunjuk');
        $cari = trim((string) $request->query('cari', ''));

        $agendaRingkasan = Agenda::query()
            ->terlihatOleh($user)
            ->withExists([
                'anggotaDitunjuk as ditunjuk_saya' => static function (Builder $q) use ($user): void {
                    $q->where('users.id', $user->id);
                },
            ])
            ->get(['id', 'waktu_mulai', 'waktu_selesai']);

        $ringkasan = [
            'bulan_ini' => 0,
            'mendatang' => 0,
            'berlangsung' => 0,
            'ditunjuk_saya' => 0,
        ];

        foreach ($agendaRingkasan as $item) {
            if (
                $item->waktu_mulai !== null
                && $item->waktu_selesai !== null
                && $item->waktu_mulai->lte($akhirBulan)
                && $item->waktu_selesai->gte($awalBulan)
            ) {
                $ringkasan['bulan_ini']++;
            }

            $statusJadwal = $item->statusJadwal();
            if ($statusJadwal === 'mendatang') {
                $ringkasan['mendatang']++;
            } elseif ($statusJadwal === 'berlangsung') {
                $ringkasan['berlangsung']++;
            }

            if ((bool) ($item->ditunjuk_saya ?? false) && $statusJadwal !== 'selesai') {
                $ringkasan['ditunjuk_saya']++;
            }
        }

        $agendaBulanQuery = Agenda::query()
            ->with([
                'divisi',
                'pembuat',
                'anggotaDitunjuk:id,name,divisi_id,peran,jabatan,nim',
                'anggotaDitunjuk.divisi:id,nama,kode',
            ])
            ->withCount('sesiAbsensi')
            ->terlihatOleh($user)
            ->where('waktu_mulai', '<=', $akhirGrid)
            ->where('waktu_selesai', '>=', $mulaiGrid);

        if ($rawDivisi === 'global') {
            $agendaBulanQuery->whereNull('divisi_id');
        } elseif ($rawDivisi !== '' && ctype_digit($rawDivisi)) {
            $agendaBulanQuery->where('divisi_id', (int) $rawDivisi);
        }

        if ($filterJenis !== '' && array_key_exists($filterJenis, Agenda::JENIS_OPTIONS)) {
            $agendaBulanQuery->where('jenis', $filterJenis);
        }

        if ($hanyaDitunjuk) {
            $agendaBulanQuery->whereHas('anggotaDitunjuk', static function (Builder $q) use ($user): void {
                $q->where('users.id', $user->id);
            });
        }

        if ($cari !== '') {
            $agendaBulanQuery->where(static function (Builder $q) use ($cari): void {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('lokasi', 'like', "%{$cari}%")
                    ->orWhere('deskripsi', 'like', "%{$cari}%");
            });
        }

        $daftarAgendaGrid = $agendaBulanQuery->orderBy('waktu_mulai')->get();

        $agendaByTanggal = [];
        $batasAwalGrid = $mulaiGrid->copy()->startOfDay();
        $batasAkhirGrid = $akhirGrid->copy()->startOfDay();

        foreach ($daftarAgendaGrid as $agendaItem) {
            if ($agendaItem->waktu_mulai === null || $agendaItem->waktu_selesai === null) {
                continue;
            }

            $mulaiItem = $agendaItem->waktu_mulai->copy()->startOfDay();
            $selesaiItem = $agendaItem->waktu_selesai->copy()->startOfDay();

            $cursor = $mulaiItem->lt($batasAwalGrid) ? $batasAwalGrid->copy() : $mulaiItem;
            $batas = $selesaiItem->gt($batasAkhirGrid) ? $batasAkhirGrid->copy() : $selesaiItem;

            while ($cursor->lte($batas)) {
                $kunci = $cursor->format('Y-m-d');
                $agendaByTanggal[$kunci][] = $agendaItem;
                $cursor->addDay();
            }
        }

        $hariKalender = [];
        $cursorKalender = $batasAwalGrid->copy();

        while ($cursorKalender->lte($batasAkhirGrid)) {
            $hariKalender[] = [
                'tanggal' => $cursorKalender->copy(),
                'kunci' => $cursorKalender->format('Y-m-d'),
                'dalamBulan' => $cursorKalender->month === $awalBulan->month,
                'hariIni' => $cursorKalender->isToday(),
            ];
            $cursorKalender->addDay();
        }

        $daftarAgendaBulan = $daftarAgendaGrid
            ->filter(static function (Agenda $item) use ($awalBulan, $akhirBulan): bool {
                return $item->waktu_mulai !== null
                    && $item->waktu_selesai !== null
                    && $item->waktu_mulai->lte($akhirBulan)
                    && $item->waktu_selesai->gte($awalBulan);
            })
            ->values();

        $bisaKelolaAgenda = $user->peran->bisaKelolaAgenda();
        $bisaLintasDivisi = $user->peran->bisaKelolaAgendaLintasDivisi();

        $daftarDivisi = $bisaLintasDivisi
            ? Divisi::query()->where('aktif', true)->orderBy('nama')->get()
            : ($user->divisi_id !== null
                ? Divisi::query()->where('id', $user->divisi_id)->get()
                : collect());

        $daftarKandidatTag = $bisaKelolaAgenda
            ? User::query()
                ->with('divisi:id,nama,kode')
                ->where('aktif', true)
                ->when(
                    ! $bisaLintasDivisi && $user->divisi_id !== null,
                    static fn (Builder $q): Builder => $q->where('divisi_id', $user->divisi_id)
                )
                ->orderBy('name')
                ->get(['id', 'name', 'divisi_id', 'peran', 'jabatan', 'nim'])
            : collect();

        return view('agenda.index', [
            'user' => $user,
            'bulanAktif' => $bulanAktif,
            'bulanSebelumnya' => $bulanSebelumnya,
            'bulanBerikutnya' => $bulanBerikutnya,
            'labelBulan' => $labelBulan,
            'hariKalender' => $hariKalender,
            'agendaByTanggal' => $agendaByTanggal,
            'daftarAgendaBulan' => $daftarAgendaBulan,
            'daftarDivisi' => $daftarDivisi,
            'daftarKandidatTag' => $daftarKandidatTag,
            'ringkasan' => $ringkasan,
            'bisaKelolaAgenda' => $bisaKelolaAgenda,
            'bisaLintasDivisi' => $bisaLintasDivisi,
            'bisaKelolaAbsensi' => $user->peran->bisaKelolaAbsensi(),
            'rawDivisi' => $rawDivisi,
            'filterJenis' => $filterJenis,
            'hanyaDitunjuk' => $hanyaDitunjuk,
            'cari' => $cari,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaKelolaAgenda()) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Superadmin, Ketua, atau Ketua Divisi yang dapat membuat agenda.');
        }

        ['validated' => $validated, 'waktuMulai' => $waktuMulai, 'waktuSelesai' => $waktuSelesai] = $this->validasiDanResolusiWaktu($request);

        $divisiId = $this->resolusiDivisiId($pelaku, $validated['divisi_id'] ?? null);
        $ditunjukIds = $this->resolusiDanValidasiTag($pelaku, $validated['ditunjuk_ids'] ?? []);

        $agenda = DB::transaction(function () use ($pelaku, $validated, $divisiId, $waktuMulai, $waktuSelesai, $ditunjukIds, $request): Agenda {
            $agendaBaru = Agenda::query()->create([
                'divisi_id' => $divisiId,
                'dibuat_oleh' => $pelaku->id,
                'nama_pembuat_snapshot' => $pelaku->name,
                'judul' => trim((string) $validated['judul']),
                'jenis' => (string) ($validated['jenis'] ?? 'rapat'),
                'lokasi' => trim((string) $validated['lokasi']),
                'deskripsi' => filled($validated['deskripsi'] ?? null) ? trim((string) $validated['deskripsi']) : null,
                'waktu_mulai' => $waktuMulai,
                'waktu_selesai' => $waktuSelesai,
                'kuota_peserta' => ! empty($validated['kuota_peserta']) ? (int) $validated['kuota_peserta'] : null,
                'perlu_pendaftaran' => $request->boolean('perlu_pendaftaran'),
                'status' => 'disetujui',
            ]);

            $agendaBaru->anggotaDitunjuk()->sync($ditunjukIds);

            LogAktivitas::catat(
                pelaku: $pelaku,
                aksi: 'agenda_created',
                modul: 'agenda',
                ringkasan: "Membuat agenda '{$agendaBaru->judul}' di {$agendaBaru->lokasi}.",
                entitas: $agendaBaru,
                dataBaru: [
                    'divisi_id' => $agendaBaru->divisi_id,
                    'judul' => $agendaBaru->judul,
                    'jenis' => $agendaBaru->jenis,
                    'lokasi' => $agendaBaru->lokasi,
                    'waktu_mulai' => $agendaBaru->waktu_mulai?->toDateTimeString(),
                    'waktu_selesai' => $agendaBaru->waktu_selesai?->toDateTimeString(),
                    'ditunjuk_ids' => $ditunjukIds,
                ],
                request: $request,
            );

            return $agendaBaru;
        });

        return redirect()
            ->route('agenda.index', ['bulan' => $agenda->waktu_mulai->format('Y-m')])
            ->with('status', "Agenda '{$agenda->judul}' berhasil ditambahkan ke kalender.");
    }

    public function update(Request $request, Agenda $agenda): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaKelolaAgenda()) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Superadmin, Ketua, atau Ketua Divisi yang dapat mengubah agenda.');
        }

        if ($pelaku->peran === Peran::KetuaDivisi && $agenda->divisi_id !== $pelaku->divisi_id) {
            abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi hanya dapat mengubah agenda divisinya sendiri.');
        }

        ['validated' => $validated, 'waktuMulai' => $waktuMulai, 'waktuSelesai' => $waktuSelesai] = $this->validasiDanResolusiWaktu($request);

        $divisiId = $this->resolusiDivisiId($pelaku, $validated['divisi_id'] ?? null, true);
        $ditunjukIds = $this->resolusiDanValidasiTag($pelaku, $validated['ditunjuk_ids'] ?? []);

        $dataLama = [
            'divisi_id' => $agenda->divisi_id,
            'judul' => $agenda->judul,
            'jenis' => $agenda->jenis,
            'lokasi' => $agenda->lokasi,
            'waktu_mulai' => $agenda->waktu_mulai?->toDateTimeString(),
            'waktu_selesai' => $agenda->waktu_selesai?->toDateTimeString(),
            'ditunjuk_ids' => $agenda->anggotaDitunjuk()->pluck('users.id')->all(),
        ];

        DB::transaction(function () use ($pelaku, $agenda, $validated, $divisiId, $waktuMulai, $waktuSelesai, $ditunjukIds, $dataLama, $request): void {
            $agenda->update([
                'divisi_id' => $divisiId,
                'judul' => trim((string) $validated['judul']),
                'jenis' => (string) ($validated['jenis'] ?? 'rapat'),
                'lokasi' => trim((string) $validated['lokasi']),
                'deskripsi' => filled($validated['deskripsi'] ?? null) ? trim((string) $validated['deskripsi']) : null,
                'waktu_mulai' => $waktuMulai,
                'waktu_selesai' => $waktuSelesai,
                'kuota_peserta' => ! empty($validated['kuota_peserta']) ? (int) $validated['kuota_peserta'] : null,
                'perlu_pendaftaran' => $request->boolean('perlu_pendaftaran'),
            ]);

            $agenda->anggotaDitunjuk()->sync($ditunjukIds);

            LogAktivitas::catat(
                pelaku: $pelaku,
                aksi: 'agenda_updated',
                modul: 'agenda',
                ringkasan: "Memperbarui agenda '{$agenda->judul}'.",
                entitas: $agenda,
                dataLama: $dataLama,
                dataBaru: [
                    'divisi_id' => $agenda->divisi_id,
                    'judul' => $agenda->judul,
                    'jenis' => $agenda->jenis,
                    'lokasi' => $agenda->lokasi,
                    'waktu_mulai' => $agenda->waktu_mulai?->toDateTimeString(),
                    'waktu_selesai' => $agenda->waktu_selesai?->toDateTimeString(),
                    'ditunjuk_ids' => $ditunjukIds,
                ],
                request: $request,
            );
        });

        return redirect()
            ->route('agenda.index', ['bulan' => $agenda->waktu_mulai->format('Y-m')])
            ->with('status', "Agenda '{$agenda->judul}' berhasil diperbarui.");
    }

    public function destroy(Request $request, Agenda $agenda): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaKelolaAgenda()) {
            abort(Response::HTTP_FORBIDDEN, 'Hanya Superadmin, Ketua, atau Ketua Divisi yang dapat menghapus agenda.');
        }

        if ($pelaku->peran === Peran::KetuaDivisi && $agenda->divisi_id !== $pelaku->divisi_id) {
            abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi hanya dapat menghapus agenda divisinya sendiri.');
        }

        $bulanRedirect = $agenda->waktu_mulai?->format('Y-m') ?? now()->format('Y-m');
        $judulAgenda = $agenda->judul;
        $dataLama = [
            'id' => $agenda->id,
            'divisi_id' => $agenda->divisi_id,
            'judul' => $judulAgenda,
            'jenis' => $agenda->jenis,
            'lokasi' => $agenda->lokasi,
        ];

        $agenda->delete();

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'agenda_deleted',
            modul: 'agenda',
            ringkasan: "Menghapus agenda '{$judulAgenda}'.",
            dataLama: $dataLama,
            request: $request,
        );

        return redirect()
            ->route('agenda.index', ['bulan' => $bulanRedirect])
            ->with('status', "Agenda '{$judulAgenda}' berhasil dihapus.");
    }

    /**
     * Memvalidasi field agenda baik dari form kalender (tanggal + jam) maupun timestamp langsung.
     *
     * @return array{validated: array<string, mixed>, waktuMulai: Carbon, waktuSelesai: Carbon}
     */
    private function validasiDanResolusiWaktu(Request $request): array
    {
        $pakaiTanggalJam = ! $request->filled('waktu_mulai');

        $rules = [
            'judul' => ['required', 'string', 'max:200'],
            'jenis' => ['nullable', 'string', Rule::in(array_keys(Agenda::JENIS_OPTIONS))],
            'lokasi' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
            'kuota_peserta' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'perlu_pendaftaran' => ['nullable', 'boolean'],
            'ditunjuk_ids' => ['nullable', 'array'],
            'ditunjuk_ids.*' => ['integer', 'exists:users,id'],
        ];

        if ($pakaiTanggalJam) {
            $rules['tanggal'] = ['required', 'date_format:Y-m-d'];
            $rules['jam_mulai'] = ['required', 'date_format:H:i'];
            $rules['jam_selesai'] = ['required', 'date_format:H:i', 'after:jam_mulai'];
        } else {
            $rules['waktu_mulai'] = ['required', 'date'];
            $rules['waktu_selesai'] = ['required', 'date', 'after:waktu_mulai'];
        }

        $validated = $request->validate($rules, [
            'judul.required' => 'Judul agenda wajib diisi.',
            'lokasi.required' => 'Ruangan / lokasi kegiatan wajib diisi.',
            'tanggal.required' => 'Tanggal agenda wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'waktu_mulai.required' => 'Waktu mulai wajib diisi.',
            'waktu_selesai.required' => 'Waktu selesai wajib diisi.',
            'waktu_selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
            'kuota_peserta.min' => 'Kuota peserta minimal 1 orang.',
        ]);

        if ($pakaiTanggalJam) {
            $waktuMulai = Carbon::parse($validated['tanggal'].' '.$validated['jam_mulai']);
            $waktuSelesai = Carbon::parse($validated['tanggal'].' '.$validated['jam_selesai']);
        } else {
            $waktuMulai = Carbon::parse((string) $validated['waktu_mulai']);
            $waktuSelesai = Carbon::parse((string) $validated['waktu_selesai']);
        }

        return [
            'validated' => $validated,
            'waktuMulai' => $waktuMulai,
            'waktuSelesai' => $waktuSelesai,
        ];
    }

    private function resolusiDivisiId(User $pelaku, mixed $rawDivisiId, bool $isUpdate = false): ?int
    {
        if ($pelaku->peran === Peran::KetuaDivisi) {
            if ($pelaku->divisi_id === null) {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi harus terdaftar pada divisi terlebih dahulu.');
            }

            if (! empty($rawDivisiId) && (int) $rawDivisiId !== $pelaku->divisi_id) {
                $pesan = $isUpdate
                    ? 'Ketua Divisi tidak dapat memindahkan agenda ke divisi lain.'
                    : 'Ketua Divisi hanya dapat membuat agenda untuk divisinya sendiri.';
                abort(Response::HTTP_FORBIDDEN, $pesan);
            }

            return $pelaku->divisi_id;
        }

        return ! empty($rawDivisiId) ? (int) $rawDivisiId : null;
    }

    /**
     * @param  array<int, mixed>  $rawIds
     * @return list<int>
     */
    private function resolusiDanValidasiTag(User $pelaku, array $rawIds): array
    {
        $ditunjukIds = collect($rawIds)
            ->filter(static fn (mixed $id): bool => is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($pelaku->peran === Peran::KetuaDivisi && $ditunjukIds !== []) {
            $adaLuarDivisi = User::query()
                ->whereIn('id', $ditunjukIds)
                ->where(static function (Builder $q) use ($pelaku): void {
                    $q->whereNull('divisi_id')->orWhere('divisi_id', '!=', $pelaku->divisi_id);
                })
                ->exists();

            if ($adaLuarDivisi) {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi hanya dapat men-tag anggota dari divisinya sendiri.');
            }
        }

        return $ditunjukIds;
    }
}
