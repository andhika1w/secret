<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\Controller;
use App\Models\BukuPeriode;
use App\Models\Divisi;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel admin terpusat untuk mengelola konten landing page publik (Program & Buku Periode).
 */
class KontenPublikController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengelola konten landing page.');
        }

        $tabAktif = (string) $request->query('tab', 'program');
        if (! in_array($tabAktif, ['program', 'buku'], true)) {
            $tabAktif = 'program';
        }

        $daftarDivisi = Divisi::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'deskripsi']);

        $deskripsiPerLabel = [];
        foreach ($daftarDivisi as $div) {
            $ket = $div->deskripsi ?: "Unit kerja fungsional Divisi {$div->nama} Biro TI.";
            $deskripsiPerLabel[mb_strtolower('Divisi '.$div->nama)] = $ket;
            $deskripsiPerLabel[mb_strtolower($div->nama)] = $ket;
        }

        $daftarProgram = Program::query()
            ->with('divisi:id,kode,nama')
            ->orderByDesc('aktif')
            ->orderByDesc('unggulan')
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->get();

        $daftarBukuPeriode = BukuPeriode::query()
            ->with('anggota')
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderByDesc('periode')
            ->orderByDesc('id')
            ->get();

        $daftarAkunPilihan = User::query()
            ->with('divisi:id,nama,deskripsi')
            ->orderByDesc('aktif')
            ->orderBy('name')
            ->get(['id', 'divisi_id', 'name', 'email', 'peran', 'jabatan', 'nim', 'periode_aktif', 'aktif']);

        $bukuTerbukaId = (int) $request->query('buku', $daftarBukuPeriode->first()?->id ?? 0);
        $flipbookPreviewById = $daftarBukuPeriode
            ->mapWithKeys(static fn (BukuPeriode $b): array => [
                (int) $b->id => $b->toFlipbookPayload($deskripsiPerLabel),
            ])
            ->all();

        return view('konten-publik.index', [
            'tabAktif' => $tabAktif,
            'daftarDivisi' => $daftarDivisi,
            'daftarProgram' => $daftarProgram,
            'daftarBukuPeriode' => $daftarBukuPeriode,
            'daftarAkunPilihan' => $daftarAkunPilihan,
            'bukuTerbukaId' => $bukuTerbukaId,
            'flipbookPreviewById' => $flipbookPreviewById,
            'ringkasan' => [
                'program_total' => $daftarProgram->count(),
                'program_aktif' => $daftarProgram->where('aktif', true)->count(),
                'buku_total' => $daftarBukuPeriode->count(),
                'buku_aktif' => $daftarBukuPeriode->where('aktif', true)->count(),
            ],
        ]);
    }
}
