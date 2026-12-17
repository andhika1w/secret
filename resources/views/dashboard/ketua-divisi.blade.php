@extends('layouts.ketua-divisi')

@section('title', 'Dashboard Ketua Divisi')

@section('content')
    <div class="space-y-6">
        @include('absensi._banner-wajib')
        @include('proker.partials.banner-antrean')

        {{-- Executive Navy Hero Divisi --}}
        <section class="relative overflow-hidden rounded-2xl bg-[#0B1F3A] p-6 text-white shadow-[0_18px_40px_-20px_rgba(11,31,58,0.6)] sm:p-7">
            <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 h-56 w-56 rounded-full bg-[#0082FF]/25 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/3 h-48 w-48 rounded-full bg-[#FF6600]/20 blur-3xl"></div>

            <div class="relative flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#0082FF]/25 px-3 py-1 text-[11px] font-bold tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/25">
                            DIVISI {{ strtoupper($user->divisi?->kode ?? 'UMUM') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FF6600]/25 px-3 py-1 text-xs font-semibold text-orange-200 ring-1 ring-inset ring-orange-300/25">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                            Isolasi Per Divisi Aktif
                        </span>
                        <span class="font-mono-num text-xs text-slate-300">
                            &bull; {{ now()->format('d M Y') }}
                        </span>
                    </div>

                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Halo, {{ $user->name }}
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-300">
                        {{ $user->divisi?->deskripsi ?? 'Kelola jadwal rapat divisi, pantau kehadiran, dan koordinasikan seluruh anggota divisi Anda.' }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white no-underline shadow-sm transition-colors duration-200 hover:bg-[#006AD1]"
                    >
                        + Tambah Agenda
                    </a>
                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Daftar Anggota
                    </a>
                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Presensi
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
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Anggota Divisi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0082FF]/10 text-[#0060BF]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $anggotaDivisi }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Personel divisi {{ $user->divisi?->nama ?? '-' }}</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('agenda.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Agenda Mendatang</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FF6600]/12 text-[#C2410C]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $agendaMendatangCount ?? 0 }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Jadwal biro &amp; divisi</span>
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
                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $riwayatHadirCount ?? 0 }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Rekap &amp; absensi divisi</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('pengumuman.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Pengumuman Aktif</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0082FF]/10 text-[#0060BF]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M13.92 3.845a1.936 1.936 0 0 1 3.46 1.19v9.93a1.936 1.936 0 0 1-3.46 1.19L10.95 12.5H7.25A3.25 3.25 0 0 1 4 9.25v-.5A3.25 3.25 0 0 1 7.25 5.5h3.7l2.97-1.655ZM6 14v1.75a1.75 1.75 0 1 0 3.5 0V14H6Z" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $pengumumanAktifCount ?? 0 }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Publikasi yang terlihat</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>
        </section>

        @include('agenda.kalender-dashboard')

        {{-- Bottom Asymmetric Bento Grid: Daftar Anggota Divisi + Pengumuman Terbaru --}}
        <section class="grid gap-5 sm:gap-6 xl:grid-cols-12">
            <div class="min-w-0 rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm sm:p-6 xl:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                    <div>
                        <h2 class="text-base font-bold text-[var(--ink)]">Anggota Divisi {{ $user->divisi?->nama ?? '' }}</h2>
                        <p class="text-xs text-[var(--ink-muted)]">Hanya menampilkan personel yang terdaftar pada divisi Anda.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono-num rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-xs font-semibold text-[#0060BF]">
                            {{ $anggotaDivisi }} orang
                        </span>
                        <a href="{{ route('anggota-divisi.index') }}" class="text-xs font-semibold text-[#0060BF] no-underline hover:underline">
                            Detail &rarr;
                        </a>
                    </div>
                </div>

                @if ($daftarAnggotaDivisi->isEmpty())
                    <p class="py-10 text-center text-sm text-[var(--ink-muted)]">
                        Belum ada anggota terdaftar pada divisi ini.
                    </p>
                @else
                    <div class="mt-3 divide-y divide-[var(--line)]">
                        @foreach ($daftarAnggotaDivisi as $anggota)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--surface-muted)] text-xs font-bold text-[var(--navy)]">
                                        {{ strtoupper(mb_substr($anggota->name, 0, 2)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-[var(--ink)]">{{ $anggota->name }}</p>
                                        <p class="font-mono-num text-xs text-[var(--ink-muted)]">NIM: {{ $anggota->nim ?? '-' }}</p>
                                    </div>
                                </div>
                                <span @class([
                                    'shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-[#FF6600]/12 text-[#C2410C]' => $anggota->peran === \App\Enums\Peran::KetuaDivisi,
                                    'bg-[#0082FF]/10 text-[#0060BF]' => $anggota->peran !== \App\Enums\Peran::KetuaDivisi,
                                ])>
                                    {{ $anggota->labelJabatan() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="min-w-0 xl:col-span-5">
                @include('dashboard.partials.pengumuman-terbaru')
            </div>
        </section>
    </div>
@endsection
