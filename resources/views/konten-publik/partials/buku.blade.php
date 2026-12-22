@php
    $opsiBagianDivisi = collect(['Badan Pengurus Harian'])
        ->merge($daftarDivisi->map(static fn ($d): string => 'Divisi '.$d->nama))
        ->push('Pembina & Penasihat')
        ->unique()
        ->values();

    $opsiJabatan = collect([
        'Pembimbing Biro',
        'Kepala Program Studi',
        'Ketua Umum',
        'Sekretaris Umum',
        'Bendahara Umum',
        'Ketua Divisi',
        'Anggota',
    ])
        ->merge($daftarDivisi->map(static fn ($d): string => 'Ketua Divisi '.$d->nama))
        ->merge($daftarDivisi->map(static fn ($d): string => 'Anggota Divisi '.$d->nama))
        ->merge($daftarAkunPilihan->map(static fn (\App\Models\User $u): string => trim($u->labelJabatan())))
        ->merge(
            $daftarBukuPeriode->flatMap(
                static fn ($b) => $b->anggota->pluck('jabatan')->map(static fn ($j): string => trim((string) $j))
            )
        )
        ->filter()
        ->unique()
        ->values();

    $petaAkunJs = $daftarAkunPilihan->mapWithKeys(static function (\App\Models\User $u): array {
        $isPembina = $u->peran->isSuperadmin();
        $isBph = in_array($u->peran, [\App\Enums\Peran::Ketua, \App\Enums\Peran::BhpSekretaris, \App\Enums\Peran::BhpBendahara], true);

        if ($isPembina) {
            $divisiLabel = 'Pembina & Penasihat';
            $ket = 'Pembimbing dan pengawas akademik yang membina arah kelembagaan Biro TI.';
        } elseif ($isBph || $u->divisi === null) {
            $divisiLabel = 'Badan Pengurus Harian';
            $ket = 'Jajaran pengurus harian yang memimpin koordinasi dan tata kelola Biro TI.';
        } else {
            $divisiLabel = 'Divisi '.$u->divisi->nama;
            $ket = $u->divisi->deskripsi ?: "Unit kerja fungsional Divisi {$u->divisi->nama} Biro TI.";
        }

        return [
            (string) $u->id => [
                'nama' => $u->name,
                'jabatan' => $u->labelJabatan(),
                'divisi' => $divisiLabel,
                'angkatan' => $u->tahunAngkatan() ?? '',
                'email' => $u->email ?? '',
                'keterangan' => $ket,
            ],
        ];
    })->all();

    $petaHalamanBukuJs = $daftarBukuPeriode->mapWithKeys(static fn ($b): array => [
        (string) $b->id => $b->anggota->map(static fn ($orang): array => [
            'id' => (int) $orang->id,
            'divisi' => (string) $orang->divisi,
            'urutan' => (int) $orang->urutan,
            'nama' => (string) $orang->nama,
        ])->values()->all(),
    ])->all();

    $totalEdisi = $daftarBukuPeriode->count();
    $totalEntriAnggota = $daftarBukuPeriode->sum(static fn ($b): int => $b->anggota->count());
@endphp

<section
    x-data="{
        tambahBukuTerbuka: {{ $errors->hasAny(['judul', 'periode']) ? 'true' : 'false' }},
        draftJudul: {{ \Illuminate\Support\Js::from((string) old('judul', '')) }},
        draftPeriode: {{ \Illuminate\Support\Js::from((string) old('periode', '')) }},
        draftSubjudul: {{ \Illuminate\Support\Js::from((string) old('subjudul', 'Edisi Lengkap Pengurus & Anggota')) }},
        bukuTerbuka: {{ (int) $bukuTerbukaId }},
        editBuku: null,
        editAnggota: null,
        konfirmasiHapus: null,
        petaAkun: {{ \Illuminate\Support\Js::from($petaAkunJs) }},
        petaHalamanBuku: {{ \Illuminate\Support\Js::from($petaHalamanBukuJs) }},
        get bentrokHalamanEdit() {
            if (!this.editAnggota || this.editAnggota.urutan === '' || this.editAnggota.urutan === null) return null;
            const list = this.petaHalamanBuku[String(this.editAnggota.buku_id)] || [];
            const target = Number(this.editAnggota.urutan);
            return list.find((item) =>
                item.id !== this.editAnggota.id &&
                item.divisi === this.editAnggota.divisi &&
                item.urutan === target
            ) || null;
        }
    }"
    @keydown.escape.window="editBuku = null; editAnggota = null; konfirmasiHapus = null"
    class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs"
