<!DOCTYPE html>
<html lang="id" class="publik-site">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Biro TI — Organisasi Mahasiswa Informatika')</title>
    <meta name="description" content="@yield('description', 'Portal publik resmi Biro TI: profil organisasi mahasiswa, visi misi, program kerja unggulan, pengumuman terbaru, dan kanal kolaborasi mahasiswa.')">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="@yield('og_title', trim($__env->yieldContent('title', 'Biro TI — Organisasi Mahasiswa Informatika')))">
    <meta property="og:description" content="@yield('og_description', trim($__env->yieldContent('description', 'Portal publik resmi Biro TI: informasi organisasi mahasiswa, program kerja, dan pengumuman terbaru.')))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', asset('images/hero-beranda-1600.webp'))">
    <meta name="theme-color" content="#0B1F3A">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-biro-ti.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            const pref = localStorage.getItem('biro_tema');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const useDark = pref === 'dark' || (pref === null && prefersDark);
            document.documentElement.classList.toggle('dark', useDark);
            document.documentElement.classList.toggle('light', !useDark);
        })();
    </script>
</head>
@php
    $heroMenyatuNav = trim($__env->yieldContent('hero_bleed')) === '1';
@endphp
<body
    x-data="{
        scrolled: false,
        menuTerbuka: false,
        gelap: document.documentElement.classList.contains('dark') || (!document.documentElement.classList.contains('light') && window.matchMedia('(prefers-color-scheme: dark)').matches),
        toggleTema() {
            this.gelap = !this.gelap;
            document.documentElement.classList.toggle('dark', this.gelap);
            document.documentElement.classList.toggle('light', !this.gelap);
            localStorage.setItem('biro_tema', this.gelap ? 'dark' : 'light');
        }
    }"
    @scroll.window="scrolled = window.scrollY > 24"
    @keydown.escape.window="menuTerbuka = false"
    class="flex min-h-dvh flex-col bg-[var(--bg)] text-[var(--ink)]"
