@php
    $modePenuh = (bool) ($modeHalamanPenuh ?? false);
    $daftarProgramInti = $programInti ?? collect();

    $petaAnggota = static fn (\App\Models\User $u, string $namaDivisi, string $kodeDivisi, bool $pimpinan): array => [
        'nama' => $u->name,
        'email' => $u->email,
        'foto' => $u->urlFotoProfil(),
        'inisial' => strtoupper(mb_substr($u->name, 0, 2)),
        'jabatan' => $u->labelJabatan(),
        'divisi' => $namaDivisi,
        'kode_divisi' => $kodeDivisi,
        'angkatan' => $u->tahunAngkatan(),
        'periode' => $u->periode_aktif ?: '2026/2027',
        'pimpinan' => $pimpinan,
    ];

    $petaProgram = static fn (\App\Models\Program $p): array => [
        'judul' => $p->judul,
        'kategori' => $p->kategori,
        'ringkasan' => $p->ringkasan,
        'periode' => $p->periode,
        'status' => $p->labelStatus(),
        'unggulan' => (bool) $p->unggulan,
    ];

    $grupProfil = collect([
        [
            'kunci' => 'inti',
            'kode' => 'INTI',
            'nama' => 'Inti',
            'deskripsi' => null,
            'label_bph' => 'Pengurus Inti & Pembina',
            'bph' => $pengurusInti->map(static fn (\App\Models\User $u): array => $petaAnggota($u, 'Pengurus Inti', 'INTI', true))->values()->all(),
            'staf' => [],
            'punya_staf' => false,
            'program' => $daftarProgramInti->map($petaProgram)->values()->all(),
        ],
    ])->merge(
        $daftarDivisiProfil->map(static function (\App\Models\Divisi $divisi) use ($petaAnggota, $petaProgram): array {
            $kode = strtoupper($divisi->kode);
            $namaDivisi = 'Divisi '.$divisi->nama;
            $pimpinan = $divisi->users
                ->where('peran', \App\Enums\Peran::KetuaDivisi)
                ->map(static fn (\App\Models\User $u): array => $petaAnggota($u, $namaDivisi, $kode, true))
                ->values()
                ->all();
            $staf = $divisi->users
                ->where('peran', \App\Enums\Peran::Anggota)
                ->map(static fn (\App\Models\User $u): array => $petaAnggota($u, $namaDivisi, $kode, false))
                ->values()
                ->all();

            return [
                'kunci' => strtolower($divisi->kode),
                'kode' => $kode,
                'nama' => $divisi->nama,
                'deskripsi' => $divisi->deskripsi ?: 'Unit kerja fungsional Divisi '.$divisi->nama.' Biro TI.',
                'label_bph' => 'Pimpinan Divisi',
                'bph' => $pimpinan,
                'staf' => $staf,
                'punya_staf' => true,
                'program' => $divisi->programs->map($petaProgram)->values()->all(),
            ];
        })
    )->values();

    $kunciValid = $grupProfil->pluck('kunci')->all();
    $deptTerpilih = strtolower((string) ($deptAwal ?? 'inti'));
    if (! in_array($deptTerpilih, $kunciValid, true)) {
        $deptTerpilih = 'inti';
    }
    $tabKandidat = (string) ($tabAwal ?? 'anggota');
    $tabTerpilih = in_array($tabKandidat, ['anggota', 'program'], true) ? $tabKandidat : 'anggota';
@endphp

<section
    id="{{ $modePenuh ? 'direktori-struktur' : 'profil' }}"
    aria-labelledby="judul-struktur-profil"
    x-data="{
        deptAktif: {{ \Illuminate\Support\Js::from($deptTerpilih) }},
        tabKonten: {{ \Illuminate\Support\Js::from($tabTerpilih) }},
        profilTerpilih: null,
        pilihDept(kunci) {
            this.deptAktif = kunci;
            this.tabKonten = 'anggota';
        }
    }"
    @keydown.escape.window="profilTerpilih = null"
    class="relative scroll-mt-24"
