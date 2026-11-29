<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Organisasi & Biro')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-biro-ti.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        if (localStorage.getItem('biro_sidebar_closed') === '1') {
            document.documentElement.classList.add('sidebar-desktop-closed');
        }
    </script>
</head>
<body class="min-h-dvh bg-[var(--bg)] text-[var(--ink)] lg:flex">
    @php
        $authUser = auth()->user();
        $authPeran = $authUser->peran;
        $inisialUser = strtoupper(mb_substr($authUser->name, 0, 2));
    @endphp

    {{-- Top Bar Seluler --}}
    <header class="sticky top-0 z-20 border-b border-[var(--line)] bg-white/95 backdrop-blur lg:hidden">
        <div class="flex h-14 items-center justify-between gap-3 px-4">
            <div class="flex min-w-0 items-center gap-2.5">
                <button
                    type="button"
                    id="sidebar-open"
                    aria-label="Buka menu navigasi"
                    aria-controls="app-sidebar"
                    aria-expanded="false"
                    class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-[var(--line)] bg-white text-[var(--ink)] hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M2 4.75A.75.75 0 0 1 2.75 4h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 4.75Zm0 5A.75.75 0 0 1 2.75 9h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 9.75Zm0 5a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H2.75a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
                    </svg>
                </button>

                <a href="{{ route($authPeran->dashboardRoute()) }}" class="flex min-w-0 items-center gap-2 text-[var(--ink)] no-underline">
                    <img
                        src="{{ asset('images/logo-biro-ti.jpg') }}"
                        alt="Logo Biro TI"
                        class="h-8 w-8 shrink-0 rounded-full border border-[var(--line)] bg-white object-cover"
                    >
                    <span class="truncate text-sm font-bold text-[var(--navy)]">Portal Biro TI</span>
                </a>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                <a
                    href="{{ route('absensi.index') }}"
                    class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-[var(--bg)] px-2.5 text-xs font-semibold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    <span>Presensi</span>
                    @if (($navBelumAbsenCount ?? 0) > 0)
                        <span class="font-mono-num inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#FF6600] px-1 text-[10px] font-bold text-white">
                            {{ $navBelumAbsenCount }}
                        </span>
                    @endif
                </a>

                <span class="hidden rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-[11px] font-semibold text-[#0060BF] sm:inline-block">
                    {{ $authUser->labelJabatan() }}
                </span>
            </div>
        </div>
    </header>

    {{-- Backdrop Overlay Mobile --}}
    <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-xs lg:hidden"></div>

    {{-- Sidebar Navigasi per Peran --}}
    <aside
        id="app-sidebar"
        aria-label="Sidebar navigasi peran"
        class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-[var(--line)] bg-white transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0"
    >
        {{-- Header Brand + Identitas Peran --}}
        <div class="border-b border-[var(--line)] p-4">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route($authPeran->dashboardRoute()) }}" class="flex min-w-0 items-center gap-3 text-[var(--ink)] no-underline">
                    <img
                        src="{{ asset('images/logo-biro-ti.jpg') }}"
                        alt="Logo Biro TI"
                        class="h-11 w-11 shrink-0 rounded-full border border-[var(--line)] bg-white object-cover shadow-xs"
                    >
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold leading-tight text-[var(--navy)]">Portal Organisasi &amp; Biro</p>
                        <p class="truncate text-[11px] text-[var(--ink-muted)]">
                            Periode {{ $authUser->periode_aktif ?? '2026/2027' }}
                        </p>
                    </div>
                </a>

                <button
                    type="button"
                    id="sidebar-close"
                    aria-label="Sembunyikan menu navigasi"
                    title="Sembunyikan sidebar"
                    class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <div class="mt-3.5 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 py-2.5">
                <div class="flex items-center gap-2">
                    <span @class([
                        'h-2 w-2 shrink-0 rounded-full',
                        'bg-[#FF6600]' => $authPeran === \App\Enums\Peran::Ketua || $authPeran === \App\Enums\Peran::KetuaDivisi,
                        'bg-[#0082FF]' => $authPeran !== \App\Enums\Peran::Ketua && $authPeran !== \App\Enums\Peran::KetuaDivisi,
                    ])></span>
                    <span class="truncate text-xs font-bold text-[var(--navy)]">{{ $authPeran->kategoriSidebar() }}</span>
                </div>
                @if ($authUser->divisi)
                    <p class="mt-1 pl-4 text-[11px] font-medium text-[#0060BF]">
                        Divisi {{ $authUser->divisi->nama }}
                    </p>
                @endif
            </div>
        </div>

        {{-- Konten Navigasi Sidebar --}}
        <div class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            {{-- Menu Aktif --}}
            <div>
                <p class="px-2.5 text-[10px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                    Menu Aktif
                </p>
                <nav aria-label="Menu utama" class="mt-2 space-y-1.5">
                    <a
                        href="{{ route($authPeran->dashboardRoute()) }}"
                        @class([
                            'flex items-center gap-3 rounded-xl px-3 py-2.5 text-xs font-semibold no-underline transition-colors',
                            'bg-[#0082FF] text-white shadow-sm' => request()->routeIs('dashboard*'),
                            'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('dashboard*'),
                        ])
                    >
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M9.293 2.293a1 1 0 0 1 1.414 0l7 7A1 1 0 0 1 17 11h-1v6a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-6H3a1 1 0 0 1-.707-1.707l7-7Z" clip-rule="evenodd" />
                        </svg>
                        <span class="min-w-0 flex-1 truncate">Dashboard {{ $authUser->labelJabatan() }}</span>
                    </a>

                    <a
                        href="{{ route('absensi.index') }}"
                        @class([
                            'flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-xs font-semibold no-underline transition-colors',
                            'bg-[#0082FF] text-white shadow-sm' => request()->routeIs('absensi.*'),
                            'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('absensi.*'),
                        ])
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                            </svg>
                            <span class="truncate">Presensi</span>
                        </span>

                        @if (($navBelumAbsenCount ?? 0) > 0)
                            <span class="font-mono-num inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#FF6600] px-1.5 text-[11px] font-bold text-white">
                                {{ $navBelumAbsenCount }}
                            </span>
                        @else
                            <span @class([
                                'shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-semibold',
                                'bg-white/20 text-white' => request()->routeIs('absensi.*'),
                                'bg-[var(--surface-muted)] text-[var(--ink-muted)]' => ! request()->routeIs('absensi.*'),
                            ])>
                                {{ $authPeran->isSuperadmin() ? 'Pantau' : 'Wajib' }}
                            </span>
                        @endif
                    </a>

                    <a
                        href="{{ route('agenda.index') }}"
                        @class([
                            'flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-xs font-semibold no-underline transition-colors',
                            'bg-[#0082FF] text-white shadow-sm' => request()->routeIs('agenda.*'),
                            'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('agenda.*'),
                        ])
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                            </svg>
                            <span class="truncate">Agenda</span>
                        </span>
                    </a>

                    @if ($authPeran->bisaPantauAnggotaDanDivisi())
                        <a
                            href="{{ route('anggota-divisi.index') }}"
                            @class([
                                'flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-xs font-semibold no-underline transition-colors',
                                'bg-[#0082FF] text-white shadow-sm' => request()->routeIs('anggota-divisi.*'),
                                'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('anggota-divisi.*'),
                            ])
                        >
                            <span class="flex min-w-0 items-center gap-3">
                                <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                                </svg>
                                <span class="truncate">Data Anggota &amp; Divisi</span>
                            </span>

                            @if (($navHapusAnggotaPendingCount ?? 0) > 0)
                                <span class="font-mono-num inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#FF6600] px-1.5 text-[11px] font-bold text-white">
                                    {{ $navHapusAnggotaPendingCount }}
                                </span>
                            @else
                                <span @class([
                                    'shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-semibold',
                                    'bg-white/20 text-white' => request()->routeIs('anggota-divisi.*'),
                                    'bg-[var(--surface-muted)] text-[var(--ink-muted)]' => ! request()->routeIs('anggota-divisi.*'),
                                ])>
                                    {{ $authPeran->bisaCrudAnggotaDanDivisi() ? 'CRUD' : 'Pantau' }}
                                </span>
                            @endif
                        </a>
                    @endif

                    <a
                        href="{{ route('pengumuman.index') }}"
                        @class([
                            'flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-xs font-semibold no-underline transition-colors',
                            'bg-[#0082FF] text-white shadow-sm' => request()->routeIs('pengumuman.*') && ! request()->routeIs('pengumuman.publik.*'),
                            'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! (request()->routeIs('pengumuman.*') && ! request()->routeIs('pengumuman.publik.*')),
                        ])
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M13.92 3.845a1.936 1.936 0 0 1 3.46 1.19v9.93a1.936 1.936 0 0 1-3.46 1.19L10.95 12.5H7.25A3.25 3.25 0 0 1 4 9.25v-.5A3.25 3.25 0 0 1 7.25 5.5h3.7l2.97-1.655ZM6 14v1.75a1.75 1.75 0 1 0 3.5 0V14H6Z" />
                            </svg>
                            <span class="truncate">Pengumuman &amp; Arsip</span>
                        </span>

                        @if (($navPengumumanBelumDibacaCount ?? 0) > 0)
                            <span class="font-mono-num inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-[#FF6600] px-1.5 text-[11px] font-bold text-white">
                                {{ $navPengumumanBelumDibacaCount }}
                            </span>
                        @endif
                    </a>

                    <a
                        href="{{ route('profil.edit') }}"
                        @class([
                            'flex items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-xs font-semibold no-underline transition-colors',
                            'bg-[#0082FF] text-white shadow-sm' => request()->routeIs('profil.*'),
                            'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('profil.*'),
                        ])
                    >
                        <span class="flex min-w-0 items-center gap-3">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-5.5-2.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM10 12a5.99 5.99 0 0 0-4.793 2.39A6.483 6.483 0 0 0 10 16.5a6.483 6.483 0 0 0 4.793-2.11A5.99 5.99 0 0 0 10 12Z" clip-rule="evenodd" />
                            </svg>
                            <span class="truncate">Profil Saya</span>
                        </span>
                    </a>
                </nav>
            </div>

            {{-- Daftar Modul Khusus Peran --}}
            <div>
                <p class="px-2.5 text-[10px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                    Modul Peran Anda
                </p>
                <ul class="mt-2 space-y-1.5">
                    @foreach ($authPeran->modulSidebar() as $modul)
                        @php
                            $isAccentOrange = in_array($modul['fase'], ['Wewenang', 'Tahap 2/3', '1B'], true);
                        @endphp
                        <li class="flex items-start justify-between gap-2 rounded-xl border border-[var(--line)]/70 bg-[var(--bg)]/55 px-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-[var(--ink)]">{{ $modul['label'] }}</p>
                                <p class="truncate text-[11px] text-[var(--ink-muted)]">{{ $modul['keterangan'] }}</p>
                            </div>
                            <span @class([
                                'shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-bold',
                                'bg-[#FF6600]/12 text-[#C2410C]' => $isAccentOrange,
                                'bg-[#0082FF]/10 text-[#0060BF]' => ! $isAccentOrange,
                            ])>
                                {{ $modul['fase'] }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Footer Profil & Keluar --}}
        <div class="border-t border-[var(--line)] bg-[var(--bg)]/50 p-3.5">
            <a
                href="{{ route('profil.edit') }}"
                class="group flex items-center gap-2.5 rounded-xl p-1.5 -m-1.5 no-underline transition-colors hover:bg-white"
                title="Buka Profil Saya"
            >
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#0082FF]/12 text-xs font-bold text-[#0060BF]">
                    {{ $inisialUser }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-bold text-[var(--navy)] group-hover:text-[#0060BF]">{{ $authUser->name }}</p>
                    <p class="truncate text-[11px] text-[var(--ink-muted)]">{{ $authUser->labelJabatan() }}</p>
                </div>
            </a>

            <div class="mt-3 flex items-center justify-between gap-2">
                <span class="font-mono-num truncate rounded-md bg-[var(--surface-muted)] px-2 py-1 text-[10px] font-medium text-[var(--ink-muted)]">
                    {{ $authPeran->value }}
                </span>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#FF6600] hover:text-[#C2410C]"
                    >
                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 0 1 5.25 2h5.5A2.25 2.25 0 0 1 13 4.25v2a.75.75 0 0 1-1.5 0v-2a.75.75 0 0 0-.75-.75h-5.5a.75.75 0 0 0-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 0 0 .75-.75v-2a.75.75 0 0 1 1.5 0v2A2.25 2.25 0 0 1 10.75 18h-5.5A2.25 2.25 0 0 1 3 15.75V4.25Z" clip-rule="evenodd" />
                            <path fill-rule="evenodd" d="M19 10a.75.75 0 0 0-.75-.75H8.704l1.048-.943a.75.75 0 1 0-1.004-1.114l-2.5 2.25a.75.75 0 0 0 0 1.114l2.5 2.25a.75.75 0 1 0 1.004-1.114l-1.048-.943h9.546A.75.75 0 0 0 19 10Z" clip-rule="evenodd" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Kolom Konten Utama --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <div class="hidden border-b border-[var(--line)] bg-white px-8 py-3.5 lg:flex lg:items-center lg:justify-between">
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    id="sidebar-desktop-toggle"
                    aria-label="Sembunyikan atau tampilkan sidebar"
                    aria-controls="app-sidebar"
                    aria-expanded="true"
                    title="Sembunyikan / Tampilkan sidebar"
                    class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)] text-[var(--ink-muted)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M2 4.75A.75.75 0 0 1 2.75 4h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 4.75Zm0 5A.75.75 0 0 1 2.75 9h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 9.75Zm0 5a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H2.75a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
                    </svg>
                </button>
                <p class="text-sm font-bold text-[var(--navy)]">@yield('title', 'Dashboard')</p>
            </div>
            <div class="flex items-center gap-2.5 text-xs">
                <span class="rounded-lg bg-[#0082FF]/10 px-2.5 py-1 font-semibold text-[#0060BF]">
                    {{ $authUser->labelJabatan() }}
                </span>
                @if ($authUser->divisi)
                    <span class="rounded-lg bg-[#FF6600]/10 px-2.5 py-1 font-semibold text-[#C2410C]">
                        {{ $authUser->divisi->nama }}
                    </span>
                @endif
                <span class="font-mono-num text-[var(--ink-muted)]">
                    {{ $authUser->periode_aktif ?? '2026/2027' }}
                </span>
            </div>
        </div>

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
            @if (session('status'))
                <div role="status" class="mb-5 flex items-center gap-2.5 rounded-xl border border-[#0082FF]/25 bg-[#0082FF]/8 px-4 py-3 text-sm font-medium text-[#0060BF]">
                    <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-xl border border-[var(--danger)]/30 bg-[var(--danger-soft)] px-4 py-3 text-sm text-[var(--danger)]">
                    <ul class="list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-[var(--line)] bg-white px-4 py-4 sm:px-6 lg:px-8">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 text-xs text-[var(--ink-muted)]">
                <span>Sistem Informasi Manajemen Organisasi &amp; Biro</span>
                <span class="font-mono-num rounded-md bg-[var(--surface-muted)] px-2 py-0.5 text-[11px]">
                    {{ $authPeran->value }}
                </span>
            </div>
        </footer>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const root = document.documentElement;
            const sidebar = document.getElementById('app-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            const openBtn = document.getElementById('sidebar-open');
            const closeBtn = document.getElementById('sidebar-close');
            const desktopToggleBtn = document.getElementById('sidebar-desktop-toggle');

            function setMobileSidebarOpen(isOpen) {
                if (!sidebar || !backdrop) {
                    return;
                }
                sidebar.classList.toggle('-translate-x-full', !isOpen);
                backdrop.classList.toggle('hidden', !isOpen);
                openBtn?.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }

            function syncDesktopToggleAria() {
                const isClosed = root.classList.contains('sidebar-desktop-closed');
                desktopToggleBtn?.setAttribute('aria-expanded', isClosed ? 'false' : 'true');
            }

            function setDesktopSidebarClosed(isClosed) {
                root.classList.toggle('sidebar-desktop-closed', isClosed);
                localStorage.setItem('biro_sidebar_closed', isClosed ? '1' : '0');
                syncDesktopToggleAria();
            }

            syncDesktopToggleAria();

            openBtn?.addEventListener('click', function () {
                setMobileSidebarOpen(true);
            });

            closeBtn?.addEventListener('click', function () {
                if (window.innerWidth >= 1024) {
                    setDesktopSidebarClosed(true);
                } else {
                    setMobileSidebarOpen(false);
                }
            });

            desktopToggleBtn?.addEventListener('click', function () {
                const willClose = !root.classList.contains('sidebar-desktop-closed');
                setDesktopSidebarClosed(willClose);
            });

            backdrop?.addEventListener('click', function () {
                setMobileSidebarOpen(false);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    setMobileSidebarOpen(false);
                }
            });
        });
    </script>
</body>
</html>
