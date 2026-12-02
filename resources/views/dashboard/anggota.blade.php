@extends('layouts.anggota')

@section('title', 'Dashboard Anggota')

@section('content')
    <div class="space-y-6">
        @include('absensi._banner-wajib')

        {{-- Executive Navy Hero Portal Anggota --}}
        <section class="relative overflow-hidden rounded-2xl bg-[#0B1F3A] p-6 text-white shadow-[0_18px_40px_-20px_rgba(11,31,58,0.6)] sm:p-7">
            <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 h-56 w-56 rounded-full bg-[#0082FF]/25 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/3 h-48 w-48 rounded-full bg-[#FF6600]/20 blur-3xl"></div>

            <div class="relative flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#0082FF]/25 px-3 py-1 text-[11px] font-bold tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/25">
                            PORTAL ANGGOTA
                        </span>
                        <span class="rounded-full bg-white/10 px-2.5 py-1 text-xs font-semibold text-slate-200">
                            {{ $user->divisi ? 'Divisi '.$user->divisi->nama : 'Anggota Biro' }}
                        </span>
                        <span class="font-mono-num rounded-full bg-[#FF6600]/25 px-2.5 py-1 text-xs font-semibold text-orange-200 ring-1 ring-inset ring-orange-300/25">
                            NIM: {{ $user->nim ?? '-' }}
                        </span>
                    </div>

                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Selamat datang, {{ $user->name }}
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-300">
                        Pantau jadwal kalender kegiatan, pengumuman divisi, dan catatan presensi kehadiran Anda di sini.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white no-underline shadow-sm transition-colors duration-200 hover:bg-[#006AD1]"
                    >
                        Isi Presensi
                    </a>
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Kalender Agenda
                    </a>
                    <a
                        href="{{ route('pengumuman.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Pengumuman
                    </a>
                    <a
                        href="{{ route('profil.edit') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Profil &amp; Sandi
                    </a>
                </div>
            </div>
        </section>

        {{-- Pengingat Lengkapi Profil (Muncul jika no_hp atau alamat masih kosong) --}}
        @if ($profilBelumLengkap ?? false)
            <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#0082FF]/30 bg-[#0082FF]/[0.06] px-5 py-4 shadow-sm">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#0082FF] text-white">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-5.5-2.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM10 12a5.99 5.99 0 0 0-4.793 2.39A6.483 6.483 0 0 0 10 16.5a6.483 6.483 0 0 0 4.793-2.11A5.99 5.99 0 0 0 10 12Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-[var(--ink)]">Data Kontak Profil Anda Belum Lengkap</p>
                        <p class="text-xs text-[var(--ink-muted)]">
                            Lengkapi nomor HP aktif dan alamat domisili Anda untuk mempermudah koordinasi divisi.
                        </p>
                    </div>
                </div>
                <a
                    href="{{ route('profil.edit') }}"
                    class="inline-flex h-9 shrink-0 cursor-pointer items-center rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-[#006AD1]"
                >
                    Lengkapi Profil &rarr;
                </a>
            </section>
        @endif

        {{-- 4-Column Bento KPI Strip --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a
                href="{{ route('profil.edit') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Divisi &amp; Angkatan</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0082FF]/10 text-[#0060BF]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-5.5-2.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM10 12a5.99 5.99 0 0 0-4.793 2.39A6.483 6.483 0 0 0 10 16.5a6.483 6.483 0 0 0 4.793-2.11A5.99 5.99 0 0 0 10 12Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 truncate text-xl font-bold text-[var(--ink)]">{{ $user->divisi?->nama ?? 'Belum ditetapkan' }}</p>
                <p class="font-mono-num mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>{{ $user->tahunAngkatan() ? 'Angkatan '.$user->tahunAngkatan() : 'Profil anggota' }}</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Kehadiran Tercatat</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $riwayatHadirCount ?? 0 }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Sesi presensi berstatus hadir</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('agenda.index', ['hanya_ditunjuk' => '1']) }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#FF6600]/60 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Ditunjuk di Agenda</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FF6600]/12 text-[#C2410C]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[#C2410C]">{{ $agendaDitunjukCount ?? 0 }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Agenda mendatang men-tag Anda</span>
                    <span class="font-semibold text-[#C2410C] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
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
                    <span>Informasi resmi terbaru</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>
        </section>

        @include('agenda.kalender-dashboard')

        @include('dashboard.partials.pengumuman-terbaru')
    </div>
@endsection