>
    {{-- Command Header Bar bergaya Sampul Arsip Navy & Lis Kuningan --}}
    <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="inline-flex items-center rounded bg-[#C8B48A]/15 px-2 py-0.5 text-[10px] font-bold uppercase tracking-[0.12em] text-[#E8D8B5] ring-1 ring-inset ring-[#C8B48A]/35">
                Arsip Kepengurusan
            </span>
            <span class="text-xs font-medium text-slate-300">
                Buku Periode &amp; Snapshot Anggota
            </span>
        </div>
        <span class="font-mono-num text-[11px] font-medium text-slate-300">
            {{ $totalEdisi }} edisi &middot; {{ $totalEntriAnggota }} halaman anggota
        </span>
    </div>

    {{-- Kepala Modul & Aksi Utama --}}
    <div class="flex flex-col justify-between gap-4 border-b border-[var(--line)] px-5 py-5 sm:px-6 lg:flex-row lg:items-center">
        <div class="min-w-0 max-w-2xl">
            <h2 class="text-lg font-bold tracking-tight text-[var(--navy)]">Kelola Buku Periode</h2>
            <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-[13px]">
                Setiap edisi menyimpan snapshot anggota secara permanen agar riwayat kepengurusan lama tetap utuh meski akun dinonaktifkan atau terjadi serah terima jabatan.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <a
                href="{{ route('profil.publik') }}#buku-angkatan"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
            >
                <svg aria-hidden="true" class="h-4 w-4 text-[var(--ink-muted)]" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M10.75 16.82A7.462 7.462 0 0 1 15 15.5c.71 0 1.396.098 2.046.282A.75.75 0 0 0 18 15.06v-11a.75.75 0 0 0-.546-.721A9.006 9.006 0 0 0 15 3a8.963 8.963 0 0 0-4.25 1.065V16.82ZM9.25 4.065A8.963 8.963 0 0 0 5 3c-.85 0-1.673.118-2.454.339A.75.75 0 0 0 2 4.06v11a.75.75 0 0 0 .954.721A7.506 7.506 0 0 1 5 15.5c1.579 0 3.042.487 4.25 1.32V4.065Z" />
                </svg>
                <span>Rak Buku Publik</span>
                <span aria-hidden="true" class="text-[var(--ink-muted)]">&#8599;</span>
            </a>

            <button
                type="button"
                @click="tambahBukuTerbuka = ! tambahBukuTerbuka"
                :aria-expanded="tambahBukuTerbuka.toString()"
                aria-controls="panel-tambah-buku"
                class="inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-lg bg-[#0B1F3A] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#132E52]"
            >
                <svg
                    aria-hidden="true"
                    class="h-4 w-4 transition-transform duration-150"
                    :class="tambahBukuTerbuka ? 'rotate-45' : ''"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                >
                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                </svg>
                <span x-text="tambahBukuTerbuka ? 'Tutup Formulir' : 'Tambah Edisi Buku'">Tambah Edisi Buku</span>
            </button>
        </div>
    </div>

    {{-- Panel Tambah Edisi Buku Baru + Pratinjau Sampul Langsung --}}
    <div
        id="panel-tambah-buku"
        x-show="tambahBukuTerbuka"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        class="border-b border-[var(--line)] bg-[var(--bg)]/70 p-5 sm:p-6"
    >
        <div class="grid gap-6 lg:grid-cols-[190px_minmax(0,1fr)]">
            {{-- Pratinjau Mini Sampul Hardcover (Signature Element) --}}
            <div class="flex flex-col items-center justify-center rounded-xl border border-[var(--line)] bg-white p-4 text-center">
                <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-[var(--ink-muted)]">Pratinjau Sampul</span>
                <div
                    aria-hidden="true"
                    class="relative mt-3 flex h-[168px] w-[122px] flex-col justify-between overflow-hidden rounded-r-md rounded-l-xs border border-[#C8B48A]/45 border-l-[6px] border-l-[#071529] border-r-[3px] border-r-[#E5DFD0] bg-[#102037] p-3 text-left text-white shadow-[4px_8px_18px_-8px_rgba(11,31,58,0.45)]"
                >
                    <div class="border-b border-[#C8B48A]/35 pb-1.5">
                        <span class="block text-[7px] font-bold uppercase tracking-[0.2em] text-[#C8B48A]">Biro TI</span>
                    </div>
                    <div class="my-auto py-2">
                        <p class="font-mono-num line-clamp-2 text-xs font-extrabold leading-tight tracking-tight text-white" x-text="draftPeriode.trim() || '2026/2027'"></p>
                        <p class="mt-1 line-clamp-2 text-[8px] leading-snug text-slate-300" x-text="draftJudul.trim() || 'Judul Edisi'"></p>
                    </div>
                    <p class="line-clamp-2 border-t border-[#C8B48A]/25 pt-1.5 text-[7px] leading-tight text-[#E8D8B5]/85" x-text="draftSubjudul.trim() || 'Edisi Lengkap'"></p>
                </div>
            </div>

            {{-- Formulir Identitas Edisi --}}
            <form method="POST" action="{{ route('konten-publik.buku.store') }}" class="flex flex-col justify-between gap-4">
                @csrf
                <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label for="buku_judul" class="field-label">Judul Edisi</label>
                        <input id="buku_judul" name="judul" type="text" required maxlength="120" x-model="draftJudul" placeholder="Contoh: Kabinet Sinergi 2026/2027" class="field-input">
                    </div>

                    <div>
                        <label for="buku_periode" class="field-label">Label Periode Sampul</label>
                        <input id="buku_periode" name="periode" type="text" required maxlength="30" x-model="draftPeriode" placeholder="2026/2027" class="field-input font-mono-num">
                    </div>

                    <div>
                        <label for="buku_urutan" class="field-label">Urutan di Rak</label>
                        <input id="buku_urutan" name="urutan" type="number" min="0" max="999" value="{{ old('urutan', 0) }}" class="field-input font-mono-num">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="buku_subjudul" class="field-label">Subjudul Sampul <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                        <input id="buku_subjudul" name="subjudul" type="text" maxlength="160" x-model="draftSubjudul" class="field-input">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="buku_deskripsi" class="field-label">Catatan Sampul Belakang <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                        <input id="buku_deskripsi" name="deskripsi" type="text" maxlength="600" value="{{ old('deskripsi') }}" placeholder="Ringkasan singkat kepengurusan periode ini..." class="field-input">
                    </div>
                </div>

                <div class="flex flex-col gap-3 border-t border-[var(--line)] pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink-muted)]">
                            <input type="checkbox" name="impor_anggota_aktif" value="1" @checked(old('impor_anggota_aktif')) class="h-4 w-4 rounded accent-[#0082FF]">
                            <span>Salin semua pengurus &amp; anggota aktif</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 rounded accent-[#0082FF]">
                            <span>Tampilkan di Publik</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            @click="tambahBukuTerbuka = false"
                            class="inline-flex h-10 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                        >
                            Batal
                        </button>
                        <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#0082FF] px-5 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1]">
                            Simpan Edisi Buku
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Daftar Edisi Buku --}}
    @if ($daftarBukuPeriode->isEmpty())
        <div class="px-6 py-14 text-center">
            <div aria-hidden="true" class="mx-auto flex h-14 w-11 items-center justify-center rounded-r-md rounded-l-xs border border-[#C8B48A]/50 border-l-4 border-l-[#071529] bg-[#102037]/90 text-[10px] font-bold text-[#E8D8B5]">
                BTI
            </div>
            <p class="mt-4 text-sm font-bold text-[var(--navy)]">Belum ada edisi buku periode</p>
            <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-[var(--ink-muted)]">
                Buat edisi pertama (misalnya <strong>2026/2027</strong>) untuk mengarsipkan susunan pengurus dan anggota dalam bentuk buku digital interaktif.
            </p>
            <button
                type="button"
                @click="tambahBukuTerbuka = true"
                class="mt-4 inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-[#0B1F3A] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#132E52]"
            >
                <span>+ Tambah Edisi Pertama</span>
            </button>
        </div>
    @else
        <div class="divide-y divide-[var(--line)]">
            @foreach ($daftarBukuPeriode as $buku)
                @php
                    $jumlahAnggota = $buku->anggota->count();
                    $babCounts = $buku->anggota->groupBy('divisi')->map(static fn ($items): int => $items->count());
                    $jumlahBab = $babCounts->count();
                    $jumlahBerfoto = $buku->anggota->filter(static fn ($orang): bool => $orang->urlFotoProfil() !== null)->count();

                    $userIdsSudahDiBuku = $buku->anggota->pluck('user_id')->filter()->all();
                    $akunBelumMasuk = $daftarAkunPilihan->reject(
                        static fn (\App\Models\User $akun): bool => in_array($akun->id, $userIdsSudahDiBuku, true)
                    );

                    $payloadEditBuku = [
                        'action' => route('konten-publik.buku.update', $buku),
                        'judul' => $buku->judul,
                        'periode' => $buku->periode,
                        'subjudul' => $buku->subjudul,
                        'deskripsi' => $buku->deskripsi ?? '',
                        'urutan' => $buku->urutan,
                        'aktif' => (bool) $buku->aktif,
                    ];

                    $payloadHapusBuku = [
                        'action' => route('konten-publik.buku.destroy', $buku),
                        'judul' => 'Hapus Edisi Buku?',
                        'pesan' => 'Edisi "'.$buku->judul.'" beserta seluruh '.$jumlahAnggota.' halaman anggotanya akan dihapus permanen.',
                        'tombol' => 'Ya, Hapus Edisi',
                    ];

                    $indeksPencarianBuku = $buku->anggota->map(static fn ($orang): array => [
                        'teks' => mb_strtolower(trim($orang->nama.' '.$orang->jabatan.' '.$orang->divisi.' '.($orang->email ?? '').' '.($orang->angkatan ?? ''))),
                        'bab' => (string) $orang->divisi,
                    ])->values()->all();
                @endphp

                <article
                    class="transition-colors"
                    :class="bukuTerbuka === {{ $buku->id }} ? 'bg-white' : 'bg-white hover:bg-[var(--bg)]/40'"
                >
                    {{-- Baris Ringkasan Edisi Buku --}}
                    <div class="flex flex-col justify-between gap-4 px-5 py-4 sm:px-6 lg:flex-row lg:items-center">
                        <div class="flex min-w-0 items-center gap-4">
                            {{-- Miniatur Buku Hardcover Navy & Punggung Buku --}}
                            <div
                                aria-hidden="true"
                                class="flex h-[74px] w-[54px] shrink-0 flex-col items-center justify-between rounded-r-sm rounded-l-[2px] border border-[#C8B48A]/40 border-l-[4px] border-l-[#071529] border-r-[2px] border-r-[#E5DFD0] bg-[#102037] px-1 py-2 text-center text-white shadow-[2px_4px_10px_-4px_rgba(11,31,58,0.4)]"
                            >
                                <span class="text-[6px] font-bold uppercase tracking-[0.18em] text-[#C8B48A]">BTI</span>
                                <span class="font-mono-num line-clamp-2 w-full break-words text-[8px] font-extrabold leading-[1.15] text-white">
                                    {{ $buku->periode }}
                                </span>
                                <span class="h-px w-5 bg-[#C8B48A]/45"></span>
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="truncate text-sm font-bold text-[var(--navy)] sm:text-[15px]">{{ $buku->judul }}</h3>
                                    <span @class([
                                        'inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                        'bg-emerald-50 text-emerald-800 ring-1 ring-inset ring-emerald-200' => $buku->aktif,
                                        'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-200' => ! $buku->aktif,
                                    ])>
                                        <span @class([
                                            'h-1.5 w-1.5 rounded-full',
                                            'bg-emerald-500' => $buku->aktif,
                                            'bg-slate-400' => ! $buku->aktif,
                                        ])></span>
                                        {{ $buku->aktif ? 'Publik' : 'Draf' }}
                                    </span>
                                </div>

                                <p class="mt-0.5 truncate text-xs text-[var(--ink-muted)]">{{ $buku->subjudul }}</p>

                                {{-- Metadata Tabular Ringkas --}}
                                <dl class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-[var(--ink-muted)]">
                                    <div class="inline-flex items-center gap-1">
                                        <dt class="sr-only">Jumlah anggota</dt>
                                        <dd class="font-mono-num font-semibold text-[var(--ink)]">{{ $jumlahAnggota }}</dd>
                                        <span>anggota</span>
                                    </div>
                                    <span aria-hidden="true" class="text-[var(--line)]">&bull;</span>
                                    <div class="inline-flex items-center gap-1">
                                        <dt class="sr-only">Jumlah bab divisi</dt>
                                        <dd class="font-mono-num font-semibold text-[var(--ink)]">{{ $jumlahBab }}</dd>
                                        <span>bab divisi</span>
                                    </div>
                                    <span aria-hidden="true" class="text-[var(--line)]">&bull;</span>
                                    <div class="inline-flex items-center gap-1">
                                        <dt class="sr-only">Foto tersedia</dt>
                                        <dd class="font-mono-num font-semibold {{ $jumlahAnggota > 0 && $jumlahBerfoto === $jumlahAnggota ? 'text-emerald-700' : 'text-[var(--ink)]' }}">
                                            {{ $jumlahBerfoto }}/{{ $jumlahAnggota }}
                                        </dd>
                                        <span>berfoto</span>
                                    </div>
                                    <span aria-hidden="true" class="text-[var(--line)]">&bull;</span>
                                    <div class="inline-flex items-center gap-1">
                                        <dt class="sr-only">Urutan di rak</dt>
                                        <dd class="font-mono-num text-[var(--ink-muted)]">Rak #{{ $buku->urutan }}</dd>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        {{-- Klaster Tombol Aksi Edisi --}}
                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="bukuTerbuka = (bukuTerbuka === {{ $buku->id }} ? 0 : {{ $buku->id }})"
                                :aria-expanded="(bukuTerbuka === {{ $buku->id }}).toString()"
                                aria-controls="isi-buku-{{ $buku->id }}"
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg px-3.5 text-xs font-semibold transition-colors"
                                :class="bukuTerbuka === {{ $buku->id }} ? 'bg-[#0B1F3A] text-white hover:bg-[#132E52]' : 'bg-[#0082FF] text-white hover:bg-[#006AD1]'"
                            >
                                <span x-text="bukuTerbuka === {{ $buku->id }} ? 'Tutup Isi' : 'Kelola Anggota'">Kelola Anggota</span>
                                <svg
                                    aria-hidden="true"
                                    class="h-3.5 w-3.5 transition-transform duration-150"
                                    :class="bukuTerbuka === {{ $buku->id }} ? 'rotate-180' : ''"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                >
                                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <form method="POST" action="{{ route('konten-publik.buku.impor-aktif', $buku) }}">
                                @csrf
                                <button
                                    type="submit"
                                    title="Salin pengurus & anggota aktif yang belum masuk ke buku ini"
                                    class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                                >
                                    <span>Impor Aktif</span>
                                </button>
                            </form>

                            <button
                                type="button"
                                @click="editBuku = {{ \Illuminate\Support\Js::from($payloadEditBuku) }}"
                                aria-label="Ubah edisi {{ $buku->judul }}"
                                class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--accent-text)] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                            >
                                Ubah
                            </button>

                            <button
                                type="button"
                                @click="konfirmasiHapus = {{ \Illuminate\Support\Js::from($payloadHapusBuku) }}"
                                aria-label="Hapus edisi {{ $buku->judul }}"
                                class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-rose-200 bg-white px-3 text-xs font-semibold text-rose-700 transition-colors hover:border-rose-300 hover:bg-rose-50"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>

                    {{-- Panel Kelola Isi Buku (Katalog Anggota) --}}
                    <div
                        id="isi-buku-{{ $buku->id }}"
                        x-show="bukuTerbuka === {{ $buku->id }}"
                        @if ((int) $bukuTerbukaId !== $buku->id) x-cloak @endif
                        x-data="{
                            formAnggotaTerbuka: false,
                            cariAnggota: '',
                            filterBab: '',
                            indeksAnggota: {{ \Illuminate\Support\Js::from($indeksPencarianBuku) }},
                            pilihUserId: '',
                            terpilihDariAkun: false,
                            nama: '',
                            jabatan: '',
                            divisi: 'Badan Pengurus Harian',
                            angkatan: '',
                            email: '',
                            urutan: '',
                            keterangan: '',
                            pratinjauFotoBaru: null,
                            namaFotoBaru: '',
                            get bentrokHalaman() {
                                if (this.urutan === '' || this.urutan === null) return null;
                                const list = this.petaHalamanBuku['{{ $buku->id }}'] || [];
                                const target = Number(this.urutan);
                                return list.find((item) =>
                                    item.divisi === this.divisi &&
                                    item.urutan === target
                                ) || null;
                            },
                            pilihFotoBaru(event) {
                                const file = event.target.files?.[0];
                                if (!file) return;
                                this.namaFotoBaru = file.name;
                                const reader = new FileReader();
                                reader.onload = (e) => { this.pratinjauFotoBaru = e.target?.result ?? null; };
                                reader.readAsDataURL(file);
                            },
                            hapusFotoBaru() {
                                this.pratinjauFotoBaru = null;
                                this.namaFotoBaru = '';
                                if (this.$refs.inputFotoBuku) {
                                    this.$refs.inputFotoBuku.value = '';
                                }
                            },
                            isiDariAkun(id) {
                                this.pilihUserId = id;
                                if (!id) {
                                    if (this.terpilihDariAkun) {
                                        this.resetFormAnggota();
                                    }
                                    return;
                                }
                                const data = petaAkun[id];
                                if (!data) return;
                                this.terpilihDariAkun = true;
                                this.nama = data.nama;
                                this.jabatan = data.jabatan;
                                this.divisi = data.divisi;
                                this.angkatan = data.angkatan;
                                this.email = data.email;
                                this.keterangan = data.keterangan;
                            },
                            resetFormAnggota() {
                                this.pilihUserId = '';
                                this.terpilihDariAkun = false;
                                this.nama = '';
                                this.jabatan = '';
                                this.divisi = 'Badan Pengurus Harian';
                                this.angkatan = '';
                                this.email = '';
                                this.urutan = '';
                                this.keterangan = '';
                                this.hapusFotoBaru();
                            },
                            get inisialDraft() {
                                const bersih = (this.nama || '').trim();
                                if (!bersih) return '?';
                                return bersih.split(/\s+/).slice(0, 2).map((k) => k.charAt(0).toUpperCase()).join('');
                            },
                            cocokBaris(teks, bab) {
                                const babOk = this.filterBab === '' || bab === this.filterBab;
                                const q = this.cariAnggota.trim().toLowerCase();
                                const teksOk = q === '' || teks.includes(q);
                                return babOk && teksOk;
                            },
                            get adaYangCocok() {
                                const q = this.cariAnggota.trim().toLowerCase();
                                return this.indeksAnggota.some((item) =>
                                    (this.filterBab === '' || item.bab === this.filterBab) &&
                                    (q === '' || item.teks.includes(q))
                                );
                            }
                        }"
                        class="border-t border-[var(--line)] bg-[var(--bg)]/50"
                    >
                        {{-- Bilah Kontrol Isi Buku: Cari + Tab Indeks Bab + Tombol Tambah --}}
                        <div class="flex flex-col gap-3 border-b border-[var(--line)] px-5 py-3.5 sm:px-6">
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <div class="relative w-full sm:max-w-xs">
                                    <label for="cari-buku-{{ $buku->id }}" class="sr-only">Cari anggota dalam buku {{ $buku->judul }}</label>
                                    <svg aria-hidden="true" class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[var(--ink-muted)]" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                                    </svg>
                                    <input
                                        id="cari-buku-{{ $buku->id }}"
                                        type="search"
                                        x-model="cariAnggota"
                                        placeholder="Cari nama, jabatan, atau surel..."
                                        class="field-input h-9 pl-9 text-xs"
                                    >
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($akunBelumMasuk->isNotEmpty())
                                        <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                            {{ $akunBelumMasuk->count() }} akun belum masuk
                                        </span>
                                    @endif

                                    <button
                                        type="button"
                                        @click="formAnggotaTerbuka = ! formAnggotaTerbuka"
                                        :aria-expanded="formAnggotaTerbuka.toString()"
                                        aria-controls="form-anggota-buku-{{ $buku->id }}"
                                        class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border px-3.5 text-xs font-semibold transition-colors"
                                        :class="formAnggotaTerbuka ? 'border-[var(--line)] bg-white text-[var(--ink)] hover:bg-[var(--surface-muted)]' : 'border-[#0082FF]/40 bg-white text-[#0060BF] hover:border-[#0082FF] hover:bg-[#E6F2FF]/60'"
                                    >
                                        <svg aria-hidden="true" class="h-3.5 w-3.5 transition-transform duration-150" :class="formAnggotaTerbuka ? 'rotate-45' : ''" viewBox="0 0 20 20" fill="currentColor">
                                            <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                                        </svg>
                                        <span x-text="formAnggotaTerbuka ? 'Tutup Form Anggota' : 'Tambah Anggota ke Buku'">Tambah Anggota ke Buku</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Tab Indeks Bab / Divisi (Hanya tampil jika ada > 1 bab) --}}
                            @if ($babCounts->count() > 1)
                                <div role="tablist" aria-label="Filter bab divisi" class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="filterBab = ''"
                                        class="cursor-pointer rounded-md border px-2.5 py-1 text-[11px] font-semibold transition-colors"
                                        :class="filterBab === '' ? 'border-[#0B1F3A] bg-[#0B1F3A] text-white' : 'border-[var(--line)] bg-white text-[var(--ink-muted)] hover:border-[#0082FF]/50 hover:text-[var(--ink)]'"
                                    >
                                        Semua Bab <span class="font-mono-num opacity-80">({{ $jumlahAnggota }})</span>
                                    </button>
                                    @foreach ($babCounts as $namaBab => $jmlBab)
                                        <button
                                            type="button"
                                            @click="filterBab = {{ \Illuminate\Support\Js::from((string) $namaBab) }}"
                                            class="cursor-pointer rounded-md border px-2.5 py-1 text-[11px] font-semibold transition-colors"
                                            :class="filterBab === {{ \Illuminate\Support\Js::from((string) $namaBab) }} ? 'border-[#0B1F3A] bg-[#0B1F3A] text-white' : 'border-[var(--line)] bg-white text-[var(--ink-muted)] hover:border-[#0082FF]/50 hover:text-[var(--ink)]'"
                                        >
                                            {{ $namaBab }} <span class="font-mono-num opacity-80">({{ $jmlBab }})</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Formulir Tambah Anggota ke Buku (Tata Letak Studio Halaman Buku) --}}
                        <form
                            id="form-anggota-buku-{{ $buku->id }}"
                            x-show="formAnggotaTerbuka"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            method="POST"
                            action="{{ route('konten-publik.buku.anggota.store', $buku) }}"
                            enctype="multipart/form-data"
                            class="border-b border-[var(--line)] bg-white"
                        >
                            @csrf

                            {{-- Bar Kepala Form + Reset --}}
                            <div class="flex items-center justify-between gap-3 border-b border-[var(--line)] px-5 py-3.5 sm:px-6">
                                <div class="flex items-center gap-2.5">
                                    <span aria-hidden="true" class="h-4 w-1 rounded-full bg-[#C8B48A]"></span>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-[var(--navy)]">Tambah Halaman Anggota</h4>
                                </div>
                                <button
                                    type="button"
                                    x-show="nama || jabatan || email || keterangan || pilihUserId || pratinjauFotoBaru"
                                    x-cloak
                                    @click="resetFormAnggota()"
                                    class="cursor-pointer text-[11px] font-semibold text-[var(--accent-text)] hover:underline"
                                >
                                    Kosongkan isian
                                </button>
                            </div>

                            <div class="space-y-5 p-5 sm:p-6">
                                {{-- Baris Sumber Data Cepat (Terpisah Jelas dari Isian Halaman) --}}
                                <div class="flex flex-col gap-2 rounded-lg border border-[var(--line)] bg-[#F4F7FB] p-3.5 sm:flex-row sm:items-center sm:gap-4">
                                    <label for="pilih-akun-{{ $buku->id }}" class="shrink-0 text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                                        Isi Otomatis
                                    </label>
                                    <div class="min-w-0 flex-1">
                                        <select
                                            id="pilih-akun-{{ $buku->id }}"
                                            name="user_id"
                                            x-model="pilihUserId"
                                            @change="isiDariAkun($event.target.value)"
                                            class="field-input h-9 bg-white text-xs"
                                        >
                                            <option value="">&mdash; Input Manual (Tanpa Tautan Akun) &mdash;</option>
                                            @foreach ($akunBelumMasuk as $akun)
                                                <option value="{{ $akun->id }}">
                                                    {{ $akun->name }} &mdash; {{ $akun->labelJabatan() }}
                                                    ({{ $akun->divisi?->nama ?? 'Inti/Pembina' }}{{ $akun->aktif ? '' : ' · Nonaktif' }})
                                                </option>
                                            @endforeach
                                            @if ($akunBelumMasuk->isEmpty())
                                                <option value="" disabled>Semua akun terdaftar sudah dimasukkan ke buku ini</option>
                                            @endif
                                        </select>
                                    </div>
                                    <span
                                        x-show="terpilihDariAkun"
                                        x-cloak
                                        class="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-800"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Terisi dari akun
                                    </span>
                                </div>

                                {{-- Isi Utama 2 Kolom: Slot Foto Potret (Kiri) + Bidang Data (Kanan) --}}
                                <div class="grid gap-6 lg:grid-cols-[188px_minmax(0,1fr)]">
                                    {{-- Slot Foto Halaman 3:4 Interaktif --}}
                                    <div class="mx-auto w-full max-w-[188px] lg:mx-0">
                                        <label
                                            for="foto-anggota-{{ $buku->id }}"
                                            class="group relative block aspect-[3/4] w-full cursor-pointer overflow-hidden rounded-xl border-2 border-dashed border-[#CBD5E1] bg-[#F8FAFC] transition-colors hover:border-[#0082FF] hover:bg-[#E6F2FF]/35"
                                            :class="pratinjauFotoBaru ? 'border-solid border-[#C8B48A]/70 bg-white shadow-xs' : ''"
                                        >
                                            <img
                                                x-show="pratinjauFotoBaru"
                                                x-cloak
                                                :src="pratinjauFotoBaru"
                                                alt="Pratinjau foto halaman anggota"
                                                class="h-full w-full object-cover object-top"
                                            >

                                            <div x-show="!pratinjauFotoBaru" class="flex h-full w-full flex-col items-center justify-center px-3 text-center">
                                                <span class="flex h-12 w-12 items-center justify-center rounded-full border border-[var(--line)] bg-white text-sm font-extrabold text-[var(--navy)] shadow-2xs" x-text="inisialDraft"></span>
                                                <span class="mt-3 text-xs font-bold text-[var(--navy)]">Unggah Foto</span>
                                                <span class="mt-0.5 text-[10px] text-[var(--ink-muted)]">Rasio 3&times;4 &middot; maks. 2 MB</span>
                                            </div>

                                            <span
                                                x-show="pratinjauFotoBaru"
                                                x-cloak
                                                class="absolute inset-0 flex items-center justify-center bg-[#0B1F3A]/55 text-xs font-bold text-white opacity-0 transition-opacity duration-150 group-hover:opacity-100"
                                            >
                                                Ganti Foto
                                            </span>

                                            <input
                                                x-ref="inputFotoBuku"
                                                id="foto-anggota-{{ $buku->id }}"
                                                name="foto_profil"
                                                type="file"
                                                accept="image/jpeg,image/png,image/webp"
                                                @change="pilihFotoBaru($event)"
                                                class="sr-only"
                                            >
                                        </label>

                                        <div x-show="namaFotoBaru" x-cloak class="mt-2 flex items-center justify-between gap-2 text-[10px]">
                                            <span class="font-mono-num truncate text-[var(--ink-muted)]" x-text="namaFotoBaru"></span>
                                            <button type="button" @click="hapusFotoBaru()" class="shrink-0 cursor-pointer font-semibold text-rose-700 hover:underline">
                                                Hapus
                                            </button>
                                        </div>
                                        <p x-show="!namaFotoBaru" class="mt-2 text-center text-[10px] text-[var(--ink-muted)]">
                                            Opsional &middot; JPG / PNG / WEBP
                                        </p>
                                    </div>

                                    {{-- Bidang Data Terstruktur (Tanpa Sel Yatim) --}}
                                    <div class="grid content-start gap-4 sm:grid-cols-2">
                                        <div>
                                            <label for="nama-anggota-{{ $buku->id }}" class="field-label">Nama Lengkap</label>
                                            <input id="nama-anggota-{{ $buku->id }}" name="nama" type="text" required maxlength="150" x-model="nama" placeholder="Nama lengkap anggota" class="field-input">
                                        </div>

                                        <div>
                                            <div class="flex items-center justify-between gap-2">
                                                <label for="jabatan-anggota-{{ $buku->id }}" class="field-label mb-0">Jabatan</label>
                                                <span x-show="terpilihDariAkun" x-cloak class="inline-flex items-center gap-1 text-[10px] font-semibold text-[var(--ink-muted)]">
                                                    <svg aria-hidden="true" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                                                    </svg>
                                                    Terkunci
                                                </span>
                                            </div>
                                            <select
                                                id="jabatan-anggota-{{ $buku->id }}"
                                                :name="terpilihDariAkun ? '' : 'jabatan'"
                                                :disabled="terpilihDariAkun"
                                                required
                                                x-model="jabatan"
                                                class="field-input mt-1"
                                                :class="terpilihDariAkun ? 'cursor-not-allowed bg-[var(--bg)] text-[var(--ink-muted)]' : ''"
                                            >
                                                <option value="">&mdash; Pilih Jabatan &mdash;</option>
                                                @foreach ($opsiJabatan as $pilihanJabatan)
                                                    <option value="{{ $pilihanJabatan }}">{{ $pilihanJabatan }}</option>
                                                @endforeach
                                            </select>
                                            <template x-if="terpilihDariAkun">
                                                <input type="hidden" name="jabatan" :value="jabatan">
                                            </template>
                                        </div>

                                        <div>
                                            <div class="flex items-center justify-between gap-2">
                                                <label for="divisi-anggota-{{ $buku->id }}" class="field-label mb-0">Bagian / Divisi (Bab)</label>
                                                <span x-show="terpilihDariAkun" x-cloak class="inline-flex items-center gap-1 text-[10px] font-semibold text-[var(--ink-muted)]">
                                                    <svg aria-hidden="true" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                                                    </svg>
                                                    Terkunci
                                                </span>
                                            </div>
                                            <select
                                                id="divisi-anggota-{{ $buku->id }}"
                                                :name="terpilihDariAkun ? '' : 'divisi'"
                                                :disabled="terpilihDariAkun"
                                                required
                                                x-model="divisi"
                                                class="field-input mt-1"
                                                :class="terpilihDariAkun ? 'cursor-not-allowed bg-[var(--bg)] text-[var(--ink-muted)]' : ''"
                                            >
                                                @foreach ($opsiBagianDivisi as $opsiDivisi)
                                                    <option value="{{ $opsiDivisi }}">{{ $opsiDivisi }}</option>
                                                @endforeach
                                            </select>
                                            <template x-if="terpilihDariAkun">
                                                <input type="hidden" name="divisi" :value="divisi">
                                            </template>
                                        </div>

                                        <div>
                                            <label for="email-anggota-{{ $buku->id }}" class="field-label">Surel <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                                            <input id="email-anggota-{{ $buku->id }}" name="email" type="email" maxlength="150" x-model="email" placeholder="nama@biro.ac.id" class="field-input">
                                        </div>

                                        <div>
                                            <label for="angkatan-anggota-{{ $buku->id }}" class="field-label">Angkatan <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                                            <input id="angkatan-anggota-{{ $buku->id }}" name="angkatan" type="text" maxlength="20" x-model="angkatan" placeholder="2024" class="field-input font-mono-num">
                                        </div>

                                        <div>
                                            <label for="urutan-anggota-{{ $buku->id }}" class="field-label">Urutan Halaman <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                                            <input
                                                id="urutan-anggota-{{ $buku->id }}"
                                                name="urutan"
                                                type="number"
                                                min="0"
                                                max="999"
                                                x-model="urutan"
                                                placeholder="Otomatis"
                                                class="field-input font-mono-num"
                                                :class="bentrokHalaman ? 'border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : ''"
                                            >
                                            <p x-show="bentrokHalaman" x-cloak class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                                                <span>Halaman tersebut sudah terisi</span>
                                                <span x-show="bentrokHalaman?.nama" class="font-normal text-rose-500" x-text="'(' + bentrokHalaman?.nama + ')'"></span>
                                            </p>
                                        </div>

                                        <div class="sm:col-span-2">
                                            <label for="ket-anggota-{{ $buku->id }}" class="field-label">Keterangan / Moto <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                                            <textarea id="ket-anggota-{{ $buku->id }}" name="keterangan" rows="2" maxlength="600" x-model="keterangan" placeholder="Moto hidup atau deskripsi singkat peran di divisi..." class="field-textarea"></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/50 px-5 py-3.5 sm:px-6">
                                <button
                                    type="button"
                                    @click="formAnggotaTerbuka = false"
                                    class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    :disabled="Boolean(bentrokHalaman)"
                                    :class="bentrokHalaman ? 'cursor-not-allowed opacity-50' : 'cursor-pointer hover:bg-[#132E52]'"
                                    class="inline-flex h-9 items-center rounded-lg bg-[#0B1F3A] px-5 text-xs font-semibold text-white transition-colors"
                                >
                                    Tambahkan ke Buku
                                </button>
                            </div>
                        </form>

                        {{-- Tabel Indeks Anggota dalam Buku --}}
                        @if ($buku->anggota->isEmpty())
                            <div class="px-6 py-10 text-center">
                                <p class="text-xs font-semibold text-[var(--navy)]">Buku ini masih kosong</p>
                                <p class="mt-1 text-xs text-[var(--ink-muted)]">
                                    Klik <strong>Impor Aktif</strong> untuk menyalin anggota aktif saat ini, atau klik <strong>Tambah Anggota ke Buku</strong>.
                                </p>
                            </div>
                        @else
                            <div class="overflow-x-auto bg-white">
                                <table class="w-full min-w-[700px] border-collapse text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-[var(--line)] bg-[var(--bg)]/60 text-[10px] font-bold uppercase tracking-[0.08em] text-[var(--ink-muted)]">
                                            <th scope="col" class="w-16 px-4 py-2.5">Hal.</th>
                                            <th scope="col" class="px-3 py-2.5">Anggota</th>
                                            <th scope="col" class="px-3 py-2.5">Bab / Divisi</th>
                                            <th scope="col" class="px-3 py-2.5">Jabatan</th>
                                            <th scope="col" class="w-24 px-3 py-2.5">Angkatan</th>
                                            <th scope="col" class="w-20 px-3 py-2.5">Foto</th>
                                            <th scope="col" class="w-36 px-4 py-2.5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[var(--line)]/75">
                                        @foreach ($buku->anggota as $orang)
                                            @php
                                                $punyaFoto = $orang->urlFotoProfil() !== null;
                                                $kunciCari = mb_strtolower(trim($orang->nama.' '.$orang->jabatan.' '.$orang->divisi.' '.($orang->email ?? '').' '.($orang->angkatan ?? '')));
                                                $payloadEditAnggota = [
                                                    'id' => (int) $orang->id,
                                                    'buku_id' => (int) $buku->id,
                                                    'tertaut_akun' => $orang->user_id !== null,
                                                    'action' => route('konten-publik.buku.anggota.update', [$buku, $orang]),
                                                    'nama' => $orang->nama,
                                                    'jabatan' => $orang->jabatan,
                                                    'divisi' => $orang->divisi,
                                                    'angkatan' => $orang->angkatan ?? '',
                                                    'email' => $orang->email ?? '',
                                                    'keterangan' => $orang->keterangan ?? '',
                                                    'urutan' => $orang->urutan,
                                                    'punya_foto' => $punyaFoto,
                                                ];
                                                $payloadHapusAnggota = [
                                                    'action' => route('konten-publik.buku.anggota.destroy', [$buku, $orang]),
                                                    'judul' => 'Keluarkan dari Buku?',
                                                    'pesan' => '"'.$orang->nama.'" akan dihapus dari halaman buku "'.$buku->judul.'". Akun aslinya tidak ikut terhapus.',
                                                    'tombol' => 'Ya, Keluarkan',
                                                ];
                                            @endphp
                                            <tr
                                                x-show="cocokBaris({{ \Illuminate\Support\Js::from($kunciCari) }}, {{ \Illuminate\Support\Js::from((string) $orang->divisi) }})"
                                                class="transition-colors hover:bg-[#F4F7FB]"
                                            >
                                                <td class="font-mono-num px-4 py-3 text-[11px] font-semibold text-[var(--ink-muted)]">
                                                    #{{ str_pad((string) $orang->urutan, 2, '0', STR_PAD_LEFT) }}
                                                </td>
                                                <td class="px-3 py-3">
                                                    <div class="flex items-center gap-3">
                                                        @if ($punyaFoto)
                                                            <img
                                                                src="{{ $orang->urlFotoProfil() }}"
                                                                alt="Foto {{ $orang->nama }}"
                                                                width="36"
                                                                height="36"
                                                                loading="lazy"
                                                                class="h-9 w-9 shrink-0 rounded-full border border-[#C8B48A]/60 object-cover object-top"
                                                            >
                                                        @else
                                                            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-[var(--line)] bg-[#0B1F3A]/5 text-[10px] font-bold text-[var(--navy)]">
                                                                {{ strtoupper(mb_substr($orang->nama, 0, 2)) }}
                                                            </span>
                                                        @endif
                                                        <div class="min-w-0">
                                                            <p class="truncate font-semibold text-[var(--navy)]">{{ $orang->nama }}</p>
                                                            @if ($orang->email)
                                                                <p class="font-mono-num truncate text-[10px] text-[var(--ink-muted)]">{{ $orang->email }}</p>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-3">
                                                    <span class="inline-flex items-center border-l-2 border-[#C8B48A] pl-2 font-medium text-[var(--ink)]">
                                                        {{ $orang->divisi }}
                                                    </span>
                                                </td>
                                                <td class="px-3 py-3 text-[var(--ink-muted)]">{{ $orang->jabatan }}</td>
                                                <td class="font-mono-num px-3 py-3 text-[var(--ink-muted)]">{{ $orang->angkatan ?: '-' }}</td>
                                                <td class="px-3 py-3">
                                                    @if ($punyaFoto)
                                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700">
                                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                            Ada
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 text-[11px] font-medium text-[var(--ink-muted)]">
                                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                                            Belum
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3">
                                                    <div class="flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            @click="editAnggota = {{ \Illuminate\Support\Js::from($payloadEditAnggota) }}"
                                                            aria-label="Ubah {{ $orang->nama }}"
                                                            class="inline-flex h-8 cursor-pointer items-center rounded-md border border-[var(--line)] bg-white px-2.5 text-[11px] font-semibold text-[var(--accent-text)] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                                                        >
                                                            Ubah
                                                        </button>
                                                        <button
                                                            type="button"
                                                            @click="konfirmasiHapus = {{ \Illuminate\Support\Js::from($payloadHapusAnggota) }}"
                                                            aria-label="Keluarkan {{ $orang->nama }}"
                                                            class="inline-flex h-8 cursor-pointer items-center rounded-md border border-rose-200 bg-white px-2.5 text-[11px] font-semibold text-rose-700 transition-colors hover:border-rose-300 hover:bg-rose-50"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        <tr x-show="! adaYangCocok" x-cloak>
                                            <td colspan="7" class="px-4 py-8 text-center text-xs text-[var(--ink-muted)]">
                                                <p class="font-semibold text-[var(--navy)]">Tidak ada anggota yang cocok dengan filter saat ini.</p>
                                                <button
                                                    type="button"
                                                    @click="cariAnggota = ''; filterBab = ''"
                                                    class="mt-2 cursor-pointer font-semibold text-[var(--accent-text)] hover:underline"
                                                >
                                                    Reset pencarian &amp; bab
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Modal Ubah Edisi Buku --}}
    <div
        x-show="editBuku !== null"
        x-cloak
        x-transition.opacity.duration.150ms
        @click.self="editBuku = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-buku-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
    >
        <div
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="w-full max-w-lg overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl"
        >
            <div class="flex items-center justify-between border-b-2 border-[#C8B48A] bg-[#0B1F3A] px-5 py-4 text-white sm:px-6">
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-[0.12em] text-[#E8D8B5]">Identitas Sampul</span>
                    <h3 id="modal-edit-buku-title" class="text-sm font-bold">Ubah Edisi Buku Periode</h3>
                </div>
                <button type="button" @click="editBuku = null" aria-label="Tutup modal" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-300 transition-colors hover:bg-white/10 hover:text-white">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <template x-if="editBuku">
                <form method="POST" :action="editBuku.action">
                    @csrf
                    @method('PUT')
                    <div class="space-y-3.5 p-5 sm:p-6">
                        <div>
                            <label for="edit-buku-judul" class="field-label">Judul Edisi</label>
                            <input id="edit-buku-judul" name="judul" type="text" required maxlength="120" x-model="editBuku.judul" class="field-input">
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="edit-buku-periode" class="field-label">Label Periode di Sampul</label>
                                <input id="edit-buku-periode" name="periode" type="text" required maxlength="30" x-model="editBuku.periode" class="field-input font-mono-num">
                            </div>
                            <div>
                                <label for="edit-buku-urutan" class="field-label">Urutan di Rak</label>
                                <input id="edit-buku-urutan" name="urutan" type="number" min="0" max="999" x-model="editBuku.urutan" class="field-input font-mono-num">
                            </div>
                        </div>

                        <div>
                            <label for="edit-buku-subjudul" class="field-label">Subjudul Sampul</label>
                            <input id="edit-buku-subjudul" name="subjudul" type="text" maxlength="160" x-model="editBuku.subjudul" class="field-input">
                        </div>

                        <div>
                            <label for="edit-buku-deskripsi" class="field-label">Catatan Sampul Belakang <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                            <textarea id="edit-buku-deskripsi" name="deskripsi" rows="3" maxlength="600" x-model="editBuku.deskripsi" class="field-textarea"></textarea>
                        </div>

                        <div>
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                                <input type="checkbox" name="aktif" value="1" x-model="editBuku.aktif" class="h-4 w-4 rounded accent-[#0082FF]">
                                <span>Tampilkan di Halaman Profil Publik</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/60 px-5 py-3.5 sm:px-6">
                        <button type="button" @click="editBuku = null" class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)] hover:bg-[var(--surface-muted)]">
                            Batal
                        </button>
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1]">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    {{-- Modal Ubah Anggota di Dalam Buku --}}
    <div
        x-show="editAnggota !== null"
        x-cloak
        x-transition.opacity.duration.150ms
        @click.self="editAnggota = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-buku-anggota-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
    >
        <div
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="w-full max-w-lg overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl"
        >
            <div class="flex items-center justify-between border-b-2 border-[#C8B48A] bg-[#0B1F3A] px-5 py-4 text-white sm:px-6">
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-[0.12em] text-[#E8D8B5]">Halaman Anggota</span>
                    <h3 id="modal-edit-buku-anggota-title" class="text-sm font-bold">Ubah Data Anggota Buku</h3>
                </div>
                <button type="button" @click="editAnggota = null" aria-label="Tutup modal" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-300 transition-colors hover:bg-white/10 hover:text-white">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <template x-if="editAnggota">
                <form method="POST" :action="editAnggota.action" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="max-h-[72dvh] space-y-3.5 overflow-y-auto p-5 sm:p-6">
                        <div>
                            <label for="edit-anggota-nama" class="field-label">Nama Lengkap</label>
                            <input id="edit-anggota-nama" name="nama" type="text" required maxlength="150" x-model="editAnggota.nama" class="field-input">
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="edit-anggota-jabatan" class="field-label mb-0">Jabatan</label>
                                    <span x-show="editAnggota.tertaut_akun" x-cloak class="inline-flex items-center gap-1 text-[10px] font-semibold text-[var(--ink-muted)]">
                                        <svg aria-hidden="true" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                                        </svg>
                                        Terkunci
                                    </span>
                                </div>
                                <select
                                    id="edit-anggota-jabatan"
                                    :name="editAnggota.tertaut_akun ? '' : 'jabatan'"
                                    :disabled="editAnggota.tertaut_akun"
                                    required
                                    x-model="editAnggota.jabatan"
                                    class="field-input mt-1"
                                    :class="editAnggota.tertaut_akun ? 'cursor-not-allowed bg-[var(--bg)] text-[var(--ink-muted)]' : ''"
                                >
                                    <option value="">&mdash; Pilih Jabatan &mdash;</option>
                                    @foreach ($opsiJabatan as $pilihanJabatan)
                                        <option value="{{ $pilihanJabatan }}">{{ $pilihanJabatan }}</option>
                                    @endforeach
                                </select>
                                <template x-if="editAnggota.tertaut_akun">
                                    <input type="hidden" name="jabatan" :value="editAnggota.jabatan">
                                </template>
                            </div>
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <label for="edit-anggota-divisi" class="field-label mb-0">Bagian / Divisi</label>
                                    <span x-show="editAnggota.tertaut_akun" x-cloak class="inline-flex items-center gap-1 text-[10px] font-semibold text-[var(--ink-muted)]">
                                        <svg aria-hidden="true" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                                        </svg>
                                        Terkunci
                                    </span>
                                </div>
                                <select
                                    id="edit-anggota-divisi"
                                    :name="editAnggota.tertaut_akun ? '' : 'divisi'"
                                    :disabled="editAnggota.tertaut_akun"
                                    required
                                    x-model="editAnggota.divisi"
                                    class="field-input mt-1"
                                    :class="editAnggota.tertaut_akun ? 'cursor-not-allowed bg-[var(--bg)] text-[var(--ink-muted)]' : ''"
                                >
                                    @foreach ($opsiBagianDivisi as $opsiDivisi)
                                        <option value="{{ $opsiDivisi }}">{{ $opsiDivisi }}</option>
                                    @endforeach
                                </select>
                                <template x-if="editAnggota.tertaut_akun">
                                    <input type="hidden" name="divisi" :value="editAnggota.divisi">
                                </template>
                            </div>
                            <div>
                                <label for="edit-anggota-angkatan" class="field-label">Angkatan</label>
                                <input id="edit-anggota-angkatan" name="angkatan" type="text" maxlength="20" x-model="editAnggota.angkatan" class="field-input font-mono-num">
                            </div>
                            <div>
                                <label for="edit-anggota-urutan" class="field-label">Urutan Halaman</label>
                                <input
                                    id="edit-anggota-urutan"
                                    name="urutan"
                                    type="number"
                                    min="0"
                                    max="999"
                                    x-model="editAnggota.urutan"
                                    class="field-input font-mono-num"
                                    :class="bentrokHalamanEdit ? 'border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500 focus:ring-rose-500/20' : ''"
                                >
                                <p x-show="bentrokHalamanEdit" x-cloak class="mt-1 flex items-center gap-1 text-[11px] font-semibold text-rose-600">
                                    <span>Halaman tersebut sudah terisi</span>
                                    <span x-show="bentrokHalamanEdit?.nama" class="font-normal text-rose-500" x-text="'(' + bentrokHalamanEdit?.nama + ')'"></span>
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="edit-anggota-email" class="field-label">Surel <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                            <input id="edit-anggota-email" name="email" type="email" maxlength="150" x-model="editAnggota.email" class="field-input">
                        </div>

                        <div>
                            <label for="edit-anggota-ket" class="field-label">Keterangan / Moto</label>
                            <textarea id="edit-anggota-ket" name="keterangan" rows="3" maxlength="600" x-model="editAnggota.keterangan" class="field-textarea"></textarea>
                        </div>

                        <div>
                            <label for="edit-anggota-foto" class="field-label">Ganti Foto <span class="font-normal text-[var(--ink-muted)]">(Opsional, maks. 2 MB)</span></label>
                            <input id="edit-anggota-foto" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" class="field-input py-1.5 text-xs file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-[#0B1F3A]/8 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[var(--navy)]">
                            <label x-show="editAnggota.punya_foto" class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-rose-700">
                                <input type="checkbox" name="hapus_foto" value="1" class="h-3.5 w-3.5 rounded accent-rose-600">
                                <span>Hapus foto saat ini</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/60 px-5 py-3.5 sm:px-6">
                        <button type="button" @click="editAnggota = null" class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)] hover:bg-[var(--surface-muted)]">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="Boolean(bentrokHalamanEdit)"
                            :class="bentrokHalamanEdit ? 'cursor-not-allowed opacity-50' : 'cursor-pointer hover:bg-[#006AD1]'"
                            class="inline-flex h-9 items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white transition-colors"
                        >
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    {{-- Modal Konfirmasi Hapus (Menggantikan browser confirm()) --}}
    <div
        x-show="konfirmasiHapus !== null"
        x-cloak
        x-transition.opacity.duration.150ms
        @click.self="konfirmasiHapus = null"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="modal-konfirmasi-hapus-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
    >
        <div
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="w-full max-w-md overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl"
        >
            <template x-if="konfirmasiHapus">
                <form method="POST" :action="konfirmasiHapus.action">
                    @csrf
                    @method('DELETE')
                    <div class="p-5 sm:p-6">
                        <div class="flex items-start gap-3.5">
                            <div aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600 ring-1 ring-inset ring-rose-200">
                                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8.75 1A2.75 2.75 0 0 0 6 3.75v.443c-.795.077-1.584.176-2.365.298a.75.75 0 1 0 .23 1.482l.149-.022.841 10.518A2.75 2.75 0 0 0 7.596 19h4.807a2.75 2.75 0 0 0 2.742-2.53l.841-10.52.149.023a.75.75 0 0 0 .23-1.482A41.03 41.03 0 0 0 14 4.193V3.75A2.75 2.75 0 0 0 11.25 1h-2.5ZM10 4c.84 0 1.673.025 2.5.075V3.75c0-.69-.56-1.25-1.25-1.25h-2.5c-.69 0-1.25.56-1.25 1.25v.325C8.327 4.025 9.16 4 10 4ZM8.58 7.72a.75.75 0 0 0-1.5.06l.3 7.5a.75.75 0 1 0 1.5-.06l-.3-7.5Zm4.34.06a.75.75 0 1 0-1.5-.06l-.3 7.5a.75.75 0 1 0 1.5.06l.3-7.5Z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <h3 id="modal-konfirmasi-hapus-title" class="text-sm font-bold text-[var(--navy)]" x-text="konfirmasiHapus.judul"></h3>
                                <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)]" x-text="konfirmasiHapus.pesan"></p>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/60 px-5 py-3.5 sm:px-6">
                        <button type="button" @click="konfirmasiHapus = null" class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)] hover:bg-[var(--surface-muted)]">
                            Batal
                        </button>
                        <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-rose-700" x-text="konfirmasiHapus.tombol"></button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</section>
