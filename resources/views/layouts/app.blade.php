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
    <header class="sticky top-0 z-20 border-b border-[var(--line)] bg-[var(--surface)]/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 text-[var(--ink)] no-underline">
                <img
                    src="{{ asset('images/logo-biro-ti.jpg') }}"
                    alt="Logo Biro TI"
                    class="h-12 w-12 shrink-0 rounded-full border border-[var(--line)] bg-white object-cover shadow-sm"
                >
                <div>
                    <p class="text-sm font-bold leading-tight text-[var(--navy)]">Portal Organisasi &amp; Biro</p>
                    <p class="text-xs text-[var(--ink-muted)]">
                        Periode {{ auth()->user()->periode_aktif ?? '2026/2027' }}
                    </p>
                </div>
            </a>

            <nav aria-label="Menu pengguna" class="flex flex-wrap items-center gap-3">
                <div class="rounded-xl bg-[var(--surface-muted)] px-3 py-1.5 text-left sm:text-right">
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
                        class="cursor-pointer rounded-xl border border-[var(--line)] bg-[var(--surface)] px-3.5 py-2 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[var(--accent)] hover:text-[var(--accent-text)]"
                    >
                        Keluar
                    </button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
        @yield('content')
    </main>

    <footer class="border-t border-[var(--line)] bg-[var(--surface)] py-4">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 text-xs text-[var(--ink-muted)] sm:px-6">
            <span>Sistem Informasi Manajemen Organisasi &amp; Biro</span>
            <span class="font-mono-num rounded-md bg-[var(--surface-muted)] px-2 py-0.5 text-[11px]">
                {{ auth()->user()->peran->value }}
            </span>
        </div>
    </footer>
</body>
</html>
