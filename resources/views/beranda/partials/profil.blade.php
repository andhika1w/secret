@php
    $grupProfil = collect([
        [
            'kunci' => 'inti',
            'kode' => 'INTI',
            'nama' => 'Inti',
            'judul_panel' => 'Pengurus Inti & Pembina Biro',
            'deskripsi' => 'Badan Pengurus Harian dan pembina yang memimpin arah kebijakan serta tata kelola operasional Biro TI.',
            'anggota' => $pengurusInti->map(static fn (\App\Models\User $u): array => [
                'nama' => $u->name,
                'email' => $u->email,
                'foto' => $u->urlFotoProfil(),
                'inisial' => strtoupper(mb_substr($u->name, 0, 2)),
                'jabatan' => $u->labelJabatan(),
                'divisi' => 'Pengurus Inti',
                'kode_divisi' => 'INTI',
                'angkatan' => $u->tahunAngkatan(),
                'periode' => $u->periode_aktif ?: '2026/2027',
                'pimpinan' => true,
            ])->values()->all(),
        ],
    ])->merge(
        $daftarDivisiProfil->map(static fn (\App\Models\Divisi $divisi): array => [
            'kunci' => 'divisi-'.$divisi->id,
            'kode' => strtoupper($divisi->kode),
            'nama' => $divisi->nama,
            'judul_panel' => 'Divisi '.$divisi->nama,
            'deskripsi' => $divisi->deskripsi ?: 'Unit kerja fungsional Divisi '.$divisi->nama.' Biro TI.',
            'anggota' => $divisi->users->map(static fn (\App\Models\User $u): array => [
                'nama' => $u->name,
                'email' => $u->email,
                'foto' => $u->urlFotoProfil(),
                'inisial' => strtoupper(mb_substr($u->name, 0, 2)),
                'jabatan' => $u->labelJabatan(),
                'divisi' => 'Divisi '.$divisi->nama,
                'kode_divisi' => strtoupper($divisi->kode),
                'angkatan' => $u->tahunAngkatan(),
                'periode' => $u->periode_aktif ?: '2026/2027',
                'pimpinan' => $u->peran === \App\Enums\Peran::KetuaDivisi,
            ])->values()->all(),
        ])
    )->values();
@endphp

<section
    id="profil"
    aria-labelledby="judul-profil"
    x-data="{
        tabAktif: 'inti',
        profilTerpilih: null
    }"
    @keydown.escape.window="profilTerpilih = null"
    class="relative scroll-mt-24 space-y-8"
