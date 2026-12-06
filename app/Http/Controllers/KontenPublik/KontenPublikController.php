<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\Controller;
use App\Models\BukuPeriode;
use App\Models\Divisi;
use App\Models\Faq;
use App\Models\Program;
use App\Models\Subscriber;
use App\Models\Testimoni;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panel admin terpusat untuk mengelola konten landing page publik (Program, Testimoni, FAQ, Subscriber).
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
        if (! in_array($tabAktif, ['program', 'testimoni', 'faq', 'subscriber', 'buku'], true)) {
            $tabAktif = 'program';
        }

        $daftarDivisi = Divisi::query()
            ->where('aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        $daftarProgram = Program::query()
            ->with('divisi:id,kode,nama')
            ->orderByDesc('aktif')
            ->orderByDesc('unggulan')
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->get();

        $daftarTestimoni = Testimoni::query()
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->get();

        $daftarFaq = Faq::query()
            ->orderByDesc('aktif')
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->get();

        $daftarSubscriber = Subscriber::query()
            ->orderByDesc('berlangganan_pada')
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

        return view('konten-publik.index', [
            'tabAktif' => $tabAktif,
            'daftarDivisi' => $daftarDivisi,
            'daftarProgram' => $daftarProgram,
            'daftarTestimoni' => $daftarTestimoni,
            'daftarFaq' => $daftarFaq,
            'daftarSubscriber' => $daftarSubscriber,
            'daftarBukuPeriode' => $daftarBukuPeriode,
            'daftarAkunPilihan' => $daftarAkunPilihan,
            'bukuTerbukaId' => $bukuTerbukaId,
            'ringkasan' => [
                'program_total' => $daftarProgram->count(),
                'program_aktif' => $daftarProgram->where('aktif', true)->count(),
                'testimoni_total' => $daftarTestimoni->count(),
                'testimoni_aktif' => $daftarTestimoni->where('aktif', true)->count(),
                'faq_total' => $daftarFaq->count(),
                'faq_aktif' => $daftarFaq->where('aktif', true)->count(),
                'subscriber_total' => $daftarSubscriber->count(),
                'subscriber_aktif' => $daftarSubscriber->where('aktif', true)->count(),
                'buku_total' => $daftarBukuPeriode->count(),
                'buku_aktif' => $daftarBukuPeriode->where('aktif', true)->count(),
            ],
        ]);
    }
}
