@extends('layouts.bhp')

@section('title', 'Dashboard BHP')

@section('content')
    <div class="space-y-6">
        @include('absensi._banner-wajib')
        @include('proker.partials.banner-antrean')

        {{-- Executive Navy Hero & Pintasan Cepat --}}
        <section class="relative overflow-hidden rounded-2xl bg-[#0B1F3A] p-6 text-white shadow-[0_18px_40px_-20px_rgba(11,31,58,0.6)] sm:p-7">
            <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 h-56 w-56 rounded-full bg-[#0082FF]/25 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/3 h-48 w-48 rounded-full bg-[#FF6600]/20 blur-3xl"></div>

            <div class="relative flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span @class([
                            'inline-flex items-center rounded-full px-3 py-1 text-[11px] font-bold tracking-wider ring-1 ring-inset',
                            'bg-[#FF6600]/25 text-orange-200 ring-orange-300/25' => $isBendahara,
                            'bg-[#0082FF]/25 text-sky-200 ring-sky-300/25' => ! $isBendahara,
                        ])>
                            BADAN PENGURUS HARIAN &middot; {{ strtoupper($user->labelJabatan()) }}
                        </span>
                        <span class="font-mono-num text-xs text-slate-300">
                            &bull; {{ now()->format('d M Y') }}
                        </span>
                    </div>

                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Selamat datang, {{ $user->name }}
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-300">
                        {{ $isBendahara
                            ? 'Pantau jadwal agenda, informasi resmi biro, struktur keanggotaan divisi, dan kehadiran kegiatan organisasi.'
                            : 'Kelola sesi presensi, validasi Wi-Fi kampus, pantau jadwal agenda, serta publikasi pengumuman biro.' }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white no-underline shadow-sm transition-colors duration-200 hover:bg-[#006AD1]"
                    >
                        {{ $isSekretaris ? 'Kelola Presensi' : 'Halaman Presensi' }}
                    </a>
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Kalender Agenda
                    </a>
                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Anggota &amp; Divisi
                    </a>
                    <a
                        href="{{ route('pengumuman.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Pengumuman
                    </a>
                </div>
            </div>
        </section>

        {{-- 4-Column Bento KPI Strip --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Pengurus &amp; Anggota</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0082FF]/10 text-[#0060BF]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $totalAnggota }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Personel aktif lintas divisi</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Divisi Terdaftar</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FF6600]/12 text-[#C2410C]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M2 4.25A2.25 2.25 0 0 1 4.25 2h3.5A2.25 2.25 0 0 1 10 4.25v3.5A2.25 2.25 0 0 1 7.75 10h-3.5A2.25 2.25 0 0 1 2 7.75v-3.5Zm10 0A2.25 2.25 0 0 1 14.25 2h1.5A2.25 2.25 0 0 1 18 4.25v3.5A2.25 2.25 0 0 1 15.75 10h-1.5A2.25 2.25 0 0 1 12 7.75v-3.5ZM2 14.25A2.25 2.25 0 0 1 4.25 12h1.5A2.25 2.25 0 0 1 8 14.25v1.5A2.25 2.25 0 0 1 5.75 18h-1.5A2.25 2.25 0 0 1 2 15.75v-1.5Zm10 0A2.25 2.25 0 0 1 14.25 12h1.5A2.25 2.25 0 0 1 18 14.25v1.5A2.25 2.25 0 0 1 15.75 18h-1.5A2.25 2.25 0 0 1 12 15.75v-1.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $totalDivisi }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Unit divisi aktif biro</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Sesi Presensi Aktif</p>
                    <span @class([
                        'flex h-9 w-9 items-center justify-center rounded-xl',
                        'bg-emerald-100 text-emerald-700' => ($sesiAktifCount ?? 0) > 0,
                        'bg-slate-100 text-slate-600' => ($sesiAktifCount ?? 0) === 0,
                    ])>
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $sesiAktifCount ?? 0 }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>{{ $isSekretaris ? 'Kelola sesi & Wi-Fi kampus' : 'Pantau rekap kehadiran' }}</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Kehadiran Saya</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $riwayatHadirCount ?? 0 }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Total sesi berstatus hadir</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>
        </section>

        @include('agenda.kalender-dashboard')

        {{-- Bottom Asymmetric Bento Grid --}}
        <section class="grid gap-5 sm:gap-6 xl:grid-cols-12">
            <div class="min-w-0 xl:col-span-7">
                @include('dashboard.partials.pengumuman-terbaru')
            </div>
            <div class="min-w-0 xl:col-span-5">
                @include('dashboard.partials.ringkasan-divisi')
            </div>
        </section>
    </div>
@endsection