>
    <a
        href="#konten-utama"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-xl focus:bg-[#0082FF] focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    {{-- Navbar Tetap (Transparan di atas Hero -> Frosted Glass saat digulir, terinspirasi hmifunsri.com) --}}
    <header
        :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }} || menuTerbuka)
            ? 'border-b border-[var(--line)] bg-[var(--surface)]/85 shadow-sm backdrop-blur-md'
            : 'border-b border-transparent bg-transparent'"
        class="fixed inset-x-0 top-0 z-50 transition-colors duration-300"
    >
        <div class="container mx-auto flex h-20 max-w-5xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ route('beranda') }}" class="flex min-w-0 items-center gap-3 no-underline">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-full border-2 border-[#FF6600]/80 bg-white shadow-xs">
                    <img
                        src="{{ asset('images/logo-biro-ti.jpg') }}"
                        alt="Logo Biro TI"
                        width="44"
                        height="44"
                        decoding="async"
                        class="h-full w-full object-cover"
                    >
                </span>
                <div class="min-w-0">
                    <p
                        :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }} || menuTerbuka) ? 'text-[#0082FF]' : 'text-[#FF6600]'"
                        class="truncate text-sm font-extrabold leading-tight tracking-tight transition-colors"
                    >
                        BIRO TI
                    </p>
                    <p
                        :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }} || menuTerbuka) ? 'text-[var(--ink-muted)]' : 'text-sky-100/90'"
                        class="truncate text-[11px] font-medium transition-colors"
                    >
                        Kuatkan Sinergi, Gerakkan Aksi
                    </p>
                </div>
            </a>

            <nav aria-label="Navigasi utama" class="hidden items-center gap-1 md:flex">
                <a
                    href="{{ route('beranda') }}"
                    :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }})
                        ? '{{ request()->routeIs('beranda') ? 'text-[#FF6600]' : 'text-[var(--ink)] hover:text-[#0082FF]' }}'
                        : '{{ request()->routeIs('beranda') ? 'text-[#FF6600]' : 'text-white/90 hover:text-white' }}'"
                    class="rounded-xl px-3 py-2 text-xs font-semibold no-underline transition-colors"
                >
                    Beranda
                </a>
                <a
                    href="{{ route('beranda') }}#tentang"
                    :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }})
                        ? 'text-[var(--ink)] hover:text-[#0082FF]'
                        : 'text-white/90 hover:text-white'"
                    class="rounded-xl px-3 py-2 text-xs font-semibold no-underline transition-colors"
                >
                    Tentang
                </a>
                <a
                    href="{{ route('profil.publik') }}"
                    :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }})
                        ? '{{ request()->routeIs('profil.publik') ? 'text-[#FF6600]' : 'text-[var(--ink)] hover:text-[#0082FF]' }}'
                        : '{{ request()->routeIs('profil.publik') ? 'text-[#FF6600]' : 'text-white/90 hover:text-white' }}'"
                    class="rounded-xl px-3 py-2 text-xs font-semibold no-underline transition-colors"
                >
                    Profil
                </a>
                <a
                    href="{{ route('program.index') }}"
                    :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }})
                        ? '{{ request()->routeIs('program.*') ? 'text-[#FF6600]' : 'text-[var(--ink)] hover:text-[#0082FF]' }}'
                        : '{{ request()->routeIs('program.*') ? 'text-[#FF6600]' : 'text-white/90 hover:text-white' }}'"
                    class="rounded-xl px-3 py-2 text-xs font-semibold no-underline transition-colors"
                >
                    Program
                </a>
                <a
                    href="{{ route('pengumuman.publik.index') }}"
                    :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }})
                        ? '{{ request()->routeIs('pengumuman.publik.*') ? 'text-[#FF6600]' : 'text-[var(--ink)] hover:text-[#0082FF]' }}'
                        : '{{ request()->routeIs('pengumuman.publik.*') ? 'text-[#FF6600]' : 'text-white/90 hover:text-white' }}'"
                    class="rounded-xl px-3 py-2 text-xs font-semibold no-underline transition-colors"
                >
                    Pengumuman
                </a>
                <a
                    href="{{ route('beranda') }}#faq"
                    :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }})
                        ? 'text-[var(--ink)] hover:text-[#0082FF]'
                        : 'text-white/90 hover:text-white'"
                    class="rounded-xl px-3 py-2 text-xs font-semibold no-underline transition-colors"
                >
                    Pertanyaan Umum
                </a>
            </nav>

            <div class="flex shrink-0 items-center gap-2">
                <button
                    type="button"
                    @click="toggleTema()"
                    :aria-label="gelap ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
                    :title="gelap ? 'Mode Terang' : 'Mode Gelap'"
                    :class="(scrolled || {{ $heroMenyatuNav ? 'false' : 'true' }} || menuTerbuka)
                        ? 'border-[var(--line)] bg-[var(--surface)] text-[var(--ink)] hover:border-[#0082FF] hover:text-[var(--accent-text)]'
                        : 'border-white/25 bg-white/10 text-white hover:bg-white/20'"
                    class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl border transition-colors"
                >
                    <svg x-show="!gelap" aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M7.455 2.004a.75.75 0 0 1 .26.77 7 7 0 0 0 9.958 7.967.75.75 0 0 1 1.067.853A8.5 8.5 0 1 1 6.647 1.921a.75.75 0 0 1 .808.083Z" clip-rule="evenodd" />
                    </svg>
                    <svg x-show="gelap" x-cloak aria-hidden="true" class="h-4 w-4 text-[#FF7A1F]" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10 2a.75.75 0 0 1 .75.75v1.5a.75.75 0 0 1-1.5 0v-1.5A.75.75 0 0 1 10 2ZM10 15a.75.75 0 0 1 .75.75v1.5a.75.75 0 0 1-1.5 0v-1.5A.75.75 0 0 1 10 15ZM10 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6ZM15.657 5.404a.75.75 0 1 0-1.06-1.06l-1.061 1.06a.75.75 0 0 0 1.06 1.06l1.06-1.06ZM6.464 14.596a.75.75 0 1 0-1.06-1.06l-1.06 1.06a.75.75 0 0 0 1.06 1.06l1.06-1.06ZM18 10a.75.75 0 0 1-.75.75h-1.5a.75.75 0 0 1 0-1.5h1.5A.75.75 0 0 1 18 10ZM5 10a.75.75 0 0 1-.75.75h-1.5a.75.75 0 0 1 0-1.5h1.5A.75.75 0 0 1 5 10ZM14.596 15.657a.75.75 0 0 0 1.06-1.06l-1.06-1.061a.75.75 0 1 0-1.06 1.06l1.06 1.06ZM5.404 6.464a.75.75 0 0 0 1.06-1.06l-1.06-1.06a.75.75 0 1 0-1.061 1.06l1.06 1.06Z" />
                    </svg>
                </button>

                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="btn-primary inline-flex h-9 items-center px-3.5 text-xs font-semibold no-underline shadow-sm"
                    >
                        Buka Portal
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="btn-primary inline-flex h-9 items-center px-3.5 text-xs font-semibold no-underline shadow-sm"
                    >
                        Masuk Portal
                    </a>
                @endauth

                <button
                    type="button"
                    @click="menuTerbuka = ! menuTerbuka"
                    :aria-expanded="menuTerbuka.toString()"
                    aria-controls="navigasi-seluler"
                    aria-label="Buka atau tutup menu navigasi"
                    class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl bg-[#FF6600] text-white shadow-sm transition-colors hover:bg-[#E55B00] md:hidden"
                >
                    <svg x-show="!menuTerbuka" aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M2 4.75A.75.75 0 0 1 2.75 4h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 4.75Zm0 5A.75.75 0 0 1 2.75 9h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 9.75Zm0 5a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H2.75a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
                    </svg>
                    <svg x-show="menuTerbuka" x-cloak aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>
        </div>

        <nav
            id="navigasi-seluler"
            aria-label="Navigasi seluler"
            x-show="menuTerbuka"
            x-cloak
            class="border-t border-[var(--line)] bg-[var(--surface)] px-4 py-3 md:hidden"
        >
            <div class="container mx-auto flex max-w-5xl flex-col gap-1">
                <a
                    href="{{ route('beranda') }}"
                    @click="menuTerbuka = false"
                    @class([
                        'rounded-xl px-3 py-2 text-xs font-semibold no-underline',
                        'bg-[#0082FF]/10 text-[var(--accent-text)]' => request()->routeIs('beranda'),
                        'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('beranda'),
                    ])
                >
                    Beranda
                </a>
                <a
                    href="{{ route('beranda') }}#tentang"
                    @click="menuTerbuka = false"
                    class="rounded-xl px-3 py-2 text-xs font-semibold text-[var(--ink-muted)] no-underline hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                >
                    Tentang
                </a>
                <a
                    href="{{ route('profil.publik') }}"
                    @click="menuTerbuka = false"
                    @class([
                        'rounded-xl px-3 py-2 text-xs font-semibold no-underline',
                        'bg-[#0082FF]/10 text-[var(--accent-text)]' => request()->routeIs('profil.publik'),
                        'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('profil.publik'),
                    ])
                >
                    Profil Pengurus
                </a>
                <a
                    href="{{ route('program.index') }}"
                    @click="menuTerbuka = false"
                    @class([
                        'rounded-xl px-3 py-2 text-xs font-semibold no-underline',
                        'bg-[#0082FF]/10 text-[var(--accent-text)]' => request()->routeIs('program.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('program.*'),
                    ])
                >
                    Program
                </a>
                <a
                    href="{{ route('pengumuman.publik.index') }}"
                    @click="menuTerbuka = false"
                    @class([
                        'rounded-xl px-3 py-2 text-xs font-semibold no-underline',
                        'bg-[#0082FF]/10 text-[var(--accent-text)]' => request()->routeIs('pengumuman.publik.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('pengumuman.publik.*'),
                    ])
                >
                    Pengumuman
                </a>
                <a
                    href="{{ route('beranda') }}#faq"
                    @click="menuTerbuka = false"
                    class="rounded-xl px-3 py-2 text-xs font-semibold text-[var(--ink-muted)] no-underline hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                >
                    Pertanyaan Umum
                </a>
            </div>
        </nav>
    </header>

    <main id="konten-utama" @class(['flex-1', 'pt-20' => ! $heroMenyatuNav])>
        @yield('content')
    </main>

    {{-- Wave Divider menuju Footer Full-Bleed Deep Navy --}}
    <div aria-hidden="true" class="mt-8 overflow-hidden leading-none">
        <svg viewBox="0 0 1440 80" preserveAspectRatio="none" class="block h-12 w-full sm:h-16">
            <path fill="#0082FF" fill-opacity="0.18" d="M0,48 C240,8 480,76 720,44 C960,12 1200,70 1440,32 L1440,80 L0,80 Z" />
            <path fill="#0B1F3A" d="M0,36 C320,82 640,6 960,46 C1180,72 1340,42 1440,30 L1440,80 L0,80 Z" />
        </svg>
    </div>

    <footer class="relative overflow-hidden bg-[#0B1F3A] text-white">
        <div aria-hidden="true" class="pointer-events-none absolute -top-20 -left-20 h-64 w-64 rounded-full bg-[#FF6600]/15 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute right-0 bottom-0 h-72 w-72 rounded-full bg-[#0082FF]/15 blur-3xl"></div>

        <div class="container relative mx-auto max-w-5xl px-4 pt-6 pb-10 sm:px-6">
            {{-- Slot Buletin Informasi (tampil tertanam di bagian atas footer pada halaman Beranda) --}}
            @yield('footer_newsletter')

            <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-12">
                {{-- Kolom 1: Identitas & Kontak --}}
                <div class="lg:col-span-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border-2 border-[#FF6600]/70 bg-white">
                            <img
                                src="{{ asset('images/logo-biro-ti.jpg') }}"
                                alt="Logo Biro TI"
                                width="48"
                                height="48"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover"
                            >
                        </span>
                        <div>
                            <p class="text-base font-extrabold tracking-tight text-[#FF7A1F]">BIRO TI</p>
                            <p class="text-xs text-sky-200/90">Kuatkan Sinergi, Gerakkan Aksi</p>
                        </div>
                    </div>

                    <p class="mt-4 max-w-md text-xs leading-relaxed text-slate-300 sm:text-sm">
                        Organisasi mahasiswa tingkat program studi yang menjadi wadah kolaborasi riset, rekayasa perangkat lunak, kaderisasi, dan keterbukaan informasi bagi mahasiswa informatika.
                    </p>

                    <div class="mt-5 space-y-3 text-xs">
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/8 text-[#FF7A1F]">
                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="m9.69 18.933.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 0 0 .281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 1 0 3 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 0 0 2.273 1.765 11.842 11.842 0 0 0 .976.544l.062.029.018.008.006.003ZM10 11.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Alamat Sekretariat</p>
                                <p class="mt-0.5 text-slate-200">Gedung Fakultas Ilmu Komputer Lt. 2, Ruang Sekretariat Biro TI</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white/15 bg-white/8 text-[#38BDF8]">
                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M3 4a2 2 0 0 0-2 2v1.161l8.441 4.221a1.25 1.25 0 0 0 1.118 0L19 7.162V6a2 2 0 0 0-2-2H3Z" />
                                    <path d="m19 8.839-7.77 3.885a2.75 2.75 0 0 1-2.46 0L1 8.839V14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.839Z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Surel Resmi</p>
                                <a href="mailto:sekretariat@biroti.ac.id" class="font-mono-num mt-0.5 inline-block text-slate-200 no-underline hover:text-[#FF7A1F]">
                                    sekretariat@biroti.ac.id
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kolom 2: Menu & Ikuti Kami --}}
                <div class="space-y-6 lg:col-span-3">
                    <div>
                        <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#FF7A1F]">
                            <span aria-hidden="true" class="inline-block h-3.5 w-1 rounded-full bg-[#FF6600]"></span>
                            Menu Utama
                        </h2>
                        <ul class="mt-3 space-y-2 text-xs text-slate-200">
                            <li>
                                <a href="{{ route('beranda') }}" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                                    Beranda
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('beranda') }}#tentang" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                                    Tentang Kami
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('profil.publik') }}" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                                    Profil Pengurus
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('program.index') }}" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                                    Program Kerja
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('pengumuman.publik.index') }}" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                                    Pengumuman Publik
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#FF7A1F]">
                            <span aria-hidden="true" class="inline-block h-3.5 w-1 rounded-full bg-[#0082FF]"></span>
                            Ikuti Kami
                        </h2>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <a
                                href="https://instagram.com"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="Instagram resmi Biro TI"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/15 bg-white/8 text-slate-200 transition-colors hover:border-[#FF6600] hover:bg-[#FF6600]/20 hover:text-white"
                            >
                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="5" />
                                    <circle cx="12" cy="12" r="4" />
                                    <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
                                </svg>
                            </a>
                            <a
                                href="https://linkedin.com"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="LinkedIn resmi Biro TI"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/15 bg-white/8 text-slate-200 transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/20 hover:text-white"
                            >
                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M6.94 8.5H3.56V19.5H6.94V8.5ZM5.25 3.5C4.14 3.5 3.25 4.39 3.25 5.5C3.25 6.6 4.14 7.5 5.25 7.5C6.35 7.5 7.25 6.6 7.25 5.5C7.25 4.39 6.35 3.5 5.25 3.5ZM20.44 13.02C20.44 9.88 18.76 8.22 16.16 8.22C14.37 8.22 13.48 9.21 13.02 9.93V8.5H9.65C9.7 9.48 9.65 19.5 9.65 19.5H13.02V13.36C13.02 13.02 13.05 12.69 13.15 12.45C13.42 11.78 14.03 11.09 15.07 11.09C16.41 11.09 17.06 12.11 17.06 13.6V19.5H20.44V13.02Z" />
                                </svg>
                            </a>
                            <a
                                href="https://github.com"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="GitHub resmi Biro TI"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/15 bg-white/8 text-slate-200 transition-colors hover:border-[#38BDF8] hover:bg-[#38BDF8]/20 hover:text-white"
                            >
                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                    <path fill-rule="evenodd" d="M12 2C6.48 2 2 6.58 2 12.26C2 16.8 4.87 20.65 8.84 22.01C9.34 22.1 9.52 21.79 9.52 21.52C9.52 21.28 9.51 20.47 9.51 19.62C7 20.09 6.35 18.99 6.15 18.42C6.04 18.13 5.55 17.22 5.12 16.98C4.77 16.79 4.27 16.32 5.11 16.31C5.9 16.3 6.46 17.05 6.65 17.36C7.55 18.91 8.99 18.47 9.56 18.2C9.65 17.53 9.91 17.08 10.2 16.82C7.98 16.56 5.66 15.69 5.66 11.78C5.66 10.67 6.05 9.75 6.69 9.04C6.59 8.78 6.24 7.72 6.79 6.3C6.79 6.3 7.63 6.03 9.54 7.35C10.34 7.12 11.19 7.01 12.04 7.01C12.89 7.01 13.74 7.12 14.54 7.35C16.45 6.02 17.29 6.3 17.29 6.3C17.84 7.72 17.49 8.78 17.39 9.04C18.03 9.75 18.42 10.66 18.42 11.78C18.42 15.7 16.09 16.56 13.87 16.82C14.23 17.14 14.55 17.75 14.55 18.71C14.55 20.08 14.54 21.18 14.54 21.52C14.54 21.79 14.72 22.11 15.23 22.01C19.19 20.65 22.06 16.79 22.06 12.26C22.06 6.58 17.56 2 12 2Z" clip-rule="evenodd" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Kolom 3: Informasi --}}
                <div class="lg:col-span-3">
                    <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#FF7A1F]">
                        <span aria-hidden="true" class="inline-block h-3.5 w-1 rounded-full bg-[#FF6600]"></span>
                        Informasi
                    </h2>
                    <ul class="mt-3 space-y-2 text-xs text-slate-200">
                        <li>
                            <a href="{{ route('beranda') }}#visi-misi" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#38BDF8]"></span>
                                Visi &amp; Misi
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('beranda') }}#testimoni" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#38BDF8]"></span>
                                Testimoni Anggota
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('beranda') }}#faq" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#38BDF8]"></span>
                                Pertanyaan Umum
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 no-underline transition-colors hover:text-[#FF7A1F]">
                                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#38BDF8]"></span>
                                Masuk Portal Internal
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-white/15 pt-5 text-xs text-slate-300">
                <p>&copy; {{ now()->year }} Biro TI — Organisasi Mahasiswa Informatika. Hak cipta dilindungi.</p>
                <div class="flex items-center gap-2">
                    <img
                        src="{{ asset('images/logo-biro-ti.jpg') }}"
                        alt=""
                        aria-hidden="true"
                        width="22"
                        height="22"
                        loading="lazy"
                        decoding="async"
                        class="h-5.5 w-5.5 rounded-full border border-white/30 bg-white object-cover"
                    >
                    <span class="font-bold text-white">Biro TI</span>
                </div>
            </div>
        </div>
    </footer>

    {{-- Tombol Kembali ke Atas Melayang (khas hmifunsri.com) --}}
    <button
        type="button"
        x-show="scrolled"
        x-cloak
        @click="window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })"
        aria-label="Kembali ke bagian atas halaman"
        title="Kembali ke atas"
        class="fixed right-5 bottom-5 z-40 inline-flex h-11 w-11 cursor-pointer items-center justify-center rounded-full bg-[#FF6600] text-white shadow-lg transition-transform hover:scale-105 hover:bg-[#E55B00]"
    >
        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M9.47 6.47a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 1 1-1.06 1.06L10 8.06l-3.72 3.72a.75.75 0 0 1-1.06-1.06l4.25-4.25Z" clip-rule="evenodd" />
        </svg>
    </button>
</body>
</html>
