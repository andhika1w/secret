@extends('layouts.publik')

@section('title', 'Profil Pengurus & Divisi — Biro TI')
@section('description', 'Direktori lengkap jajaran pengurus inti, pimpinan divisi, dan seluruh anggota aktif Biro TI periode 2026/2027.')
@section('hero_bleed', '1')

@section('content')
    @php
        $situsProfil = \App\Services\PengaturanSitusService::semua();
        $profilKustom = \App\Services\PengaturanSitusService::gambarKustomAda('situs_profil_gambar');
        $profilImgUrl = \App\Services\PengaturanSitusService::urlGambar('situs_profil_gambar');
        $igProfil = \App\Services\PengaturanSitusService::urlAman($situsProfil['situs_instagram'] ?? '');
        $liProfil = \App\Services\PengaturanSitusService::urlAman($situsProfil['situs_linkedin'] ?? '');
        $ghProfil = \App\Services\PengaturanSitusService::urlAman($situsProfil['situs_github'] ?? '');
    @endphp
    {{-- Hero Penuh Halaman Profil --}}
    <section
        aria-labelledby="judul-hero-profil"
        class="relative flex min-h-[82dvh] items-center justify-center overflow-hidden bg-[#0B1F3A] pt-24 pb-24 text-center text-white"
    >
        <img
            src="{{ $profilImgUrl }}"
            @if (! $profilKustom)
                srcset="{{ asset('images/hero-beranda-800.webp') }} 800w, {{ asset('images/hero-beranda-1600.webp') }} 1600w"
                sizes="100vw"
            @endif
            width="1600"
            height="900"
            fetchpriority="high"
            decoding="async"
            alt=""
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-35"
        >
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#071529]/90 via-[#0B1F3A]/85 to-[#071529]/95"></div>

        {{-- Rel Sosial Vertikal Kiri (Desktop) --}}
        <div aria-label="Tautan media sosial" class="absolute top-1/2 left-5 z-10 hidden -translate-y-1/2 flex-col items-center gap-3 xl:flex">
            <span aria-hidden="true" class="h-12 w-px bg-white/25"></span>
            @if ($igProfil)
                <a
                    href="{{ $igProfil }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="Instagram Biro TI"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-sky-200/80 transition-colors hover:bg-white/10 hover:text-[#FF7A1F]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="3" width="18" height="18" rx="5" />
                        <circle cx="12" cy="12" r="4" />
                        <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
                    </svg>
                </a>
            @endif
            @if ($liProfil)
                <a
                    href="{{ $liProfil }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="LinkedIn Biro TI"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-sky-200/80 transition-colors hover:bg-white/10 hover:text-[#38BDF8]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M6.94 8.5H3.56V19.5H6.94V8.5ZM5.25 3.5C4.14 3.5 3.25 4.39 3.25 5.5C3.25 6.6 4.14 7.5 5.25 7.5C6.35 7.5 7.25 6.6 7.25 5.5C7.25 4.39 6.35 3.5 5.25 3.5ZM20.44 13.02C20.44 9.88 18.76 8.22 16.16 8.22C14.37 8.22 13.48 9.21 13.02 9.93V8.5H9.65C9.7 9.48 9.65 19.5 9.65 19.5H13.02V13.36C13.02 13.02 13.05 12.69 13.15 12.45C13.42 11.78 14.03 11.09 15.07 11.09C16.41 11.09 17.06 12.11 17.06 13.6V19.5H20.44V13.02Z" />
                    </svg>
                </a>
            @endif
            @if ($ghProfil)
                <a
                    href="{{ $ghProfil }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    aria-label="GitHub Biro TI"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-sky-200/80 transition-colors hover:bg-white/10 hover:text-white"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" d="M12 2C6.48 2 2 6.58 2 12.26C2 16.8 4.87 20.65 8.84 22.01C9.34 22.1 9.52 21.79 9.52 21.52C9.52 21.28 9.51 20.47 9.51 19.62C7 20.09 6.35 18.99 6.15 18.42C6.04 18.13 5.55 17.22 5.12 16.98C4.77 16.79 4.27 16.32 5.11 16.31C5.9 16.3 6.46 17.05 6.65 17.36C7.55 18.91 8.99 18.47 9.56 18.2C9.65 17.53 9.91 17.08 10.2 16.82C7.98 16.56 5.66 15.69 5.66 11.78C5.66 10.67 6.05 9.75 6.69 9.04C6.59 8.78 6.24 7.72 6.79 6.3C6.79 6.3 7.63 6.03 9.54 7.35C10.34 7.12 11.19 7.01 12.04 7.01C12.89 7.01 13.74 7.12 14.54 7.35C16.45 6.02 17.29 6.3 17.29 6.3C17.84 7.72 17.49 8.78 17.39 9.04C18.03 9.75 18.42 10.66 18.42 11.78C18.42 15.7 16.09 16.56 13.87 16.82C14.23 17.14 14.55 17.75 14.55 18.71C14.55 20.08 14.54 21.18 14.54 21.52C14.54 21.79 14.72 22.11 15.23 22.01C19.19 20.65 22.06 16.79 22.06 12.26C22.06 6.58 17.56 2 12 2Z" clip-rule="evenodd" />
                    </svg>
                </a>
            @endif
            <span aria-hidden="true" class="h-12 w-px bg-white/25"></span>
        </div>

        <div class="container relative z-10 mx-auto flex max-w-3xl flex-col items-center px-4 sm:px-6">
            <span aria-hidden="true" class="h-1 w-14 rounded-full bg-[#FF6600]"></span>

            <span class="mt-5 inline-flex items-center rounded-full border border-[#FF6600]/35 bg-[#FF6600]/12 px-4 py-1 text-xs font-bold tracking-wider text-[#FF7A1F] uppercase">
                {{ $situsProfil['situs_profil_badge'] }}
            </span>

            <h1 id="judul-hero-profil" class="mt-6 text-4xl leading-[1.02] font-black tracking-tight sm:text-6xl lg:text-7xl">
                <span class="block text-[#FF7A1F]">{{ $situsProfil['situs_profil_judul_aksen'] }}</span>
                <span class="relative mt-2 inline-block text-sky-100">
                    <span class="relative z-10">{{ $situsProfil['situs_profil_judul_utama'] }}</span>
                    <span aria-hidden="true" class="absolute inset-x-0 bottom-1 -z-0 h-3 bg-[#FF6600]/25 sm:h-4"></span>
                </span>
            </h1>

            <p class="mt-6 max-w-xl text-sm leading-relaxed text-sky-100/90 sm:text-base">
                {{ $situsProfil['situs_profil_deskripsi'] }}
                @if (trim($situsProfil['situs_profil_subdeskripsi']) !== '')
                    <span class="mt-1 block font-bold text-[#FF7A1F]">
                        {{ $situsProfil['situs_profil_subdeskripsi'] }}
                    </span>
                @endif
            </p>

            <a
                href="#direktori-struktur"
                aria-label="Gulir ke direktori struktur pengurus"
                class="mt-10 inline-flex h-11 w-11 items-center justify-center rounded-full border border-white/20 bg-white/8 text-sky-100 transition-colors hover:border-[#FF6600] hover:bg-[#FF6600]/20 hover:text-white"
            >
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 3a.75.75 0 0 1 .75.75v10.638l3.96-4.158a.75.75 0 1 1 1.08 1.04l-5.25 5.5a.75.75 0 0 1-1.08 0l-5.25-5.5a.75.75 0 1 1 1.08-1.04l3.96 4.158V3.75A.75.75 0 0 1 10 3Z" clip-rule="evenodd" />
                </svg>
            </a>
        </div>

        {{-- Wave Divider Bawah Hero --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 overflow-hidden leading-none">
            <svg viewBox="0 0 1440 96" preserveAspectRatio="none" class="block h-12 w-full sm:h-16">
                <path fill="#FF6600" fill-opacity="0.22" d="M0,56 C260,12 520,88 780,48 C1040,8 1240,72 1440,36 L1440,96 L0,96 Z" />
                <path fill="#0082FF" fill-opacity="0.18" d="M0,68 C320,24 620,92 940,52 C1180,22 1340,64 1440,48 L1440,96 L0,96 Z" />
                <path fill="var(--bg)" d="M0,64 C300,104 680,18 1040,62 C1240,86 1360,64 1440,56 L1440,96 L0,96 Z" />
            </svg>
        </div>
    </section>

    {{-- Direktori Struktur 2 Kolom --}}
    <div class="container mx-auto max-w-6xl px-4 py-14 sm:px-6 sm:py-16">
        @include('beranda.partials.profil', [
            'modeHalamanPenuh' => true,
            'deptAwal' => $deptAwal,
            'tabAwal' => $tabAwal,
            'daftarBukuAngkatan' => $daftarBukuAngkatan,
        ])
    </div>
@endsection
