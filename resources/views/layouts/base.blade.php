<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Portal Organisasi & Biro')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-biro-ti.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    </noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        if (localStorage.getItem('biro_sidebar_closed') === '1') {
            document.documentElement.classList.add('sidebar-desktop-closed');
        }
    </script>
</head>
<body class="min-h-dvh bg-[var(--bg)] text-[var(--ink)] lg:flex">
    @include('layouts.partials.mobile')

    {{-- Sidebar Navigasi per Peran --}}
    <aside
        id="app-sidebar"
        aria-label="Sidebar navigasi peran"
        class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-[var(--line)] bg-white transition-transform duration-200 ease-out lg:sticky lg:top-0 lg:h-dvh lg:translate-x-0"
    >
        @include('layouts.partials.brand')

        {{-- Konten Navigasi Sidebar --}}
        <div class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
            @yield('sidebar-nav')
        </div>

        @include('layouts.partials.profil')
    </aside>

    {{-- Kolom Konten Utama --}}
    <div class="flex min-w-0 flex-1 flex-col">
        @include('layouts.partials.header')

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7">
            @include('layouts.partials.alerts')

            @yield('content')
        </main>

        @include('layouts.partials.footer')
    </div>

    @include('layouts.partials.script')
</body>
</html>
