<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Divisi;
use App\Models\GaleriKegiatan;
use App\Models\Pengumuman;
use App\Models\PengurusIntiPublik;
use App\Models\Program;
use App\Models\Testimoni;
use App\Models\User;
use App\Models\VisiMisiPublik;
use App\Services\PengaturanSitusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public const CACHE_KEY_BERANDA = 'publik:beranda:v4';

    public static function hapusCachePublik(): void
    {
        Cache::forget(self::CACHE_KEY_BERANDA);
        PengaturanSitusService::bersihkanCache();
        // Bersihkan juga kunci versi lama bila masih tersisa di penyimpanan cache
        Cache::forget('publik:beranda:v3');
        Cache::forget('publik:profil_biro:v2');
        Cache::forget('publik:beranda:v2');
        Cache::forget('publik:beranda:v1');
        Cache::forget('publik:profil_biro:v1');
    }

    public function index(): View
    {
        Pengumuman::sinkronkanTerjadwal();
        $situs = PengaturanSitusService::semua();

        // Simpan hanya array primitif di cache agar kompatibel dengan serializable_classes => false.
        $raw = Cache::remember(self::CACHE_KEY_BERANDA, 300, static function (): array {
            $daftarProgram = Program::query()
                ->with('divisi:id,nama,kode')
                ->aktif()
                ->where('unggulan', true)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get()
                ->map(static fn (Program $program): array => [
                    'attrs' => $program->getAttributes(),
                    'divisi' => $program->divisi?->getAttributes(),
                ])
                ->all();

            $visiDb = VisiMisiPublik::query()
                ->aktif()
                ->where('jenis', VisiMisiPublik::JENIS_VISI)
                ->orderBy('urutan')
                ->orderBy('id')
                ->pluck('isi')
                ->all();

            $misiDb = VisiMisiPublik::query()
                ->aktif()
                ->where('jenis', VisiMisiPublik::JENIS_MISI)
                ->orderBy('urutan')
                ->orderBy('id')
                ->pluck('isi')
                ->all();

            return [
                'daftarProgram' => $daftarProgram,
                'pengumumanTerbaru' => Pengumuman::query()
                    ->terlihatOleh(null)
                    ->where('status', Pengumuman::STATUS_TERBIT)
                    ->orderByDesc('disematkan')
                    ->orderByDesc('dipublikasikan_pada')
                    ->orderByDesc('id')
                    ->limit(4)
                    ->get()
                    ->map(static fn (Pengumuman $item): array => $item->getAttributes())
                    ->all(),
                'daftarTestimoni' => Testimoni::query()
                    ->aktif()
                    ->orderBy('urutan')
                    ->limit(6)
                    ->get()
                    ->map(static fn (Testimoni $item): array => $item->getAttributes())
                    ->all(),
                'daftarGaleri' => GaleriKegiatan::query()
                    ->aktif()
                    ->orderBy('urutan')
                    ->orderByDesc('tanggal_kegiatan')
                    ->orderByDesc('id')
                    ->limit(9)
                    ->get()
                    ->map(static fn (GaleriKegiatan $item): array => $item->getAttributes())
                    ->all(),
                'daftarPengurusInti' => PengurusIntiPublik::query()->exists()
                    ? PengurusIntiPublik::query()
                        ->aktif()
                        ->orderBy('urutan')
                        ->orderBy('id')
                        ->get()
                        ->map(static fn (PengurusIntiPublik $item): array => [
                            'nama' => $item->nama,
                            'jabatan' => $item->jabatan,
                            'foto' => $item->urlFoto(),
                        ])
                        ->all()
                    : User::query()
                        ->with('divisi:id,nama')
                        ->where('aktif', true)
                        ->whereIn('peran', [
                            Peran::Ketua->value,
                            Peran::BhpSekretaris->value,
                            Peran::BhpBendahara->value,
                            Peran::KetuaDivisi->value,
                        ])
                        ->orderByRaw("CASE peran
                            WHEN 'ketua' THEN 1
                            WHEN 'bhp_sekretaris' THEN 2
                            WHEN 'bhp_bendahara' THEN 3
                            WHEN 'ketua_divisi' THEN 4
                            ELSE 5 END")
                        ->orderBy('divisi_id')
                        ->orderBy('name')
                        ->get(['id', 'divisi_id', 'name', 'peran', 'jabatan'])
                        ->map(static fn (User $u): array => [
                            'nama' => $u->name,
                            'jabatan' => $u->labelJabatan(),
                            'foto' => null,
                        ])
                        ->all(),
                'visi' => $visiDb,
                'misi' => $misiDb,
                'statistik' => [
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
                ],
            ];
        });

        $daftarProgram = collect($raw['daftarProgram'])->map(static function (array $entry): Program {
            $program = (new Program)->newFromBuilder($entry['attrs']);
            $program->setRelation(
                'divisi',
                $entry['divisi'] !== null ? (new Divisi)->newFromBuilder($entry['divisi']) : null,
            );

            return $program;
        });

        $defaultVm = PengaturanSitusService::defaultVisiMisi();
        $pakaiDefaultVm = empty($raw['visi']) && empty($raw['misi']);
        $statistik = $raw['statistik'];

        foreach (['anggota', 'divisi', 'program', 'pengumuman'] as $statKey) {
            $override = trim($situs["situs_stat_{$statKey}_override"] ?? '');
            if ($override !== '' && ctype_digit($override)) {
                $statistik[$statKey] = (int) $override;
            }
        }

        return view('beranda.index', [
            'daftarProgram' => $daftarProgram,
            'pengumumanTerbaru' => Pengumuman::hydrate($raw['pengumumanTerbaru']),
            'daftarTestimoni' => Testimoni::hydrate($raw['daftarTestimoni']),
            'daftarGaleri' => GaleriKegiatan::hydrate($raw['daftarGaleri']),
            'daftarPengurusInti' => $raw['daftarPengurusInti'] ?? [],
            'daftarVisi' => $pakaiDefaultVm ? $defaultVm['visi'] : $raw['visi'],
            'daftarMisi' => $pakaiDefaultVm ? $defaultVm['misi'] : $raw['misi'],
            'statistik' => $statistik,
            'situs' => $situs,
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
}
