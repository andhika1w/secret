<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Http\Requests\StoreSubscriberRequest;
use App\Models\Divisi;
use App\Models\Faq;
use App\Models\Pengumuman;
use App\Models\Program;
use App\Models\Subscriber;
use App\Models\Testimoni;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View
    {
        Pengumuman::sinkronkanTerjadwal();

        $daftarProgram = Program::query()
            ->with('divisi:id,nama,kode')
            ->aktif()
            ->orderByDesc('unggulan')
            ->orderBy('urutan')
            ->limit(4)
            ->get();

        $pengumumanTerbaru = Pengumuman::query()
            ->terlihatOleh(null)
            ->where('status', Pengumuman::STATUS_TERBIT)
            ->orderByDesc('disematkan')
            ->orderByDesc('dipublikasikan_pada')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $daftarTestimoni = Testimoni::query()
            ->aktif()
            ->orderBy('urutan')
            ->limit(6)
            ->get();

        $daftarFaq = Faq::query()
            ->aktif()
            ->orderBy('urutan')
            ->limit(8)
            ->get();

        $pengurusInti = User::query()
            ->where('aktif', true)
            ->whereIn('peran', [
                Peran::Ketua->value,
                Peran::BhpSekretaris->value,
                Peran::BhpBendahara->value,
                Peran::SuperadminPembimbing->value,
                Peran::SuperadminKaprodi->value,
            ])
            ->orderByRaw("CASE peran
                WHEN 'ketua' THEN 1
                WHEN 'bhp_sekretaris' THEN 2
                WHEN 'bhp_bendahara' THEN 3
                WHEN 'superadmin_pembimbing' THEN 4
                WHEN 'superadmin_kaprodi' THEN 5
                ELSE 6 END")
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'peran', 'jabatan', 'nim', 'periode_aktif', 'foto_profil']);

        $daftarDivisiProfil = Divisi::query()
            ->where('aktif', true)
            ->with([
                'users' => static function ($query): void {
                    $query->where('aktif', true)
                        ->whereIn('peran', [Peran::KetuaDivisi->value, Peran::Anggota->value])
                        ->orderByRaw("CASE WHEN peran = 'ketua_divisi' THEN 0 ELSE 1 END")
                        ->orderBy('name')
                        ->select(['id', 'divisi_id', 'name', 'email', 'peran', 'jabatan', 'nim', 'periode_aktif', 'foto_profil']);
                },
            ])
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'deskripsi']);

        $statistik = [
            'anggota' => User::query()
                ->where('aktif', true)
                ->whereNotIn('peran', [
                    Peran::SuperadminPembimbing->value,
                    Peran::SuperadminKaprodi->value,
                ])
                ->count(),
            'divisi' => Divisi::query()->where('aktif', true)->count(),
            'program' => Program::query()->aktif()->count(),
            'pengumuman' => Pengumuman::query()
                ->terlihatOleh(null)
                ->where('status', Pengumuman::STATUS_TERBIT)
                ->count(),
        ];

        return view('beranda.index', [
            'daftarProgram' => $daftarProgram,
            'pengumumanTerbaru' => $pengumumanTerbaru,
            'daftarTestimoni' => $daftarTestimoni,
            'daftarFaq' => $daftarFaq,
            'pengurusInti' => $pengurusInti,
            'daftarDivisiProfil' => $daftarDivisiProfil,
            'statistik' => $statistik,
        ]);
    }

    public function program(Request $request): View
    {
        $kategoriAktif = trim((string) $request->query('kategori', ''));
        $cari = trim((string) $request->query('cari', ''));

        $daftarKategori = Program::query()
            ->aktif()
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $query = Program::query()
            ->with('divisi:id,nama,kode')
            ->aktif()
            ->orderByDesc('unggulan')
            ->orderBy('urutan')
            ->orderByDesc('id');

        if ($kategoriAktif !== '') {
            $query->where('kategori', $kategoriAktif);
        }

        if ($cari !== '') {
            $query->where(static function (Builder $q) use ($cari): void {
                $q->where('judul', 'like', "%{$cari}%")
                    ->orWhere('ringkasan', 'like', "%{$cari}%");
            });
        }

        return view('program.index', [
            'daftarProgram' => $query->get(),
            'daftarKategori' => $daftarKategori,
            'kategoriAktif' => $kategoriAktif,
            'cari' => $cari,
        ]);
    }

    public function subscribe(StoreSubscriberRequest $request): RedirectResponse
    {
        Subscriber::query()->create([
            'email' => $request->validated('email'),
            'aktif' => true,
            'berlangganan_pada' => now(),
        ]);

        return redirect()
            ->to(route('beranda').'#newsletter')
            ->with('status_langganan', 'Terima kasih! Alamat surel Anda berhasil terdaftar untuk menerima kabar terbaru Biro TI.');
    }
}
