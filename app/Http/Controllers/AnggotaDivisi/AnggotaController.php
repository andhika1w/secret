<?php

declare(strict_types=1);

namespace App\Http\Controllers\AnggotaDivisi;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\LogAktivitas;
use App\Models\Persetujuan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class AnggotaController extends Controller
{
    public function store(Request $request): RedirectResponse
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
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $peranTarget = Peran::from($validated['peran']);
        $pathFoto = $request->hasFile('foto_profil')
            ? $request->file('foto_profil')->store('foto-profil', 'public')
            : null;

        $anggota = User::query()->create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'nim' => ! empty($validated['nim']) ? trim((string) $validated['nim']) : null,
            'password' => Hash::make($validated['password']),
            'peran' => $peranTarget,
            'jabatan' => ! empty($validated['jabatan']) ? trim((string) $validated['jabatan']) : $peranTarget->label(),
            'divisi_id' => $validated['divisi_id'] ?? null,
            'no_hp' => ! empty($validated['no_hp']) ? trim((string) $validated['no_hp']) : null,
            'foto_profil' => $pathFoto,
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

    public function update(Request $request, User $anggota): RedirectResponse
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
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto_profil' => ['nullable', 'boolean'],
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
            $anggota->remember_token = Str::random(60);
        }

        $fotoLama = $anggota->foto_profil;
        $fotoBaru = null;

        if ($request->hasFile('foto_profil')) {
            $fotoBaru = $request->file('foto_profil')->store('foto-profil', 'public');
            $payload['foto_profil'] = $fotoBaru;
        } elseif ($request->boolean('hapus_foto_profil')) {
            $payload['foto_profil'] = null;
        }

        $anggota->update($payload);

        if (($fotoBaru !== null || $request->boolean('hapus_foto_profil')) && $fotoLama && Storage::disk('public')->exists($fotoLama)) {
            Storage::disk('public')->delete($fotoLama);
        }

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
    public function destroy(Request $request, User $anggota): RedirectResponse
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

            $fotoLama = DB::transaction(function () use ($pelaku, $anggota, &$namaTarget, $request): ?string {
                $terkunci = User::query()
                    ->whereKey($anggota->getKey())
                    ->lockForUpdate()
                    ->first();

                if ($terkunci === null) {
                    return null;
                }

                if ($terkunci->id === $pelaku->id) {
                    throw ValidationException::withMessages([
                        'anggota' => 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.',
                    ]);
                }

                if ($terkunci->peran->isSuperadmin()) {
                    abort(Response::HTTP_FORBIDDEN, 'Akun Superadmin tidak dapat dihapus melalui modul ini.');
                }

                $namaTarget = $terkunci->name;

                Persetujuan::query()
                    ->where('persetujuanable_type', User::class)
                    ->where('persetujuanable_id', $terkunci->id)
                    ->where('tahap', 'hapus_anggota')
                    ->where('keputusan', 'menunggu')
                    ->update([
                        'keputusan' => 'disetujui',
                        'penyetuju_id' => $pelaku->id,
                        'nama_penyetuju_snapshot' => $pelaku->name,
                        'jabatan_penyetuju_snapshot' => $pelaku->labelJabatan(),
                        'diputuskan_pada' => now(),
                    ]);

                Absensi::query()->where('user_id', $terkunci->id)->delete();

                $dataLama = [
                    'id' => $terkunci->id,
                    'name' => $terkunci->name,
                    'email' => $terkunci->email,
                    'nim' => $terkunci->nim,
                    'peran' => $terkunci->peran->value,
                ];

                $fotoDihapus = $terkunci->foto_profil;
                $terkunci->delete();

                LogAktivitas::catat(
                    pelaku: $pelaku,
                    aksi: 'member_deleted_by_superadmin',
                    modul: 'anggota_divisi',
                    ringkasan: "Superadmin menghapus permanen data anggota {$namaTarget}.",
                    dataLama: $dataLama,
                    request: $request,
                );

                return $fotoDihapus;
            });

            if ($fotoLama && Storage::disk('public')->exists($fotoLama)) {
                Storage::disk('public')->delete($fotoLama);
            }

            return back()->with('status', "Data anggota {$namaTarget} berhasil dihapus permanen.");
        }

        $validatedHapus = $request->validate([
            'alasan_hapus' => ['nullable', 'string', 'max:500'],
        ], [
            'alasan_hapus.max' => 'Alasan penghapusan maksimal 500 karakter.',
        ]);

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

        $catatan = trim((string) ($validatedHapus['alasan_hapus'] ?? ''));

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
}
