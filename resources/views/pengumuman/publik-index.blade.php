<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengumuman Publik &mdash; Biro TI</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-biro-ti.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[var(--bg)] text-[var(--ink)]">
    <header class="border-b border-[var(--line)] bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
            <a href="{{ route('pengumuman.publik.index') }}" class="flex items-center gap-3 text-[var(--ink)] no-underline">
                <img src="{{ asset('images/logo-biro-ti.jpg') }}" alt="Logo Biro TI" class="h-11 w-11 rounded-full border border-[var(--line)] bg-white object-cover">
                <div>
                    <p class="text-sm font-bold leading-tight text-[var(--navy)]">Rilis Publik Biro TI</p>
                    <p class="text-xs text-[var(--ink-muted)]">Pengumuman Resmi &amp; Arsip Terbuka</p>
                </div>
            </a>

            @auth
                <a href="{{ route('pengumuman.index') }}" class="btn-primary inline-flex h-9 items-center px-4 text-xs font-semibold no-underline">
                    Buka Portal Internal
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-primary inline-flex h-9 items-center px-4 text-xs font-semibold no-underline">
                    Masuk Portal
                </a>
            @endauth
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 sm:py-8">
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center">
                <div>
                    <span class="inline-flex rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-bold text-[#0060BF]">
                        AKSES PUBLIK (TANPA LOGIN)
                    </span>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-[var(--ink)]">Pengumuman Umum Organisasi</h1>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">Menampilkan pengumuman resmi berstatus Umum yang aktif maupun telah diarsipkan.</p>
                </div>

                <form method="GET" action="{{ route('pengumuman.publik.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input
                        type="text"
                        name="cari"
                        value="{{ $cari }}"
                        placeholder="Cari pengumuman..."
                        aria-label="Cari pengumuman publik"
                        class="field-input mt-0 h-10 w-48 text-xs sm:w-56"
                    >
                    <button type="submit" class="btn-primary h-10 cursor-pointer px-4 text-xs font-semibold">Cari</button>
                </form>
            </div>

            <div class="flex gap-2 border-t border-[var(--line)] bg-[var(--bg)]/50 px-6 py-3">
                <a
                    href="{{ route('pengumuman.publik.index', ['tab' => 'terbit', 'cari' => $cari]) }}"
                    @class([
                        'rounded-xl px-3.5 py-1.5 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0082FF] text-white' => $tab === 'terbit',
                        'bg-white text-[var(--ink-muted)] hover:text-[var(--ink)]' => $tab !== 'terbit',
                    ])
                >
                    Rilis Aktif
                </a>
                <a
                    href="{{ route('pengumuman.publik.index', ['tab' => 'arsip', 'cari' => $cari]) }}"
                    @class([
                        'rounded-xl px-3.5 py-1.5 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0082FF] text-white' => $tab === 'arsip',
                        'bg-white text-[var(--ink-muted)] hover:text-[var(--ink)]' => $tab !== 'arsip',
                    ])
                >
                    Arsip Publik
                </a>
            </div>
        </section>

        @if ($daftarPengumuman->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-[var(--line)] bg-white p-10 text-center text-sm text-[var(--ink-muted)]">
                Belum ada pengumuman umum pada kategori ini.
            </div>
        @else
            <section class="mt-6 grid gap-4 sm:grid-cols-2">
                @foreach ($daftarPengumuman as $item)
                    <article class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($item->disematkan)
                                    <span class="rounded-full bg-[#FF6600]/15 px-2.5 py-0.5 text-[11px] font-bold text-[#C2410C]">Disematkan</span>
                                @endif
                                <span class="rounded-full bg-[#0082FF]/10 px-2.5 py-0.5 text-[11px] font-semibold text-[#0060BF]">Umum</span>
                                <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                    {{ $item->dipublikasikan_pada?->format('d M Y, H:i') }} WIB
                                </span>
                            </div>
                            <h2 class="mt-2.5 text-base font-bold text-[var(--ink)]">{{ $item->judul }}</h2>
                            <p class="mt-1.5 line-clamp-3 text-xs leading-relaxed text-[var(--ink-muted)]">{{ $item->isi }}</p>
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-[var(--line)] pt-3">
                            @if ($item->path_lampiran)
                                <a href="{{ route('pengumuman.publik.lampiran', $item) }}" class="text-xs font-semibold text-[#C2410C] no-underline hover:underline">
                                    Unduh Lampiran
                                </a>
                            @else
                                <span class="text-[11px] text-[var(--ink-muted)]">Tanpa lampiran</span>
                            @endif

                            <a href="{{ route('pengumuman.publik.show', $item) }}" class="text-xs font-semibold text-[#0060BF] no-underline hover:underline">
                                Baca Selengkapnya &rarr;
                            </a>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </main>
</body>
</html>
