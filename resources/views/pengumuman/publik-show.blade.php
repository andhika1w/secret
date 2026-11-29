<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pengumuman->judul }} &mdash; Pengumuman Publik</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-biro-ti.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[var(--bg)] text-[var(--ink)]">
    <main class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6">
        <a href="{{ route('pengumuman.publik.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0060BF] no-underline hover:underline">
            &larr; Kembali ke Pengumuman Publik
        </a>

        <article class="mt-4 overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="p-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-bold text-[#0060BF]">Umum (Publik)</span>
                    <span class="rounded-full bg-[var(--surface-muted)] px-3 py-1 text-xs font-semibold text-[var(--ink-muted)]">{{ $pengumuman->labelStatus() }}</span>
                    <span class="font-mono-num text-xs text-[var(--ink-muted)]">
                        {{ $pengumuman->dipublikasikan_pada?->format('d M Y, H:i') }} WIB
                    </span>
                </div>

                <h1 class="mt-3 text-2xl font-bold tracking-tight text-[var(--ink)]">{{ $pengumuman->judul }}</h1>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">
                    Diterbitkan oleh {{ $pengumuman->nama_penerbit_snapshot ?: $pengumuman->nama_pembuat_snapshot }}
                </p>

                <div class="mt-6 whitespace-pre-line border-t border-[var(--line)] pt-6 text-sm leading-relaxed text-[var(--ink)]">
                    {{ $pengumuman->isi }}
                </div>

                @if ($pengumuman->path_lampiran)
                    <div class="mt-6 flex items-center justify-between gap-3 rounded-xl border border-[var(--line)] bg-[var(--bg)] p-4">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[var(--ink)]">Lampiran Berkas</p>
                            <p class="truncate text-xs text-[var(--ink-muted)]">{{ $pengumuman->nama_lampiran_asli }}</p>
                        </div>
                        <a href="{{ route('pengumuman.publik.lampiran', $pengumuman) }}" class="btn-primary inline-flex h-9 shrink-0 items-center px-4 text-xs font-semibold no-underline">
                            Unduh Lampiran
                        </a>
                    </div>
                @endif
            </div>
        </article>
    </main>
</body>
</html>
