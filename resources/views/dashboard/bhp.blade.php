@extends('layouts.bhp')

@section('title', 'Dashboard BHP')

@section('content')
    <div class="space-y-6">
        @include('absensi._banner-wajib')
        @include('proker.partials.banner-antrean')

        {{-- Command Header Meja Kerja Badan Pengurus Harian --}}
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span @class([
                        'inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider ring-1 ring-inset',
                        'bg-[#FF6600]/25 text-orange-200 ring-orange-300/30' => $isBendahara,
                        'bg-[#0082FF]/25 text-sky-200 ring-sky-300/30' => ! $isBendahara,
                    ])>
                        Badan Pengurus Harian
                    </span>
                    <span class="text-xs font-semibold text-slate-200">
                        Sub-jabatan: {{ $isBendahara ? 'Bendahara' : ($isSekretaris ? 'Sekretaris' : $user->labelJabatan()) }}
                    </span>
                    @if ($user->periode_aktif)
                        <span class="font-mono-num text-xs text-slate-200">Periode {{ $user->periode_aktif }}</span>
                    @endif
                </div>
                <span class="font-mono-num text-xs font-medium text-sky-200">
                    {{ now()->format('d M Y') }}
                </span>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:p-6 lg:flex-row lg:items-center">
                <div class="min-w-0 space-y-1">
                    <h1 class="text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Selamat datang, {{ $user->name }}
                    </h1>
                    <p class="max-w-2xl text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        {{ $isBendahara
                            ? 'Verifikasi rencana anggaran proker & realisasi LPJ, pantau jadwal agenda, serta kehadiran kegiatan organisasi.'
                            : 'Kelola sesi presensi & validasi Wi-Fi kampus, verifikasi kelengkapan proker/LPJ, serta publikasi pengumuman biro.' }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-9 items-center rounded-lg bg-[#0082FF] px-3.5 text-xs font-semibold text-white no-underline shadow-2xs transition-colors hover:bg-[#006AD1] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        {{ $isSekretaris ? 'Kelola Presensi' : 'Halaman Presensi' }}
                    </a>
                    <a
                        href="{{ route('proker.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Proker &amp; LPJ
                    </a>
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Kalender Agenda
                    </a>
                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Anggota &amp; Divisi
                    </a>
                    <a
                        href="{{ route('pengumuman.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Pengumuman
                    </a>
                </div>
            </div>
        </header>

        {{-- 4 Kartu Metrik Administrasi BHP --}}
        <section aria-label="Ringkasan administrasi BHP" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#0082FF] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Pengurus &amp; Anggota</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $totalAnggota }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Personel aktif lintas divisi</p>
            </a>

            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#FF6600] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#FF6600] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Divisi Terdaftar</p>
                    <span class="text-xs font-semibold text-[#C2410C]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $totalDivisi }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Unit divisi aktif biro</p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                @class([
                    'group block rounded-xl border border-[var(--line)] border-l-4 bg-white p-4 no-underline shadow-2xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]',
                    'border-l-emerald-500 hover:border-emerald-500' => ($sesiAktifCount ?? 0) > 0,
                    'border-l-slate-300 hover:border-[#0082FF]' => ($sesiAktifCount ?? 0) === 0,
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Sesi Presensi Aktif</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $sesiAktifCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">
                    {{ $isSekretaris ? 'Kelola sesi & Wi-Fi kampus' : 'Pantau rekap kehadiran' }}
                </p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#0B1F3A] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Kehadiran Saya</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $riwayatHadirCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Total sesi berstatus hadir</p>
            </a>
        </section>

        @include('agenda.kalender-dashboard')

        {{-- Pengumuman Terbaru & Struktur Divisi --}}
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
