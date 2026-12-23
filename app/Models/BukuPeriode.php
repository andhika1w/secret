<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'judul',
    'periode',
    'subjudul',
    'deskripsi',
    'tema_sampul',
    'gambar_sampul',
    'konfigurasi_bab',
    'urutan',
    'aktif',
    'dibuat_oleh',
])]
class BukuPeriode extends Model
{
    /** @var array<string, array{label: string, bg: string, aksen: string}> */
    public const TEMA_SAMPUL = [
        'navy' => ['label' => 'Navy Klasik', 'bg' => '#102037', 'aksen' => '#C8B48A'],
        'royal' => ['label' => 'Biru Elektrik', 'bg' => '#13357A', 'aksen' => '#93C5FD'],
        'emerald' => ['label' => 'Zamrud Gelap', 'bg' => '#0D3B2B', 'aksen' => '#D8C593'],
        'maroon' => ['label' => 'Merah Marun', 'bg' => '#4A1324', 'aksen' => '#E5C697'],
        'charcoal' => ['label' => 'Hitam Arang', 'bg' => '#1C2029', 'aksen' => '#D4AF37'],
    ];

    protected $table = 'buku_periode';

    /**
     * @return HasMany<BukuPeriodeAnggota, $this>
     */
    public function anggota(): HasMany
    {
        return $this->hasMany(BukuPeriodeAnggota::class, 'buku_periode_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function urlGambarSampul(): ?string
    {
        $path = trim((string) ($this->gambar_sampul ?? ''));

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return '/storage/'.ltrim($path, '/');
    }

    public function temaSampulValid(): string
    {
        $tema = (string) ($this->tema_sampul ?? 'navy');

        return array_key_exists($tema, self::TEMA_SAMPUL) ? $tema : 'navy';
    }

    /**
     * Mengubah BukuPeriode beserta relasi anggota menjadi struktur data PageFlip JS.
     *
     * @param  array<string, string>  $deskripsiPerLabel
     * @return array<string, mixed>
     */
    public function toFlipbookPayload(array $deskripsiPerLabel = []): array
    {
        $this->loadMissing('anggota');
        $konfigBab = is_array($this->konfigurasi_bab) ? $this->konfigurasi_bab : [];

        $grupDivisi = $this->anggota
            ->groupBy(static fn (BukuPeriodeAnggota $orang): string => trim((string) $orang->divisi) !== '' ? (string) $orang->divisi : 'Divisi Biro TI');

        $kunciBabTerurut = $grupDivisi->keys()->sort(static function (string $a, string $b) use ($konfigBab): int {
            $urutanA = isset($konfigBab[$a]['urutan']) ? (int) $konfigBab[$a]['urutan'] : 999;
            $urutanB = isset($konfigBab[$b]['urutan']) ? (int) $konfigBab[$b]['urutan'] : 999;

            if ($urutanA !== $urutanB) {
                return $urutanA <=> $urutanB;
            }

            return strcasecmp($a, $b);
        })->values();

        $halaman = [];
        $daftarNamaDivisi = [];

        foreach ($kunciBabTerurut as $labelDivisi) {
            /** @var \Illuminate\Support\Collection<int, BukuPeriodeAnggota> $anggotaDivisi */
            $anggotaDivisi = $grupDivisi->get($labelDivisi, collect());
            if ($anggotaDivisi->isEmpty()) {
                continue;
            }

            $cfg = is_array($konfigBab[$labelDivisi] ?? null) ? $konfigBab[$labelDivisi] : [];
            $judulBab = trim((string) ($cfg['judul_tampil'] ?? '')) !== ''
                ? trim((string) $cfg['judul_tampil'])
                : mb_strtoupper($labelDivisi);
            $tampilPembatas = array_key_exists('tampil_pembatas', $cfg) ? (bool) $cfg['tampil_pembatas'] : true;

            $contoh = $anggotaDivisi->first();
            $deskripsiDefault = $deskripsiPerLabel[mb_strtolower($labelDivisi)]
                ?? (string) ($contoh?->keterangan ?? '');
            $deskripsiBab = array_key_exists('deskripsi', $cfg) && trim((string) $cfg['deskripsi']) !== ''
                ? trim((string) $cfg['deskripsi'])
                : $deskripsiDefault;

            $daftarNamaDivisi[] = $labelDivisi;

            if ($tampilPembatas) {
                $halaman[] = [
                    'tipe' => 'divider',
                    'kicker' => 'DIVISI BIRO TI',
                    'judul' => mb_strtoupper($judulBab),
                    'tahun' => $this->periode,
                    'deskripsi' => $deskripsiBab,
                ];
            }

            foreach ($anggotaDivisi as $orang) {
                $halaman[] = [
                    'tipe' => 'member',
                    'divisi' => mb_strtoupper($judulBab),
                    'tahun' => $orang->angkatan ?: $this->periode,
                    'nama' => $orang->nama,
                    'jabatan' => $orang->jabatan,
                    'angkatan' => $orang->angkatan,
                    'periode' => $this->periode,
                    'foto' => $orang->urlFotoProfil(),
                    'keterangan' => (string) ($orang->keterangan ?: $deskripsiBab),
                ];
            }
        }

        return [
            'id' => (int) $this->id,
            'kunci' => 'buku-'.$this->id,
            'label' => $this->judul,
            'tahun' => $this->periode,
            'subjudul' => $this->subjudul ?: 'Ketua & Anggota Seluruh Divisi',
            'deskripsi' => $this->deskripsi,
            'tema_sampul' => $this->temaSampulValid(),
            'gambar_sampul' => $this->urlGambarSampul(),
            'jumlah_anggota' => $this->anggota->count(),
            'jumlah_divisi' => count($daftarNamaDivisi),
            'daftar_divisi' => $daftarNamaDivisi,
            'halaman' => $halaman,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'konfigurasi_bab' => 'array',
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }
}
