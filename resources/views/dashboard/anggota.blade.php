@extends('layouts.anggota')

@section('title', 'Dashboard Anggota')

@section('content')
    @php
        $fotoAnggota = $user->urlFotoProfil();
    @endphp

    <div class="space-y-6">
        @include('absensi._banner-wajib')

        {{-- Kartu Identitas & Command Header Portal Anggota --}}
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-md bg-[#0082FF]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/30">
                        Portal Anggota
                    </span>
                    <span class="text-xs font-semibold text-slate-200">
                        {{ $user->divisi ? 'Divisi '.$user->divisi->nama : 'Anggota Biro' }}
                    </span>
                </div>
                <span class="font-mono-num rounded-md bg-[#FF6600]/25 px-2 py-0.5 text-[11px] font-semibold text-orange-200 ring-1 ring-inset ring-orange-300/30">
                    NIM: {{ $user->nim ?? '-' }}
                </span>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:p-6 lg:flex-row lg:items-center">
                <div class="flex min-w-0 items-center gap-3.5">
                    @if ($fotoAnggota)
                        <img
                            src="{{ $fotoAnggota }}"
                            alt="Foto {{ $user->name }}"
                            width="48"
                            height="48"
                            class="h-12 w-12 shrink-0 rounded-full border border-[var(--line)] object-cover"
                        >
                    @else
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-[var(--line)] bg-[var(--surface-muted)] text-sm font-bold text-[var(--navy)]">
                            {{ strtoupper(mb_substr($user->name, 0, 2)) }}
                        </span>
                    @endif

                    <div class="min-w-0 space-y-0.5">
                        <h1 class="truncate text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                            Selamat datang, {{ $user->name }}
                        </h1>
                        <p class="max-w-2xl text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                            Pantau jadwal kegiatan yang menunjuk Anda, pengumuman divisi, dan riwayat presensi kehadiran.
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-9 items-center rounded-lg bg-[#0082FF] px-3.5 text-xs font-semibold text-white no-underline shadow-2xs transition-colors hover:bg-[#006AD1] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Isi Presensi
                    </a>
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Kalender Agenda
                    </a>
                    <a
                        href="{{ route('pengumuman.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Pengumuman
                    </a>
                    <a
                        href="{{ route('profil.edit') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Profil &amp; Sandi
                    </a>
                </div>
            </div>
        </header>

        {{-- Pengingat Lengkapi Kontak Profil --}}
        @if ($profilBelumLengkap ?? false)
            <section
                aria-label="Pengingat kelengkapan profil"
                class="flex flex-col justify-between gap-4 rounded-xl border border-[#0082FF]/35 border-l-4 border-l-[#0082FF] bg-white p-4 shadow-2xs sm:flex-row sm:items-center sm:px-5"
            >
                <div class="flex min-w-0 items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#E6F2FF] text-[#0060BF]">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-5.5-2.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM10 12a5.99 5.99 0 0 0-4.793 2.39A6.483 6.483 0 0 0 10 16.5a6.483 6.483 0 0 0 4.793-2.11A5.99 5.99 0 0 0 10 12Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-[var(--ink)]">Data Kontak Profil Anda Belum Lengkap</p>
                        <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                            Lengkapi nomor HP aktif dan alamat domisili Anda untuk mempermudah koordinasi divisi.
                        </p>
                    </div>
                </div>

                <a
                    href="{{ route('profil.edit') }}"
                    class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-lg bg-[#0B1F3A] px-3.5 text-xs font-semibold text-white no-underline shadow-2xs transition-colors hover:bg-[#0082FF]"
                >
                    <span>Lengkapi Profil</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </section>
        @endif

        {{-- 4 Kartu Metrik Personal Anggota --}}
        <section aria-label="Ringkasan aktivitas anggota" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <a
                href="{{ route('profil.edit') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#0B1F3A] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Divisi &amp; Angkatan</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="mt-2 truncate text-lg font-bold text-[var(--ink)] sm:text-xl">{{ $user->divisi?->nama ?? 'Belum ditetapkan' }}</p>
                <p class="font-mono-num mt-1 text-xs text-[var(--ink-muted)]">
                    {{ $user->tahunAngkatan() ? 'Angkatan '.$user->tahunAngkatan() : 'Profil anggota' }}
                </p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-emerald-500 bg-white p-4 no-underline shadow-2xs transition-colors hover:border-emerald-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Kehadiran Tercatat</p>
                    <span class="text-xs font-semibold text-emerald-700" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $riwayatHadirCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Sesi presensi berstatus hadir</p>
            </a>

            <a
                href="{{ route('agenda.index', ['hanya_ditunjuk' => '1']) }}"
                @class([
                    'group block rounded-xl border border-[var(--line)] border-l-4 bg-white p-4 no-underline shadow-2xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]',
                    'border-l-[#FF6600] hover:border-[#FF6600]' => ($agendaDitunjukCount ?? 0) > 0,
                    'border-l-slate-300 hover:border-[#0082FF]' => ($agendaDitunjukCount ?? 0) === 0,
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Ditunjuk di Agenda</p>
                    <span class="text-xs font-semibold text-[#C2410C]" aria-hidden="true">&rarr;</span>
                </div>
                <p @class([
                    'font-mono-num mt-2 text-2xl font-bold sm:text-3xl',
                    'text-[#C2410C]' => ($agendaDitunjukCount ?? 0) > 0,
                    'text-[var(--ink)]' => ($agendaDitunjukCount ?? 0) === 0,
                ])>{{ $agendaDitunjukCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Agenda mendatang men-tag Anda</p>
            </a>

            <a
                href="{{ route('pengumuman.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#0082FF] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Pengumuman Aktif</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $pengumumanAktifCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Informasi resmi terbaru</p>
            </a>
        </section>

        @include('agenda.kalender-dashboard')

        @include('dashboard.partials.pengumuman-terbaru')
    </div>
@endsection
