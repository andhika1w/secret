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
</head>
<body class="flex min-h-dvh flex-col">
    <header class="sticky top-0 z-20 border-b border-[var(--line)] bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            {{-- Baris Utama: Brand + Navigasi Desktop + Profil & Keluar --}}
            <div class="flex h-16 items-center justify-between gap-3">
                <div class="flex min-w-0 items-center gap-6">
                    <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 text-[var(--ink)] no-underline">
                        <img
                            src="{{ asset('images/logo-biro-ti.jpg') }}"
                            alt="Logo Biro TI"
                            class="h-10 w-10 shrink-0 rounded-full border border-[var(--line)] bg-white object-cover"
                        >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold leading-tight text-[var(--navy)]">Portal Organisasi &amp; Biro</p>
                            <p class="truncate text-[11px] text-[var(--ink-muted)]">
                                Periode {{ auth()->user()->periode_aktif ?? '2026/2027' }}
                            </p>
                        </div>
                    </a>

                    <nav aria-label="Navigasi utama" class="hidden items-center gap-1.5 md:flex">
                        <a
                            href="{{ route('dashboard') }}"
                            @class([
                                'rounded-xl px-3.5 py-2 text-xs font-semibold no-underline transition-colors',
                                'bg-[#0082FF]/10 text-[#0060BF]' => request()->routeIs('dashboard*'),
                                'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('dashboard*'),
                            ])
                        >
                            Beranda
                        </a>

                        <a
                            href="{{ route('absensi.index') }}"
                            @class([
                                'inline-flex items-center gap-2 rounded-xl px-3.5 py-2 text-xs font-semibold no-underline transition-colors',
                                'bg-[#0082FF]/10 text-[#0060BF]' => request()->routeIs('absensi.*'),
                                'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => ! request()->routeIs('absensi.*'),
                            ])
                        >
                            <span>Presensi</span>
                            @if (($navBelumAbsenCount ?? 0) > 0)
                                <span class="font-mono-num inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-[#FF6600] px-1.5 text-[11px] font-bold text-white">
                                    {{ $navBelumAbsenCount }}
                                </span>
                            @endif
                        </a>
                    </nav>
                </div>

                <div class="flex shrink-0 items-center gap-2.5">
                    <div class="hidden rounded-xl bg-[var(--surface-muted)] px-3 py-1.5 text-right sm:block">
                        <p class="text-xs font-bold leading-tight text-[var(--navy)]">{{ auth()->user()->name }}</p>
                        <p class="text-[11px] text-[var(--ink-muted)]">
                            {{ auth()->user()->labelJabatan() }}
                            @if (auth()->user()->divisi)
                                &middot; {{ auth()->user()->divisi->nama }}
                            @endif
                        </p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-xl border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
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

            {{-- Baris Navigasi Mobile Ringkas --}}
            <div class="flex items-center justify-between gap-2 border-t border-[var(--line)]/70 py-2 md:hidden">
                <nav aria-label="Navigasi seluler" class="flex items-center gap-1.5">
                    <a
                        href="{{ route('dashboard') }}"
                        @class([
                            'rounded-lg px-3 py-1.5 text-xs font-semibold no-underline transition-colors',
                            'bg-[#0082FF] text-white' => request()->routeIs('dashboard*'),
                            'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]' => ! request()->routeIs('dashboard*'),
                        ])
                    >
                        Beranda
                    </a>

                    <a
                        href="{{ route('absensi.index') }}"
                        @class([
                            'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold no-underline transition-colors',
                            'bg-[#0082FF] text-white' => request()->routeIs('absensi.*'),
                            'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]' => ! request()->routeIs('absensi.*'),
                        ])
                    >
                        <span>Presensi</span>
                        @if (($navBelumAbsenCount ?? 0) > 0)
                            <span class="font-mono-num inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#FF6600] px-1 text-[10px] font-bold text-white">
                                {{ $navBelumAbsenCount }}
                            </span>
                        @endif
                    </a>
                </nav>

                <span class="min-w-0 truncate text-right text-[11px] font-medium text-[var(--ink-muted)] sm:hidden">
                    {{ auth()->user()->name }} &middot; {{ auth()->user()->labelJabatan() }}
                </span>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-5 sm:px-6 sm:py-8">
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

    <footer class="border-t border-[var(--line)] bg-white py-4">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 text-xs text-[var(--ink-muted)] sm:px-6">
            <span>Sistem Informasi Manajemen Organisasi &amp; Biro</span>
            <span class="font-mono-num rounded-md bg-[var(--surface-muted)] px-2 py-0.5 text-[11px]">
                {{ auth()->user()->peran->value }}
            </span>
        </div>
    </footer>
</body>
</html>
