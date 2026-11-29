<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Absensi;
use App\Models\Divisi;
use App\Models\LogAktivitas;
use App\Models\Persetujuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AnggotaDivisiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('divisi');

        if (! $user->peran->bisaPantauAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anggota tidak dapat mengakses halaman manajemen anggota dan divisi.');
        }

        $rawDivisi = trim((string) $request->query('divisi_id', ''));
        $filterAngkatan = trim((string) $request->query('angkatan', ''));
        $cari = trim((string) $request->query('cari', ''));

        if ($user->peran === Peran::KetuaDivisi) {
            if ($rawDivisi !== '' && (int) $rawDivisi !== $user->divisi_id) {
                abort(Response::HTTP_FORBIDDEN, 'Ketua Divisi hanya dapat memantau divisinya sendiri.');
            }

            if ($rawDivisi === '' && $user->divisi_id !== null) {
                $rawDivisi = (string) $user->divisi_id;
            }
        }

        $sudahFilterDivisi = $rawDivisi !== '';
        $filterDivisiId = ($rawDivisi !== '' && $rawDivisi !== 'inti') ? (int) $rawDivisi : null;
        $filterInti = ($rawDivisi === 'inti' && $user->peran !== Peran::KetuaDivisi);

        $divisiQuery = Divisi::query()
            ->withCount('users')
            ->orderBy('nama');

        if ($user->peran === Peran::KetuaDivisi) {
            $divisiQuery->where('id', $user->divisi_id);
        }

        $daftarDivisi = $divisiQuery->get();

        $totalSeluruhAnggota = User::query()
            ->when(
                $user->peran === Peran::KetuaDivisi,
                static fn (Builder $q): Builder => $q->where('divisi_id', $user->divisi_id)
            )
            ->count();

        $daftarAngkatan = User::query()
            ->whereNotNull('nim')
            ->get(['id', 'nim'])
            ->map(static fn (User $u): ?string => $u->tahunAngkatan())
            ->filter()
            ->merge(['2026', '2025', '2024', '2023'])
            ->unique()
            ->values()
            ->all();
        rsort($daftarAngkatan);

        if ($sudahFilterDivisi && ($filterInti || $filterDivisiId !== null)) {
            $anggotaQuery = User::query()
                ->with(['divisi', 'permintaanHapusMenunggu'])
                ->orderBy('name');

            if ($filterInti) {
                $anggotaQuery->whereNull('divisi_id');
            } elseif ($filterDivisiId !== null) {
                $anggotaQuery->where('divisi_id', $filterDivisiId);
            }

            if ($filterAngkatan !== '' && preg_match('/^\d{4}$/', $filterAngkatan) === 1) {
                $anggotaQuery->where(static function (Builder $q) use ($filterAngkatan): void {
                    $q->where('nim', 'like', "%.{$filterAngkatan}.%")
                        ->orWhere('nim', 'like', "{$filterAngkatan}%");
                });
            }

            if ($cari !== '') {
                $anggotaQuery->where(static function (Builder $q) use ($cari): void {
                    $q->where('name', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%")
                        ->orWhere('nim', 'like', "%{$cari}%");
                });
            }

            $daftarAnggota = $anggotaQuery->get();
        } else {
            $daftarAnggota = collect();
        }

        $bisaCrud = $user->peran->bisaCrudAnggotaDanDivisi();

        $permintaanHapusPending = $bisaCrud
            ? Persetujuan::query()
                ->with('persetujuanable.divisi')
                ->where('persetujuanable_type', User::class)
                ->where('tahap', 'hapus_anggota')
                ->where('keputusan', 'menunggu')
                ->latest()
                ->get()
            : collect();

        return view('anggota-divisi.index', [
            'user' => $user,
            'isSuperadmin' => $user->peran->isSuperadmin(),
            'bisaCrud' => $bisaCrud,
            'daftarDivisi' => $daftarDivisi,
            'daftarAnggota' => $daftarAnggota,
            'totalSeluruhAnggota' => $totalSeluruhAnggota,
            'sudahFilterDivisi' => $sudahFilterDivisi,
            'rawDivisi' => $rawDivisi,
            'permintaanHapusPending' => $permintaanHapusPending,
            'peranDikelola' => $user->peran->peranYangDapatDikelola(),
            'daftarAngkatan' => $daftarAngkatan,
            'filterDivisiId' => $filterDivisiId,
            'filterAngkatan' => $filterAngkatan,
            'cari' => $cari,
        ]);
    }

    public function storeDivisi(Request $request): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengelola divisi.');
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:divisi,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $divisi = Divisi::query()->create([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'aktif' => $request->boolean('aktif', true),
        ]);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'division_created',
            modul: 'anggota_divisi',
            ringkasan: "Menambahkan divisi baru '{$divisi->nama}' ({$divisi->kode}).",
            entitas: $divisi,
            dataBaru: $divisi->toArray(),
            request: $request,
        );

        return back()->with('status', "Divisi {$divisi->nama} berhasil ditambahkan.");
    }

    public function updateDivisi(Request $request, Divisi $divisi): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengubah divisi.');
        }

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('divisi', 'kode')->ignore($divisi->id)],
            'nama' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $dataLama = $divisi->toArray();

        $divisi->update([
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => trim($validated['nama']),
            'deskripsi' => $validated['deskripsi'] ?? null,
            'aktif' => $request->boolean('aktif'),
        ]);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'division_updated',
            modul: 'anggota_divisi',
            ringkasan: "Memperbarui data divisi '{$divisi->nama}'.",
            entitas: $divisi,
            dataLama: $dataLama,
            dataBaru: $divisi->fresh()?->toArray(),
            request: $request,
        );

        return back()->with('status', "Data divisi {$divisi->nama} berhasil diperbarui.");
    }

    /**
     * @throws ValidationException
     */
    public function destroyDivisi(Request $request, Divisi $divisi): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menghapus divisi.');
        }

        if ($divisi->users()->exists()) {
            throw ValidationException::withMessages([
                'divisi' => "Divisi {$divisi->nama} tidak dapat dihapus karena masih memiliki anggota aktif/terdaftar.",
            ]);
        }

        $dataLama = $divisi->toArray();
        $namaDivisi = $divisi->nama;
        $divisi->delete();

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'division_deleted',
            modul: 'anggota_divisi',
            ringkasan: "Menghapus divisi '{$namaDivisi}'.",
            dataLama: $dataLama,
            request: $request,
        );

        return back()->with('status', "Divisi {$namaDivisi} berhasil dihapus.");
    }

    public function storeAnggota(Request $request): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menambah anggota.');
        }

        $peranDiizinkan = array_map(
            static fn (Peran $peran): string => $peran->value,
            $pelaku->peran->peranYangDapatDikelola(),
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'nim' => ['nullable', 'string', 'max:30', 'unique:users,nim'],
            'password' => ['required', 'string', 'min:8'],
            'peran' => ['required', 'string', Rule::in($peranDiizinkan)],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'periode_aktif' => ['nullable', 'string', 'max:20'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $peranTarget = Peran::from($validated['peran']);

        $anggota = User::query()->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'nim' => ! empty($validated['nim']) ? trim((string) $validated['nim']) : null,
            'password' => Hash::make($validated['password']),
            'peran' => $peranTarget,
            'jabatan' => ! empty($validated['jabatan']) ? trim((string) $validated['jabatan']) : $peranTarget->label(),
            'divisi_id' => $validated['divisi_id'] ?? null,
            'no_hp' => ! empty($validated['no_hp']) ? trim((string) $validated['no_hp']) : null,
            'periode_aktif' => ! empty($validated['periode_aktif']) ? trim((string) $validated['periode_aktif']) : ($pelaku->periode_aktif ?? '2026/2027'),
            'akun_jabatan' => $peranTarget !== Peran::Anggota,
            'aktif' => $request->boolean('aktif', true),
            'email_verified_at' => now(),
        ]);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'member_created',
            modul: 'anggota_divisi',
            ringkasan: "Menambahkan akun {$anggota->name} ({$anggota->labelJabatan()}).",
            entitas: $anggota,
            dataBaru: [
                'email' => $anggota->email,
                'nim' => $anggota->nim,
                'peran' => $anggota->peran->value,
                'divisi_id' => $anggota->divisi_id,
            ],
            request: $request,
        );

        return back()->with('status', "Data {$anggota->name} berhasil ditambahkan.");
    }

    public function updateAnggota(Request $request, User $anggota): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengubah data anggota.');
        }

        $peranDikelola = $pelaku->peran->peranYangDapatDikelola();

        if (! in_array($anggota->peran, $peranDikelola, true)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak berwenang mengubah akun dengan kedudukan ini.');
        }

        $peranDiizinkan = array_map(
            static fn (Peran $peran): string => $peran->value,
            $peranDikelola,
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($anggota->id)],
            'nim' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nim')->ignore($anggota->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'peran' => ['required', 'string', Rule::in($peranDiizinkan)],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'divisi_id' => ['nullable', 'integer', 'exists:divisi,id'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'periode_aktif' => ['nullable', 'string', 'max:20'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $dataLama = [
            'name' => $anggota->name,
            'email' => $anggota->email,
            'nim' => $anggota->nim,
            'peran' => $anggota->peran->value,
            'divisi_id' => $anggota->divisi_id,
            'aktif' => $anggota->aktif,
        ];

        $peranTarget = Peran::from($validated['peran']);

        $payload = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'nim' => ! empty($validated['nim']) ? trim((string) $validated['nim']) : null,
            'peran' => $peranTarget,
            'jabatan' => ! empty($validated['jabatan']) ? trim((string) $validated['jabatan']) : $peranTarget->label(),
            'divisi_id' => $validated['divisi_id'] ?? null,
            'no_hp' => ! empty($validated['no_hp']) ? trim((string) $validated['no_hp']) : null,
            'periode_aktif' => ! empty($validated['periode_aktif']) ? trim((string) $validated['periode_aktif']) : $anggota->periode_aktif,
            'akun_jabatan' => $peranTarget !== Peran::Anggota,
            'aktif' => $request->boolean('aktif'),
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make((string) $validated['password']);
        }

        $anggota->update($payload);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'member_updated',
            modul: 'anggota_divisi',
            ringkasan: "Memperbarui biodata/peran {$anggota->name}.",
            entitas: $anggota,
            dataLama: $dataLama,
            dataBaru: [
                'name' => $anggota->name,
                'email' => $anggota->email,
                'nim' => $anggota->nim,
                'peran' => $anggota->peran->value,
                'divisi_id' => $anggota->divisi_id,
                'aktif' => $anggota->aktif,
            ],
            request: $request,
        );

        return back()->with('status', "Data {$anggota->name} berhasil diperbarui.");
    }

    /**
     * Superadmin menghapus anggota langsung; Ketua wajib mengajukan persetujuan Superadmin.
     *
     * @throws ValidationException
     */
    public function destroyAnggota(Request $request, User $anggota): RedirectResponse
    {
        $pelaku = $request->user();

        if (! $pelaku->peran->bisaCrudAnggotaDanDivisi()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menghapus data anggota.');
        }

        if ($anggota->id === $pelaku->id) {
            throw ValidationException::withMessages([
                'anggota' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.',
            ]);
        }

        if ($anggota->peran->isSuperadmin()) {
            abort(Response::HTTP_FORBIDDEN, 'Akun Superadmin tidak dapat dihapus melalui modul ini.');
        }

        if ($pelaku->peran === Peran::Ketua && $anggota->peran === Peran::Ketua) {
            abort(Response::HTTP_FORBIDDEN, 'Ketua tidak dapat menghapus akun Ketua.');
        }

        if ($pelaku->peran->isSuperadmin()) {
            $namaTarget = $anggota->name;

            DB::transaction(function () use ($pelaku, $anggota, $namaTarget, $request): void {
                Persetujuan::query()
                    ->where('persetujuanable_type', User::class)
                    ->where('persetujuanable_id', $anggota->id)
                    ->where('tahap', 'hapus_anggota')
                    ->where('keputusan', 'menunggu')
                    ->update([
                        'keputusan' => 'disetujui',
                        'penyetuju_id' => $pelaku->id,
                        'nama_penyetuju_snapshot' => $pelaku->name,
                        'jabatan_penyetuju_snapshot' => $pelaku->labelJabatan(),
                        'diputuskan_pada' => now(),
                    ]);

                Absensi::query()->where('user_id', $anggota->id)->delete();

                $dataLama = [
                    'id' => $anggota->id,
                    'name' => $anggota->name,
                    'email' => $anggota->email,
                    'nim' => $anggota->nim,
                    'peran' => $anggota->peran->value,
                ];

                $anggota->delete();

                LogAktivitas::catat(
                    pelaku: $pelaku,
                    aksi: 'member_deleted_by_superadmin',
                    modul: 'anggota_divisi',
                    ringkasan: "Superadmin menghapus permanen data anggota {$namaTarget}.",
                    dataLama: $dataLama,
                    request: $request,
                );
            });

            return back()->with('status', "Data anggota {$namaTarget} berhasil dihapus permanen.");
        }

        $sudahDiajukan = Persetujuan::query()
            ->where('persetujuanable_type', User::class)
            ->where('persetujuanable_id', $anggota->id)
            ->where('tahap', 'hapus_anggota')
            ->where('keputusan', 'menunggu')
            ->exists();

        if ($sudahDiajukan) {
            throw ValidationException::withMessages([
                'anggota' => "Penghapusan {$anggota->name} sudah diajukan dan sedang menunggu persetujuan Superadmin.",
            ]);
        }

        $putaran = ((int) Persetujuan::query()
            ->where('persetujuanable_type', User::class)
            ->where('persetujuanable_id', $anggota->id)
            ->where('tahap', 'hapus_anggota')
            ->max('putaran')) + 1;

        $catatan = trim((string) $request->input('alasan_hapus'));

        $persetujuan = Persetujuan::query()->create([
            'persetujuanable_type' => User::class,
            'persetujuanable_id' => $anggota->id,
            'putaran' => $putaran,
            'tahap' => 'hapus_anggota',
            'urutan' => 1,
            'keputusan' => 'menunggu',
            'catatan' => $catatan !== '' ? $catatan : "Diajukan oleh Ketua ({$pelaku->name}) untuk menghapus {$anggota->name}.",
        ]);

        LogAktivitas::catat(
            pelaku: $pelaku,
            aksi: 'member_deletion_requested',
            modul: 'anggota_divisi',
            ringkasan: "Ketua mengajukan persetujuan hapus anggota {$anggota->name} kepada Superadmin.",
            entitas: $persetujuan,
            dataBaru: [
                'target_user_id' => $anggota->id,
                'target_name' => $anggota->name,
                'catatan' => $persetujuan->catatan,
            ],
            request: $request,
        );

        return back()->with('status', "Permintaan penghapusan {$anggota->name} berhasil diajukan dan menunggu persetujuan Superadmin.");
    }

    /**
     * @throws ValidationException
     */
    public function setujuiHapusAnggota(Request $request, Persetujuan $persetujuan): RedirectResponse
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
    public function tolakHapusAnggota(Request $request, Persetujuan $persetujuan): RedirectResponse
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