>
    @unless ($modePenuh)
        <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
            <x-section-heading
                badge="Struktur Kabinet"
                badge-variant="oranye"
                accent-word="Profil"
                title="Pengurus &amp; Divisi"
                heading-id="judul-profil-beranda"
                description="Kenali jajaran pengurus inti, pimpinan divisi, dan anggota aktif Biro TI periode berjalan."
            />

            <a
                href="{{ route('profil.publik') }}"
                class="inline-flex h-10 items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--surface)] px-4 text-xs font-bold text-[var(--navy)] no-underline transition-colors hover:border-[#FF6600] hover:text-[#FF6600]"
            >
                <span>Buka Halaman Profil Lengkap</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    @endunless

    {{-- Tata Letak 2 Kolom Terbuka (seperti hmifunsri.com/profile) --}}
    <div class="relative z-10 flex flex-col gap-12 lg:flex-row lg:gap-14">
        {{-- Sidebar Kiri: Struktur & Daftar Divisi --}}
        <aside
            aria-label="Struktur divisi Biro TI"
            class="lg:w-60 lg:shrink-0 lg:border-r lg:border-[var(--line)] lg:pr-6"
        >
            <div>
                <div class="flex items-center gap-2 text-[11px] font-bold tracking-[0.18em] text-[#FF6600] uppercase">
                    <svg aria-hidden="true" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M22 12h-4l-3 9L9 3l-3 9H2" />
                    </svg>
                    <span>Direktori / Divisi</span>
                </div>
                <h2 id="judul-struktur-profil" class="mt-2 text-4xl leading-none font-black tracking-tighter text-[var(--navy)]">
                    Struktur
                </h2>
            </div>

            <nav
                role="tablist"
                aria-orientation="vertical"
                aria-label="Pilih unit atau divisi"
                class="mt-6 flex flex-col gap-1"
            >
                @foreach ($grupProfil as $grup)
                    <button
                        type="button"
                        role="tab"
                        @click="pilihDept('{{ $grup['kunci'] }}')"
                        :aria-selected="(deptAktif === '{{ $grup['kunci'] }}').toString()"
                        :class="deptAktif === '{{ $grup['kunci'] }}'
                            ? 'border-[#FF6600] bg-[#FF6600]/8 text-[#C2410C] dark:text-[#FF7A1F]'
                            : 'border-transparent text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]/60 hover:text-[var(--navy)]'"
                        class="group flex h-14 w-full cursor-pointer items-center justify-between border-l-2 px-4 py-3 text-left text-xs font-bold transition-all duration-150"
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <span
                                :class="deptAktif === '{{ $grup['kunci'] }}'
                                    ? 'bg-[#FF6600]/12 text-[#FF6600]'
                                    : 'bg-[var(--surface-muted)] text-[var(--ink-muted)] group-hover:text-[var(--navy)]'"
                                class="flex h-8 w-8 shrink-0 items-center justify-center overflow-hidden rounded-md transition-colors"
                            >
                                @if ($grup['kunci'] === 'inti')
                                    <img
                                        src="{{ asset('images/logo-biro-ti.jpg') }}"
                                        alt=""
                                        aria-hidden="true"
                                        width="32"
                                        height="32"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                        :class="deptAktif === 'inti' ? 'opacity-100' : 'opacity-60 grayscale'"
                                    >
                                @elseif ($grup['kode'] === 'PUBLIKA')
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M13.92 3.845a19.361 19.361 0 0 1-6.3 1.98C6.765 5.942 5.89 6 5 6a4 4 0 0 0-.504 7.969 15.974 15.974 0 0 0 1.271 3.341c.397.77 1.342 1 2.05.59l.867-.5c.726-.42.94-1.321.588-2.021-.166-.33-.315-.666-.448-1.004 1.8.358 3.511.964 5.096 1.78A17.964 17.964 0 0 0 15 10c0-2.161-.381-4.234-1.08-6.155Z" />
                                    </svg>
                                @elseif ($grup['kode'] === 'HRP')
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M7 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM14.5 9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5ZM1.615 16.428a1.224 1.224 0 0 1-.569-1.175 6.002 6.002 0 0 1 11.908 0c.058.467-.172.92-.57 1.174A9.953 9.953 0 0 1 7 18a9.953 9.953 0 0 1-5.385-1.572ZM14.5 16h-.106c.07-.297.088-.611.048-.933a7.47 7.47 0 0 0-1.588-3.755 4.502 4.502 0 0 1 5.874 2.636.818.818 0 0 1-.36.98A7.465 7.465 0 0 1 14.5 16Z" />
                                    </svg>
                                @elseif ($grup['kode'] === 'FUNDRAISING')
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M6 3.75A2.75 2.75 0 0 1 8.75 1h2.5A2.75 2.75 0 0 1 14 3.75v.443c.572.055 1.14.122 1.706.2C17.053 4.582 18 5.75 18 7.07v3.469c0 1.126-.694 2.191-1.83 2.54-1.952.599-4.024.921-6.17.921s-4.219-.322-6.17-.921C2.694 12.73 2 11.665 2 10.539V7.07c0-1.321.947-2.489 2.294-2.676A41.047 41.047 0 0 1 6 4.193V3.75Zm6.5 0v.325a41.622 41.622 0 0 0-5 0V3.75c0-.69.56-1.25 1.25-1.25h2.5c.69 0 1.25.56 1.25 1.25Z" clip-rule="evenodd" />
                                    </svg>
                                @else
                                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M6.28 5.22a.75.75 0 0 1 0 1.06L2.56 10l3.72 3.72a.75.75 0 0 1-1.06 1.06L.97 10.53a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Zm7.44 0a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L17.44 10l-3.72-3.72a.75.75 0 0 1 0-1.06ZM11.377 2.011a.75.75 0 0 1 .612.867l-2.5 14.5a.75.75 0 0 1-1.478-.255l2.5-14.5a.75.75 0 0 1 .866-.612Z" clip-rule="evenodd" />
                                    </svg>
                                @endif
                            </span>
                            <span class="truncate">{{ $grup['nama'] }}</span>
                        </span>

                        <svg
                            x-show="deptAktif === '{{ $grup['kunci'] }}'"
                            x-cloak
                            aria-hidden="true"
                            class="h-4 w-4 shrink-0 text-[#FF6600]"
                            viewBox="0 0 20 20"
                            fill="currentColor"
                        >
                            <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </button>
                @endforeach
            </nav>
        </aside>

        {{-- Panel Kanan: Header Divisi, Switcher Anggota/Program & Direktori --}}
        <div class="relative min-w-0 flex-1 overflow-hidden py-1">
            {{-- Watermark Geometris Teknis Halus (khas hmifunsri.com/profile) --}}
            <svg
                aria-hidden="true"
                viewBox="0 0 500 500"
                fill="none"
                class="pointer-events-none absolute -top-12 -right-12 -z-10 h-[440px] w-[440px] text-[#FF6600] opacity-[0.07] dark:opacity-[0.1]"
            >
                <circle cx="260" cy="240" r="210" stroke="currentColor" stroke-width="1" stroke-dasharray="6 8" />
                <circle cx="260" cy="240" r="150" stroke="currentColor" stroke-width="1" />
                <circle cx="260" cy="240" r="90" stroke="currentColor" stroke-width="0.75" stroke-dasharray="3 5" />
                <line x1="20" y1="240" x2="490" y2="240" stroke="currentColor" stroke-width="0.75" />
                <line x1="260" y1="10" x2="260" y2="480" stroke="currentColor" stroke-width="0.75" />
            </svg>

            @foreach ($grupProfil as $grup)
                <div
                    role="tabpanel"
                    x-show="deptAktif === '{{ $grup['kunci'] }}'"
                    @if ($grup['kunci'] !== $deptTerpilih) x-cloak @endif
                >
                    {{-- Garis Eyebrow Atas dengan Ikon Kubus --}}
                    <div class="flex items-center gap-3">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-[#FF6600]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3.3 7 8.7 5 8.7-5M12 22V12" />
                        </svg>
                        <span aria-hidden="true" class="h-px flex-1 bg-[var(--line)]"></span>
                    </div>

                    {{-- Judul Besar Divisi + Deskripsi + Switcher Anggota / Program --}}
                    <div class="mt-5 flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
                        <div class="min-w-0">
                            <h3 class="text-4xl leading-tight font-black tracking-tighter text-[var(--navy)] md:text-6xl md:leading-none">
                                {{ $grup['nama'] }}
                            </h3>
                            @if ($grup['deskripsi'])
                                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-[var(--ink-muted)] md:text-base">
                                    {{ $grup['deskripsi'] }}
                                </p>
                            @endif
                        </div>

                        <div
                            role="tablist"
                            aria-label="Pilih tampilan anggota atau program"
                            class="inline-flex w-full shrink-0 rounded-lg border border-[var(--line)] bg-[var(--surface-muted)] p-1 md:w-auto"
                        >
                            <button
                                type="button"
                                role="tab"
                                @click="tabKonten = 'anggota'"
                                :aria-selected="(tabKonten === 'anggota').toString()"
                                :class="tabKonten === 'anggota'
                                    ? 'bg-white text-[#FF6600] shadow-sm dark:bg-slate-800 dark:text-[#FF7A1F]'
                                    : 'text-[var(--ink-muted)] hover:text-[var(--navy)]'"
                                class="h-9 flex-1 cursor-pointer rounded-md px-5 text-[10px] font-black tracking-[0.2em] uppercase transition-colors md:flex-none md:px-8"
                            >
                                Anggota
                            </button>
                            <button
                                type="button"
                                role="tab"
                                @click="tabKonten = 'program'"
                                :aria-selected="(tabKonten === 'program').toString()"
                                :class="tabKonten === 'program'
                                    ? 'bg-white text-[#FF6600] shadow-sm dark:bg-slate-800 dark:text-[#FF7A1F]'
                                    : 'text-[var(--ink-muted)] hover:text-[var(--navy)]'"
                                class="h-9 flex-1 cursor-pointer rounded-md px-5 text-[10px] font-black tracking-[0.2em] uppercase transition-colors md:flex-none md:px-8"
                            >
                                Program
                            </button>
                        </div>
                    </div>

                    {{-- TAB ANGGOTA --}}
                    <div x-show="tabKonten === 'anggota'" class="mt-10">
                        {{-- Eyebrow BPH / Pimpinan --}}
                        <div class="flex items-center gap-3">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-[#FF6600]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <ellipse cx="12" cy="5" rx="9" ry="3" />
                                <path d="M3 5v14a9 3 0 0 0 18 0V5" />
                                <path d="M3 12a9 3 0 0 0 18 0" />
                            </svg>
                            <h4 class="text-[10px] font-black tracking-[0.35em] text-[#FF6600] uppercase">
                                {{ $grup['label_bph'] }}
                            </h4>
                            <span aria-hidden="true" class="h-px flex-1 bg-[var(--line)]"></span>
                        </div>

                        @if ($grup['bph'] === [])
                            <p class="mt-6 text-xs text-[var(--ink-muted)]">
                                Belum ada pimpinan aktif yang terdaftar pada unit ini.
                            </p>
                        @else
                            <div class="mt-8 grid gap-x-6 gap-y-10 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($grup['bph'] as $orang)
                                    <article class="group relative flex items-start gap-4 border-l border-[var(--line)] pl-4">
                                        <span aria-hidden="true" class="absolute -left-[1px] top-1 h-8 w-[2px] bg-[#FF6600] transition-all duration-300 group-hover:h-12"></span>

                                        {{-- Foto Potret 3:4 Sudut Tajam (96x128px seperti referensi) --}}
                                        @if ($orang['foto'])
                                            <div class="h-32 w-24 shrink-0 overflow-hidden bg-[var(--surface-muted)]">
                                                <img
                                                    src="{{ $orang['foto'] }}"
                                                    alt="Foto {{ $orang['nama'] }}"
                                                    width="96"
                                                    height="128"
                                                    loading="lazy"
                                                    class="h-full w-full object-cover object-top transition-transform duration-500 group-hover:scale-105"
                                                >
                                            </div>
                                        @else
                                            <div aria-hidden="true" class="relative flex h-32 w-24 shrink-0 flex-col items-center justify-center overflow-hidden bg-gradient-to-b from-[#0B1F3A] to-[#16335B] text-white">
                                                <svg class="h-11 w-11 opacity-25" viewBox="0 0 24 24" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M12 3.75a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z" clip-rule="evenodd" />
                                                </svg>
                                                <span class="font-mono-num absolute bottom-2 bg-black/25 px-2 py-0.5 text-[10px] font-bold tracking-wider">
                                                    {{ $orang['inisial'] }}
                                                </span>
                                            </div>
                                        @endif

                                        {{-- Detail Identitas Kanan --}}
                                        <div class="flex min-w-0 flex-1 flex-col">
                                            <div class="flex items-start justify-between gap-2">
                                                <h5 class="text-base leading-tight font-black tracking-tight text-[var(--navy)] transition-colors group-hover:text-[#FF6600] md:text-lg">
                                                    {{ $orang['nama'] }}
                                                </h5>
                                                @if ($orang['email'])
                                                    <a
                                                        href="mailto:{{ $orang['email'] }}"
                                                        aria-label="Kirim surel ke {{ $orang['nama'] }}"
                                                        title="{{ $orang['email'] }}"
                                                        class="mt-0.5 shrink-0 text-[var(--ink-muted)] transition-colors hover:text-[#FF6600]"
                                                    >
                                                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                            <path d="M3 4a2 2 0 0 0-2 2v1.161l8.441 4.221a1.25 1.25 0 0 0 1.118 0L19 7.162V6a2 2 0 0 0-2-2H3Z" />
                                                            <path d="m19 8.839-7.77 3.885a2.75 2.75 0 0 1-2.46 0L1 8.839V14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.839Z" />
                                                        </svg>
                                                    </a>
                                                @endif
                                            </div>

                                            <span class="mt-2 inline-block w-fit rounded-sm bg-[#FF6600]/10 px-2.5 py-1 text-[10px] leading-snug font-bold tracking-wide text-[#C2410C] dark:text-[#FF7A1F]">
                                                {{ $orang['jabatan'] }}
                                            </span>

                                            <span class="font-mono-num mt-2 block text-[10px] font-medium tracking-wide text-[var(--ink-muted)]">
                                                @if ($orang['angkatan'])
                                                    Angkatan {{ $orang['angkatan'] }}
                                                @else
                                                    Periode {{ $orang['periode'] }}
                                                @endif
                                            </span>

                                            <button
                                                type="button"
                                                @click="profilTerpilih = {{ \Illuminate\Support\Js::from($orang) }}"
                                                class="mt-3 inline-flex w-fit cursor-pointer items-center gap-2 text-[10px] font-bold tracking-wide text-[var(--ink-muted)] transition-all duration-300 group-hover:gap-3.5 hover:text-[var(--navy)] md:mt-4"
                                            >
                                                <span>Lihat Profil</span>
                                                <span aria-hidden="true">&rarr;</span>
                                            </button>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif

                        {{-- Bagian Staf / Anggota Divisi (hanya pada Divisi reguler, dipisah garis horizontal seperti referensi) --}}
                        @if ($grup['punya_staf'])
                            <div class="my-10 border-t border-[var(--line)]"></div>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex h-8 items-center rounded-sm border border-[#0B1F3A] bg-[#0B1F3A] px-6 text-[10px] font-black tracking-widest text-white uppercase shadow-sm dark:border-[#FF6600] dark:bg-[#FF6600] dark:text-[#071529]">
                                    {{ $grup['kode'] }}
                                </span>
                            </div>

                            @if ($grup['staf'] === [])
                                <p class="mt-6 text-xs text-[var(--ink-muted)]">
                                    Belum ada anggota staf aktif tambahan yang terdaftar pada Divisi {{ $grup['nama'] }}.
                                </p>
                            @else
                                <div class="mt-8 grid gap-x-6 gap-y-10 sm:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($grup['staf'] as $orang)
                                        <article class="group relative flex items-start gap-4 border-l border-[var(--line)] pl-4">
                                            <span aria-hidden="true" class="absolute -left-[1px] top-1 h-8 w-[2px] bg-[#0082FF] transition-all duration-300 group-hover:h-12 group-hover:bg-[#FF6600]"></span>

                                            @if ($orang['foto'])
                                                <div class="h-32 w-24 shrink-0 overflow-hidden bg-[var(--surface-muted)]">
                                                    <img
                                                        src="{{ $orang['foto'] }}"
                                                        alt="Foto {{ $orang['nama'] }}"
                                                        width="96"
                                                        height="128"
                                                        loading="lazy"
                                                        class="h-full w-full object-cover object-top transition-transform duration-500 group-hover:scale-105"
                                                    >
                                                </div>
                                            @else
                                                <div aria-hidden="true" class="relative flex h-32 w-24 shrink-0 flex-col items-center justify-center overflow-hidden bg-gradient-to-b from-[#E6F2FF] to-[#D4E6FA] text-[#0B1F3A] dark:from-[#162945] dark:to-[#0F1E34] dark:text-sky-100">
                                                    <svg class="h-11 w-11 opacity-25" viewBox="0 0 24 24" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M12 3.75a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span class="font-mono-num absolute bottom-2 bg-black/15 px-2 py-0.5 text-[10px] font-bold tracking-wider">
                                                        {{ $orang['inisial'] }}
                                                    </span>
                                                </div>
                                            @endif

                                            <div class="flex min-w-0 flex-1 flex-col">
                                                <div class="flex items-start justify-between gap-2">
                                                    <h5 class="text-base leading-tight font-black tracking-tight text-[var(--navy)] transition-colors group-hover:text-[#FF6600] md:text-lg">
                                                        {{ $orang['nama'] }}
                                                    </h5>
                                                    @if ($orang['email'])
                                                        <a
                                                            href="mailto:{{ $orang['email'] }}"
                                                            aria-label="Kirim surel ke {{ $orang['nama'] }}"
                                                            title="{{ $orang['email'] }}"
                                                            class="mt-0.5 shrink-0 text-[var(--ink-muted)] transition-colors hover:text-[#FF6600]"
                                                        >
                                                            <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                                                <path d="M3 4a2 2 0 0 0-2 2v1.161l8.441 4.221a1.25 1.25 0 0 0 1.118 0L19 7.162V6a2 2 0 0 0-2-2H3Z" />
                                                                <path d="m19 8.839-7.77 3.885a2.75 2.75 0 0 1-2.46 0L1 8.839V14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.839Z" />
                                                            </svg>
                                                        </a>
                                                    @endif
                                                </div>

                                                <span class="mt-2 inline-block w-fit rounded-sm bg-[#0082FF]/10 px-2.5 py-1 text-[10px] leading-snug font-bold tracking-wide text-[#0060BF] dark:text-[#7CC4FF]">
                                                    {{ $orang['jabatan'] }}
                                                </span>

                                                <span class="font-mono-num mt-2 block text-[10px] font-medium tracking-wide text-[var(--ink-muted)]">
                                                    @if ($orang['angkatan'])
                                                        Angkatan {{ $orang['angkatan'] }}
                                                    @else
                                                        Periode {{ $orang['periode'] }}
                                                    @endif
                                                </span>

                                                <button
                                                    type="button"
                                                    @click="profilTerpilih = {{ \Illuminate\Support\Js::from($orang) }}"
                                                    class="mt-3 inline-flex w-fit cursor-pointer items-center gap-2 text-[10px] font-bold tracking-wide text-[var(--ink-muted)] transition-all duration-300 group-hover:gap-3.5 hover:text-[var(--navy)] md:mt-4"
                                                >
                                                    <span>Lihat Profil</span>
                                                    <span aria-hidden="true">&rarr;</span>
                                                </button>
                                            </div>
                                        </article>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>

                    {{-- TAB PROGRAM (Grid 2 Kolom dengan Aksen Sudut L-Bracket Oranye seperti referensi) --}}
                    <div x-show="tabKonten === 'program'" x-cloak class="mt-10">
                        <div class="flex items-center gap-3">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-[#FF6600]" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                            </svg>
                            <h4 class="text-[10px] font-black tracking-[0.35em] text-[#FF6600] uppercase">
                                Program Kerja {{ $grup['nama'] }}
                            </h4>
                            <span aria-hidden="true" class="h-px flex-1 bg-[var(--line)]"></span>
                        </div>

                        @if ($grup['program'] === [])
                            <div class="mt-8 rounded-xl border border-dashed border-[var(--line)] p-8 text-center text-xs text-[var(--ink-muted)]">
                                Belum ada program kerja publik yang terhubung dengan {{ $grup['nama'] }}.
                            </div>
                        @else
                            <div class="mt-8 grid gap-6 sm:grid-cols-2">
                                @foreach ($grup['program'] as $itemProgram)
                                    <article class="group relative flex flex-col justify-between border border-[var(--line)] bg-[var(--surface)] p-6 transition-colors hover:border-[#FF6600]/60">
                                        {{-- Aksen Sudut L-Bracket Oranye di Kiri Atas --}}
                                        <span aria-hidden="true" class="pointer-events-none absolute -top-[1px] -left-[1px] h-5 w-5 border-t-2 border-l-2 border-[#FF6600]"></span>

                                        <div>
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="font-mono-num text-[10px] font-bold tracking-wider text-[#FF6600] uppercase">
                                                    {{ $itemProgram['periode'] }} &middot; {{ $itemProgram['kategori'] }}
                                                </span>
                                                <span class="rounded-sm bg-[var(--surface-muted)] px-2.5 py-0.5 text-[10px] font-bold text-[var(--navy)]">
                                                    {{ $itemProgram['status'] }}
                                                </span>
                                            </div>

                                            <h5 class="mt-3 text-lg font-extrabold tracking-tight text-[var(--navy)] transition-colors group-hover:text-[#FF6600]">
                                                {{ $itemProgram['judul'] }}
                                            </h5>

                                            <p class="mt-2 line-clamp-3 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                                                {{ $itemProgram['ringkasan'] }}
                                            </p>
                                        </div>

                                        <div class="mt-5 flex items-center justify-between border-t border-[var(--line)] pt-4">
                                            <a
                                                href="{{ route('program.index') }}"
                                                class="inline-flex items-center gap-2 text-xs font-bold text-[#C2410C] no-underline transition-colors hover:text-[#FF6600] dark:text-[#FF7A1F]"
                                            >
                                                <span>Jelajahi Program</span>
                                                <span aria-hidden="true">&rarr;</span>
                                            </a>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Modal Detail Profil Anggota (Split 2 Kolom seperti hmifunsri.com/profile) --}}
    <div
        x-show="profilTerpilih !== null"
        x-cloak
        x-transition.opacity.duration.200ms
        @click.self="profilTerpilih = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-profil-nama"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-xs sm:p-6"
    >
        <div
            x-show="profilTerpilih !== null"
            x-transition.scale.95.duration.200ms
            class="relative w-full max-w-3xl overflow-hidden rounded-lg border border-[var(--line)] bg-white shadow-2xl dark:bg-slate-900"
        >
            {{-- Tombol Tutup Kanan Atas --}}
            <button
                type="button"
                @click="profilTerpilih = null"
                aria-label="Tutup detail profil"
                class="absolute top-4 right-4 z-10 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-md border-2 border-[#FF6600]/70 bg-white/90 text-[var(--navy)] transition-colors hover:border-[#FF6600] hover:bg-[#FF6600]/10 dark:bg-slate-900/90"
            >
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>

            <div class="grid md:grid-cols-12" x-show="profilTerpilih">
                {{-- Kolom Kiri (~40%): Foto Potret Penuh --}}
                <div
                    :class="profilTerpilih?.foto
                        ? 'bg-slate-200 dark:bg-slate-800'
                        : (profilTerpilih?.pimpinan
                            ? 'bg-gradient-to-b from-[#0B1F3A] via-[#132E52] to-[#0B1F3A] text-white'
                            : 'bg-gradient-to-b from-[#E8EEF5] via-[#DCE6F2] to-[#CFDCEB] text-[#0B1F3A] dark:from-[#162945] dark:via-[#11223B] dark:to-[#0C1A2E] dark:text-sky-100')"
                    class="relative flex min-h-[260px] flex-col items-center justify-center overflow-hidden md:col-span-5 md:min-h-[400px]"
                >
                    <template x-if="profilTerpilih?.foto">
                        <img
                            :src="profilTerpilih.foto"
                            :alt="'Foto profil ' + (profilTerpilih?.nama ?? '')"
                            class="h-full w-full object-cover object-top"
                        >
                    </template>

                    <template x-if="!profilTerpilih?.foto">
                        <div aria-hidden="true" class="relative flex h-full w-full flex-col items-center justify-center p-6">
                            <svg class="h-32 w-32 opacity-25 sm:h-40 sm:w-40" viewBox="0 0 24 24" fill="currentColor">
                                <path fill-rule="evenodd" d="M12 3.75a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z" clip-rule="evenodd" />
                            </svg>
                            <span
                                class="font-mono-num -mt-4 border border-current/20 bg-black/20 px-4 py-1.5 text-lg font-extrabold tracking-[0.2em]"
                                x-text="profilTerpilih?.inisial"
                            ></span>
                            <span
                                class="font-mono-num absolute bottom-4 left-4 bg-black/20 px-2.5 py-1 text-[10px] font-bold tracking-[0.16em] uppercase"
                                x-text="'BIRO TI · ' + (profilTerpilih?.kode_divisi ?? '')"
                            ></span>
                        </div>
                    </template>
                </div>

                {{-- Kolom Kanan (~60%): Detail Identitas & Kontak Langsung --}}
                <div class="flex flex-col justify-center p-7 sm:p-10 md:col-span-7">
                    <div class="flex items-center gap-3 pr-10">
                        <span class="shrink-0 text-[10px] font-black tracking-[0.22em] text-[#FF6600] uppercase">
                            Direktori Pengurus
                        </span>
                        <span aria-hidden="true" class="h-px flex-1 bg-[var(--line)]"></span>
                    </div>

                    <h3
                        id="modal-profil-nama"
                        class="mt-2.5 pr-8 text-2xl font-black tracking-tight text-[var(--navy)] sm:text-3xl"
                        x-text="profilTerpilih?.nama"
                    ></h3>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-sm bg-[#FF6600]/12 px-3 py-1 text-[10px] font-black tracking-widest text-[#C2410C] uppercase dark:text-[#FF7A1F]"
                            x-text="profilTerpilih?.jabatan"
                        ></span>

                        <span
                            class="inline-flex items-center rounded-sm bg-slate-100 px-3 py-1 text-[10px] font-black tracking-widest text-slate-600 uppercase dark:bg-white/8 dark:text-slate-300"
                            x-text="profilTerpilih?.kode_divisi"
                        ></span>
                    </div>

                    <div class="mt-7 grid grid-cols-2 gap-6">
                        <div>
                            <p
                                class="text-[10px] font-bold tracking-[0.14em] text-[var(--ink-muted)] uppercase"
                                x-text="profilTerpilih?.angkatan ? 'Angkatan' : 'Periode'"
                            ></p>
                            <p
                                class="font-mono-num mt-1 text-sm font-extrabold text-[var(--navy)]"
                                x-text="profilTerpilih?.angkatan ? ('Angkatan ' + profilTerpilih.angkatan) : profilTerpilih?.periode"
                            ></p>
                        </div>

                        <div>
                            <p class="text-[10px] font-bold tracking-[0.14em] text-[var(--ink-muted)] uppercase">
                                Status
                            </p>
                            <p class="mt-1 inline-flex items-center gap-2 text-sm font-extrabold text-[var(--navy)]">
                                <span>Aktif</span>
                                <span aria-hidden="true" class="inline-block h-2 w-2 rounded-full bg-[#FF6600]"></span>
                            </p>
                        </div>
                    </div>

                    <div class="mt-7">
                        <p class="text-[10px] font-bold tracking-[0.14em] text-[var(--ink-muted)] uppercase">
                            Kontak Langsung
                        </p>

                        <div class="mt-2 divide-y divide-[var(--line)] border-t border-[var(--line)]">
                            <div class="flex items-center justify-between gap-3 py-3 text-sm">
                                <span class="flex min-w-0 items-center gap-3 text-[var(--navy)]">
                                    <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-[var(--ink-muted)]" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                                    </svg>
                                    <span class="truncate font-bold" x-text="(profilTerpilih?.divisi ?? '') + ' · ' + (profilTerpilih?.periode ?? '')"></span>
                                </span>
                                <span aria-hidden="true" class="font-mono-num shrink-0 text-[11px] font-semibold text-[var(--ink-muted)]" x-text="profilTerpilih?.kode_divisi"></span>
                            </div>

                            <a
                                x-show="profilTerpilih?.email"
                                :href="'mailto:' + (profilTerpilih?.email ?? '')"
                                class="group flex items-center justify-between gap-3 py-3 text-sm text-[var(--navy)] no-underline transition-colors hover:text-[#FF6600]"
                            >
                                <span class="flex min-w-0 items-center gap-3">
                                    <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-[var(--ink-muted)] transition-colors group-hover:text-[#FF6600]" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M3 4a2 2 0 0 0-2 2v1.161l8.441 4.221a1.25 1.25 0 0 0 1.118 0L19 7.162V6a2 2 0 0 0-2-2H3Z" />
                                        <path d="m19 8.839-7.77 3.885a2.75 2.75 0 0 1-2.46 0L1 8.839V14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.839Z" />
                                    </svg>
                                    <span class="truncate font-bold" x-text="profilTerpilih?.email"></span>
                                </span>
                                <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-[var(--ink-muted)] transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-[#FF6600]" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 0 0 1.06 0l7.22-7.22v5.69a.75.75 0 0 0 1.5 0v-7.5a.75.75 0 0 0-.75-.75h-7.5a.75.75 0 0 0 0 1.5h5.69l-7.22 7.22a.75.75 0 0 0 0 1.06Z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Buku Anggota Biro per Angkatan (Hardcover StPageFlip) --}}
    @include('beranda.partials.buku-angkatan')
</section>
