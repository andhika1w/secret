<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Http\Requests\StoreSubscriberRequest;
use App\Models\BukuPeriode;
use App\Models\Divisi;
use App\Models\Faq;
use App\Models\GaleriKegiatan;
use App\Models\Pengumuman;
use App\Models\Program;
use App\Models\Subscriber;
use App\Models\Testimoni;
use App\Models\User;
use App\Models\VisiMisiPublik;
use App\Services\PengaturanSitusService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public const CACHE_KEY_BERANDA = 'publik:beranda:v2';

    public const CACHE_KEY_PROFIL = 'publik:profil_biro:v2';

    public static function hapusCachePublik(): void
    {
        Cache::forget(self::CACHE_KEY_BERANDA);
        Cache::forget(self::CACHE_KEY_PROFIL);
        PengaturanSitusService::bersihkanCache();
        // Bersihkan juga kunci versi lama bila masih tersisa di penyimpanan cache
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
                ->orderByDesc('unggulan')
                ->orderBy('urutan')
                ->limit(4)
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
                'daftarFaq' => Faq::query()
                    ->aktif()
                    ->orderBy('urutan')
                    ->limit(8)
                    ->get()
                    ->map(static fn (Faq $item): array => $item->getAttributes())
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
            'daftarFaq' => Faq::hydrate($raw['daftarFaq']),
            'daftarGaleri' => GaleriKegiatan::hydrate($raw['daftarGaleri']),
            'daftarVisi' => $pakaiDefaultVm ? $defaultVm['visi'] : $raw['visi'],
            'daftarMisi' => $pakaiDefaultVm ? $defaultVm['misi'] : $raw['misi'],
            'statistik' => $statistik,
            'situs' => $situs,
        ]);
    }

    public function profil(Request $request): View
    {
        // Simpan hanya array primitif di cache agar tidak berubah menjadi __PHP_Incomplete_Class.
        $raw = Cache::remember(self::CACHE_KEY_PROFIL, 300, function (): array {
            $direktori = $this->dataDirektoriProfil();

            return [
                'pengurusInti' => $direktori['pengurusInti']
                    ->map(static fn (User $u): array => $u->getAttributes())
                    ->all(),
                'daftarDivisiProfil' => $direktori['daftarDivisiProfil']
                    ->map(static fn (Divisi $divisi): array => [
                        'attrs' => $divisi->getAttributes(),
                        'users' => $divisi->users
                            ->map(static fn (User $u): array => $u->getAttributes())
                            ->all(),
                        'programs' => $divisi->programs
                            ->map(static fn (Program $p): array => $p->getAttributes())
                            ->all(),
                    ])
                    ->all(),
                'programInti' => $direktori['programInti']
                    ->map(static fn (Program $p): array => $p->getAttributes())
                    ->all(),
                'daftarBukuAngkatan' => $direktori['daftarBukuAngkatan'],
            ];
        });

        $daftarDivisiProfil = collect($raw['daftarDivisiProfil'])->map(static function (array $entry): Divisi {
            $divisi = (new Divisi)->newFromBuilder($entry['attrs']);
            $divisi->setRelation('users', User::hydrate($entry['users']));
            $divisi->setRelation('programs', Program::hydrate($entry['programs']));

            return $divisi;
        });

        return view('profil-biro.index', [
            'pengurusInti' => User::hydrate($raw['pengurusInti']),
            'daftarDivisiProfil' => $daftarDivisiProfil,
            'programInti' => Program::hydrate($raw['programInti']),
            'daftarBukuAngkatan' => $raw['daftarBukuAngkatan'],
            'deptAwal' => trim((string) $request->query('dept', 'inti')),
            'tabAwal' => in_array($request->query('tab'), ['anggota', 'program'], true)
                ? (string) $request->query('tab')
                : 'anggota',
        ]);
    }

    /**
     * Memuat data pengurus inti, divisi aktif beserta anggotanya, dan program kerja per divisi.
     *
     * @return array{
     *     pengurusInti: \Illuminate\Database\Eloquent\Collection<int, User>,
     *     daftarDivisiProfil: \Illuminate\Database\Eloquent\Collection<int, Divisi>,
     *     programInti: \Illuminate\Database\Eloquent\Collection<int, Program>
     * }
     */
    private function dataDirektoriProfil(): array
    {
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
                'programs' => static function ($query): void {
                    $query->where('aktif', true)
                        ->orderByDesc('unggulan')
                        ->orderBy('urutan')
                        ->select(['id', 'divisi_id', 'judul', 'slug', 'kategori', 'ringkasan', 'periode', 'status', 'unggulan']);
                },
            ])
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'deskripsi']);

        $programInti = Program::query()
            ->with('divisi:id,nama,kode')
            ->aktif()
            ->orderByDesc('unggulan')
            ->orderBy('urutan')
            ->limit(6)
            ->get(['id', 'divisi_id', 'judul', 'slug', 'kategori', 'ringkasan', 'periode', 'status', 'unggulan']);

        return [
            'pengurusInti' => $pengurusInti,
            'daftarDivisiProfil' => $daftarDivisiProfil,
            'programInti' => $programInti,
            'daftarBukuAngkatan' => $this->susunBukuAngkatan($pengurusInti, $daftarDivisiProfil),
        ];
    }

    /**
     * Menyusun struktur buku interaktif (StPageFlip) per angkatan beserta pembatas divisi.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, User>  $pengurusInti
     * @param  \Illuminate\Database\Eloquent\Collection<int, Divisi>  $daftarDivisiProfil
     * @return list<array<string, mixed>>
     */
    private function susunBukuAngkatan($pengurusInti, $daftarDivisiProfil): array
    {
        if (BukuPeriode::query()->exists()) {
            $bukuManual = BukuPeriode::query()
                ->aktif()
                ->with('anggota')
                ->orderBy('urutan')
                ->orderByDesc('periode')
                ->orderByDesc('id')
                ->get();

            return $bukuManual->map(static function (BukuPeriode $buku): array {
                $halaman = [];
                $perDivisi = $buku->anggota->groupBy('divisi');

                foreach ($perDivisi as $namaDivisi => $anggotaDivisi) {
                    $contoh = $anggotaDivisi->first();
                    $halaman[] = [
                        'tipe' => 'divider',
                        'kicker' => 'BAGIAN / DIVISI',
                        'judul' => strtoupper((string) $namaDivisi),
                        'tahun' => $buku->periode,
                        'deskripsi' => (string) ($contoh?->keterangan ?? ''),
                    ];

                    foreach ($anggotaDivisi as $orang) {
                        $halaman[] = [
                            'tipe' => 'member',
                            'divisi' => strtoupper((string) $orang->divisi),
                            'tahun' => $orang->angkatan ?: $buku->periode,
                            'nama' => $orang->nama,
                            'jabatan' => $orang->jabatan,
                            'email' => $orang->email ?? '',
                            'angkatan' => $orang->angkatan,
                            'periode' => $buku->periode,
                            'foto' => $orang->urlFotoProfil(),
                            'keterangan' => (string) ($orang->keterangan ?? ''),
                        ];
                    }
                }

                return [
                    'kunci' => 'buku-'.$buku->id,
                    'label' => $buku->judul,
                    'tahun' => $buku->periode,
                    'subjudul' => $buku->subjudul ?: 'Edisi Periode '.$buku->periode,
                    'deskripsi' => $buku->deskripsi,
                    'jumlah_anggota' => $buku->anggota->count(),
                    'halaman' => $halaman,
                ];
            })->values()->all();
        }

        $semuaPersonel = collect();

        foreach ($pengurusInti as $u) {
            $isPembina = $u->peran->isSuperadmin();
            $semuaPersonel->push([
                'nama' => $u->name,
                'email' => $u->email,
                'jabatan' => $u->labelJabatan(),
                'divisi' => $isPembina ? 'Pembina & Penasihat' : 'Badan Pengurus Harian',
                'deskripsi_divisi' => $isPembina
                    ? 'Pembimbing dan pengawas akademik yang membina arah kelembagaan Biro TI.'
                    : 'Jajaran pengurus harian yang memimpin koordinasi dan tata kelola Biro TI.',
                'angkatan' => $u->tahunAngkatan(),
                'periode' => $u->periode_aktif ?: '2026/2027',
                'foto' => $u->urlFotoProfil(),
                'urutan_bagian' => $isPembina ? 99 : 0,
            ]);
        }

        $urutanDivisi = 1;
        foreach ($daftarDivisiProfil as $divisi) {
            $deskripsi = $divisi->deskripsi ?: "Unit kerja fungsional Divisi {$divisi->nama} Biro TI.";
            foreach ($divisi->users as $u) {
                $semuaPersonel->push([
                    'nama' => $u->name,
                    'email' => $u->email,
                    'jabatan' => $u->labelJabatan(),
                    'divisi' => 'Divisi '.$divisi->nama,
                    'deskripsi_divisi' => $deskripsi,
                    'angkatan' => $u->tahunAngkatan(),
                    'periode' => $u->periode_aktif ?: '2026/2027',
                    'foto' => $u->urlFotoProfil(),
                    'urutan_bagian' => $urutanDivisi,
                ]);
            }
            $urutanDivisi++;
        }

        if ($semuaPersonel->isEmpty()) {
            return [];
        }

        $bangunHalaman = static function ($koleksi, string $labelTahun): array {
            $halaman = [];
            $perBagian = $koleksi
                ->sortBy('urutan_bagian')
                ->groupBy('divisi');

            foreach ($perBagian as $namaBagian => $anggotaBagian) {
                $contoh = $anggotaBagian->first();
                $halaman[] = [
                    'tipe' => 'divider',
                    'kicker' => 'BAGIAN / DIVISI',
                    'judul' => strtoupper((string) $namaBagian),
                    'tahun' => $labelTahun,
                    'deskripsi' => (string) ($contoh['deskripsi_divisi'] ?? ''),
                ];

                foreach ($anggotaBagian as $orang) {
                    $halaman[] = [
                        'tipe' => 'member',
                        'divisi' => strtoupper((string) $orang['divisi']),
                        'tahun' => $orang['angkatan'] ?: $labelTahun,
                        'nama' => $orang['nama'],
                        'jabatan' => $orang['jabatan'],
                        'email' => $orang['email'],
                        'angkatan' => $orang['angkatan'],
                        'periode' => $orang['periode'],
                        'foto' => $orang['foto'],
                        'keterangan' => (string) ($orang['deskripsi_divisi'] ?? ''),
                    ];
                }
            }

            return $halaman;
        };

        $daftarBuku = [];

        $periodeTerurut = $semuaPersonel
            ->pluck('periode')
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        foreach ($periodeTerurut as $periode) {
            $anggotaPeriode = $semuaPersonel->where('periode', $periode)->values();
            if ($anggotaPeriode->isEmpty()) {
                continue;
            }

            $kunci = 'periode-'.preg_replace('/[^a-zA-Z0-9]+/', '-', strtolower((string) $periode));

            $daftarBuku[] = [
                'kunci' => trim($kunci, '-'),
                'label' => 'Periode '.$periode,
                'tahun' => (string) $periode,
                'subjudul' => 'Edisi Periode '.$periode,
                'jumlah_anggota' => $anggotaPeriode->count(),
                'halaman' => $bangunHalaman($anggotaPeriode, (string) $periode),
            ];
        }

        return $daftarBuku;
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