>
    <x-section-heading
        badge="Struktur Organisasi"
        badge-variant="oranye"
        accent-word="Profil"
        title="Pengurus &amp; Divisi"
        heading-id="judul-profil"
        description="Kenali jajaran pengurus inti dan seluruh anggota aktif pada setiap divisi Biro TI periode berjalan."
    />

    <div class="overflow-hidden rounded-3xl border border-[var(--line)] bg-white shadow-sm dark:bg-[var(--surface)]">
        <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>

        {{-- Tab Horizontal untuk Layar Mobile / Tablet --}}
        <div role="tablist" aria-label="Pilih divisi pengurus" class="flex gap-2 overflow-x-auto border-b border-[var(--line)] bg-[var(--bg)]/60 p-3 lg:hidden">
            @foreach ($grupProfil as $grup)
                <button
                    type="button"
                    role="tab"
                    @click="tabAktif = '{{ $grup['kunci'] }}'"
                    :aria-selected="(tabAktif === '{{ $grup['kunci'] }}').toString()"
                    :class="tabAktif === '{{ $grup['kunci'] }}'
                        ? 'bg-[#FF6600]/12 text-[#C2410C] ring-1 ring-[#FF6600]/30 dark:text-[#FDBA74]'
                        : 'bg-white text-[var(--ink-muted)] hover:text-[var(--ink)] dark:bg-[var(--surface)]'"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-bold transition-colors"
                >
                    <span>{{ $grup['nama'] }}</span>
                    <span class="font-mono-num rounded-full bg-black/5 px-1.5 py-0.5 text-[10px] dark:bg-white/10">
                        {{ count($grup['anggota']) }}
                    </span>
                </button>
            @endforeach
        </div>

        <div class="lg:grid lg:grid-cols-12">
            {{-- Sidebar Kiri Pilihan Divisi (Desktop, seperti referensi gambar) --}}
            <aside aria-label="Daftar divisi Biro TI" class="hidden border-r border-[var(--line)] bg-[var(--bg)]/50 p-4 lg:col-span-3 lg:block">
                <div role="tablist" aria-orientation="vertical" class="space-y-1.5">
                    @foreach ($grupProfil as $grup)
                        <button
                            type="button"
                            role="tab"
                            @click="tabAktif = '{{ $grup['kunci'] }}'"
                            :aria-selected="(tabAktif === '{{ $grup['kunci'] }}').toString()"
                            :class="tabAktif === '{{ $grup['kunci'] }}'
                                ? 'bg-[#FF6600]/12 text-[#C2410C] ring-1 ring-[#FF6600]/25 dark:text-[#FDBA74]'
                                : 'text-[var(--ink-muted)] hover:bg-white/80 hover:text-[var(--ink)] dark:hover:bg-[var(--surface)]'"
                            class="flex w-full cursor-pointer items-center justify-between gap-2.5 rounded-xl px-3 py-2.5 text-left text-xs font-bold transition-colors"
                        >
                            <span class="flex min-w-0 items-center gap-3">
                                <span
                                    :class="tabAktif === '{{ $grup['kunci'] }}'
                                        ? 'bg-white text-[#FF6600] shadow-xs dark:bg-[var(--surface)]'
                                        : 'bg-[var(--surface-muted)] text-[var(--navy)]'"
                                    class="font-mono-num flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[10px] font-extrabold transition-colors"
                                >
                                    {{ mb_substr($grup['kode'], 0, 3) }}
                                </span>
                                <span class="truncate">{{ $grup['nama'] }}</span>
                            </span>

                            <span class="flex shrink-0 items-center gap-1.5">
                                <span class="font-mono-num text-[10px] opacity-75">{{ count($grup['anggota']) }}</span>
                                <svg
                                    x-show="tabAktif === '{{ $grup['kunci'] }}'"
                                    x-cloak
                                    aria-hidden="true"
                                    class="h-3.5 w-3.5 text-[#FF6600]"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                >
                                    <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                        </button>
                    @endforeach
                </div>
            </aside>

            {{-- Panel Kanan: Direktori Anggota per Divisi --}}
            <div class="p-6 sm:p-8 lg:col-span-9">
                @foreach ($grupProfil as $grup)
                    <div
                        role="tabpanel"
                        x-show="tabAktif === '{{ $grup['kunci'] }}'"
                        @if ($grup['kunci'] !== 'inti') x-cloak @endif
                    >
                        {{-- Eyebrow Registry Header (seperti "BPH Core Registry" pada referensi) --}}
                        <div class="flex items-center gap-3">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-[#FF6600]/12 text-[#FF6600]">
                                <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                                </svg>
                            </span>
                            <h3 class="text-xs font-extrabold uppercase tracking-[0.14em] text-[#C2410C] dark:text-[#FDBA74]">
                                {{ $grup['judul_panel'] }}
                            </h3>
                            <span aria-hidden="true" class="h-px flex-1 bg-[var(--line)]"></span>
                            <span class="font-mono-num text-[11px] font-semibold text-[var(--ink-muted)]">
                                {{ count($grup['anggota']) }} orang
                            </span>
                        </div>

                        <p class="mt-2 text-xs leading-relaxed text-[var(--ink-muted)]">
                            {{ $grup['deskripsi'] }}
                        </p>

                        @if ($grup['anggota'] === [])
                            <div class="mt-6 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--bg)]/50 p-8 text-center text-xs text-[var(--ink-muted)]">
                                Belum ada data anggota aktif yang terdaftar pada kelompok ini.
                            </div>
                        @else
                            <div class="mt-7 grid gap-x-6 gap-y-8 sm:grid-cols-2 xl:grid-cols-3">
                                @foreach ($grup['anggota'] as $orang)
                                    <article @class([
                                        'group relative flex items-start gap-3.5 border-l-2 pl-3.5 transition-colors',
                                        'border-[#FF6600]/65 hover:border-[#FF6600]' => $orang['pimpinan'],
                                        'border-[#0082FF]/45 hover:border-[#0082FF]' => ! $orang['pimpinan'],
                                    ])>
                                        {{-- Frame Potret Vertikal (foto asli atau fallback inisial) --}}
                                        @if ($orang['foto'])
                                            <div class="relative h-24 w-20 shrink-0 overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--surface-muted)] shadow-xs">
                                                <img
                                                    src="{{ $orang['foto'] }}"
                                                    alt="Foto {{ $orang['nama'] }}"
                                                    width="80"
                                                    height="96"
                                                    loading="lazy"
                                                    class="h-full w-full object-cover object-top transition-transform duration-300 group-hover:scale-105"
                                                >
                                            </div>
                                        @else
                                            <div
                                                aria-hidden="true"
                                                @class([
                                                    'relative flex h-24 w-20 shrink-0 flex-col items-center justify-center overflow-hidden rounded-xl border border-[var(--line)] shadow-xs',
                                                    'bg-gradient-to-b from-[#0B1F3A] to-[#16335B] text-white' => $orang['pimpinan'],
                                                    'bg-gradient-to-b from-[#E6F2FF] to-[#D4E6FA] text-[#0B1F3A] dark:from-[#162945] dark:to-[#0F1E34] dark:text-sky-100' => ! $orang['pimpinan'],
                                                ])
                                            >
                                                <svg class="h-9 w-9 opacity-30" viewBox="0 0 24 24" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M12 3.75a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z" clip-rule="evenodd" />
                                                </svg>
                                                <span class="font-mono-num absolute bottom-1.5 rounded-md bg-black/20 px-1.5 py-0.5 text-[10px] font-bold tracking-wider backdrop-blur-xs">
                                                    {{ $orang['inisial'] }}
                                                </span>
                                            </div>
                                        @endif

                                        {{-- Detail Identitas Anggota --}}
                                        <div class="flex min-w-0 flex-1 flex-col">
                                            <div class="flex items-start justify-between gap-1.5">
                                                <h4 class="text-sm font-extrabold leading-snug text-[var(--navy)]">
                                                    {{ $orang['nama'] }}
                                                </h4>
                                                <span
                                                    aria-hidden="true"
                                                    class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-md border border-[var(--line)] text-[var(--ink-muted)]"
                                                >
                                                    <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-5.5-2.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM10 12a5.99 5.99 0 0 0-4.793 2.39A6.483 6.483 0 0 0 10 16.5a6.483 6.483 0 0 0 4.793-2.11A5.99 5.99 0 0 0 10 12Z" clip-rule="evenodd" />
                                                    </svg>
                                                </span>
                                            </div>

                                            <span @class([
                                                'mt-2 inline-block w-fit rounded-lg px-2.5 py-1 text-[11px] font-bold leading-snug',
                                                'bg-[#FF6600]/12 text-[#C2410C] dark:text-[#FDBA74]' => $orang['pimpinan'],
                                                'bg-[#0082FF]/10 text-[#0060BF] dark:text-[#7CC4FF]' => ! $orang['pimpinan'],
                                            ])>
                                                {{ $orang['jabatan'] }}
                                            </span>

                                            <p class="font-mono-num mt-2 text-[11px] text-[var(--ink-muted)]">
                                                @if ($orang['angkatan'])
                                                    Angkatan {{ $orang['angkatan'] }}
                                                @else
                                                    Periode {{ $orang['periode'] }}
                                                @endif
                                            </p>

                                            <button
                                                type="button"
                                                @click="profilTerpilih = {{ \Illuminate\Support\Js::from($orang) }}"
                                                class="mt-2.5 w-fit cursor-pointer text-xs font-bold text-[var(--navy)] transition-colors hover:text-[#0082FF] hover:underline"
                                            >
                                                Lihat Profil
                                            </button>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Modal Detail Profil Anggota (Split 2 Kolom seperti Referensi) --}}
    <div
        x-show="profilTerpilih !== null"
        x-cloak
        x-transition.opacity.duration.200ms
        @click.self="profilTerpilih = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-profil-nama"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs sm:p-6"
    >
        <div
            x-show="profilTerpilih !== null"
            x-transition.scale.95.duration.200ms
            class="relative w-full max-w-3xl overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl dark:bg-[var(--surface)]"
        >
            {{-- Tombol Tutup Kanan Atas (Kotak berbingkai aksen oranye seperti referensi) --}}
            <button
                type="button"
                @click="profilTerpilih = null"
                aria-label="Tutup detail profil"
                class="absolute right-4 top-4 z-10 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border-2 border-[#FF6600]/65 bg-white/90 text-[var(--navy)] transition-colors hover:border-[#FF6600] hover:bg-[#FF6600]/10 dark:bg-[var(--surface)]/90"
            >
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>

            <div class="grid md:grid-cols-12" x-show="profilTerpilih">
                {{-- Kolom Kiri: Panel Potret Penuh (Foto Asli atau Fallback Inisial) --}}
                <div
                    :class="profilTerpilih?.foto
                        ? 'bg-slate-200 dark:bg-slate-800'
                        : (profilTerpilih?.pimpinan
                            ? 'bg-gradient-to-b from-[#0B1F3A] via-[#132E52] to-[#0B1F3A] text-white'
                            : 'bg-gradient-to-b from-[#E8EEF5] via-[#DCE6F2] to-[#CFDCEB] text-[#0B1F3A] dark:from-[#162945] dark:via-[#11223B] dark:to-[#0C1A2E] dark:text-sky-100')"
                    class="relative flex min-h-[260px] flex-col items-center justify-center overflow-hidden md:col-span-5 md:min-h-[410px]"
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
                            <div
                                class="pointer-events-none absolute inset-0 opacity-20"
                                style="background-image: radial-gradient(currentColor 1px, transparent 1px); background-size: 18px 18px;"
                            ></div>

                            <div class="relative flex flex-col items-center">
                                <svg class="h-32 w-32 opacity-30 sm:h-40 sm:w-40" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd" d="M12 3.75a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z" clip-rule="evenodd" />
                                </svg>
                                <span
                                    class="font-mono-num -mt-4 rounded-xl border border-current/20 bg-black/20 px-4 py-1.5 text-lg font-extrabold tracking-[0.2em] backdrop-blur-xs"
                                    x-text="profilTerpilih?.inisial"
                                ></span>
                            </div>

                            <span
                                class="font-mono-num absolute bottom-4 left-4 rounded-md bg-black/20 px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.16em] backdrop-blur-xs"
                                x-text="'BIRO TI · ' + (profilTerpilih?.kode_divisi ?? '')"
                            ></span>
                        </div>
                    </template>
                </div>

                {{-- Kolom Kanan: Detail Identitas, Status, dan Kontak Langsung --}}
                <div class="flex flex-col justify-center p-7 sm:p-10 md:col-span-7">
                    {{-- Eyebrow Direktori + Garis Horizontal --}}
                    <div class="flex items-center gap-3 pr-10">
                        <span class="shrink-0 text-[11px] font-extrabold uppercase tracking-[0.18em] text-[#FF6600]">
                            Direktori Pengurus
                        </span>
                        <span aria-hidden="true" class="h-px flex-1 bg-[var(--line)]"></span>
                    </div>

                    {{-- Nama Lengkap --}}
                    <h3
                        id="modal-profil-nama"
                        class="mt-2.5 pr-8 text-2xl font-extrabold tracking-tight text-[var(--navy)] sm:text-3xl"
                        x-text="profilTerpilih?.nama"
                    ></h3>

                    {{-- Dua Lencana Sejajar: Jabatan & Kode Divisi --}}
                    <div class="mt-4 flex flex-wrap items-center gap-2.5">
                        <span
                            :class="profilTerpilih?.pimpinan
                                ? 'bg-[#FF6600]/12 text-[#C2410C] dark:text-[#FDBA74]'
                                : 'bg-[#0082FF]/10 text-[#0060BF] dark:text-[#7CC4FF]'"
                            class="inline-flex items-center rounded-md px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-[0.08em]"
                            x-text="profilTerpilih?.jabatan"
                        ></span>

                        <span
                            class="inline-flex items-center rounded-md bg-[var(--surface-muted)] px-3 py-1.5 text-[11px] font-extrabold uppercase tracking-[0.08em] text-[var(--navy)]"
                            x-text="profilTerpilih?.kode_divisi"
                        ></span>
                    </div>

                    {{-- Metadata 2 Kolom: Angkatan/Periode & Status --}}
                    <div class="mt-7 grid grid-cols-2 gap-6">
                        <div>
                            <p
                                class="text-[11px] font-bold uppercase tracking-[0.12em] text-[var(--ink-muted)]"
                                x-text="profilTerpilih?.angkatan ? 'Angkatan' : 'Periode'"
                            ></p>
                            <p
                                class="font-mono-num mt-1 text-sm font-extrabold text-[var(--navy)]"
                                x-text="profilTerpilih?.angkatan ? ('Angkatan ' + profilTerpilih.angkatan) : profilTerpilih?.periode"
                            ></p>
                        </div>

                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[var(--ink-muted)]">
                                Status
                            </p>
                            <p class="mt-1 inline-flex items-center gap-2 text-sm font-extrabold text-[var(--navy)]">
                                <span>Aktif</span>
                                <span aria-hidden="true" class="inline-block h-2 w-2 rounded-full bg-[#FF6600]"></span>
                            </p>
                        </div>
                    </div>

                    {{-- Kontak Langsung & Unit Kerja --}}
                    <div class="mt-7">
                        <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-[var(--ink-muted)]">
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
                                class="group flex items-center justify-between gap-3 py-3 text-sm text-[var(--navy)] no-underline transition-colors hover:text-[#0082FF]"
                            >
                                <span class="flex min-w-0 items-center gap-3">
                                    <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-[var(--ink-muted)] transition-colors group-hover:text-[#0082FF]" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M3 4a2 2 0 0 0-2 2v1.161l8.441 4.221a1.25 1.25 0 0 0 1.118 0L19 7.162V6a2 2 0 0 0-2-2H3Z" />
                                        <path d="m19 8.839-7.77 3.885a2.75 2.75 0 0 1-2.46 0L1 8.839V14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.839Z" />
                                    </svg>
                                    <span class="truncate font-bold" x-text="profilTerpilih?.email"></span>
                                </span>
                                <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-[var(--ink-muted)] transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-[#0082FF]" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.22 14.78a.75.75 0 0 0 1.06 0l7.22-7.22v5.69a.75.75 0 0 0 1.5 0v-7.5a.75.75 0 0 0-.75-.75h-7.5a.75.75 0 0 0 0 1.5h5.69l-7.22 7.22a.75.75 0 0 0 0 1.06Z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
