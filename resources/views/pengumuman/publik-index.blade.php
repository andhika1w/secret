@extends('layouts.publik')

@section('title', 'Pengumuman Publik — Biro TI')
@section('description', 'Menampilkan pengumuman resmi berstatus Umum yang aktif maupun telah diarsipkan oleh Biro TI.')

@section('content')
    <div class="container mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 sm:py-8">
        <x-card tag="section" :gradient="true" class="hover:shadow-sm">
            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center">
                <div>
                    <x-badge variant="biru" class="px-3 py-1 text-xs font-bold">UMUM</x-badge>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-[var(--ink)]">Pengumuman Umum Organisasi</h1>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">Menampilkan pengumuman resmi berstatus Umum yang aktif maupun telah diarsipkan.</p>
                </div>

                <form method="GET" action="{{ route('pengumuman.publik.index') }}" aria-label="Pencarian pengumuman publik" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input
                        type="text"
                        name="cari"
                        value="{{ $cari }}"
                        placeholder="Cari pengumuman..."
                        aria-label="Cari pengumuman publik"
                        class="field-input mt-0 h-10 w-48 text-xs sm:w-56"
                    >
                    <x-btn-primary type="submit">Cari</x-btn-primary>
                </form>
            </div>

            <div class="flex gap-2 border-t border-[var(--line)] bg-[var(--bg)]/50 px-6 py-3">
                <a
                    href="{{ route('pengumuman.publik.index', ['tab' => 'terbit', 'cari' => $cari]) }}"
                    @class([
                        'rounded-xl px-3.5 py-1.5 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0082FF] text-white' => $tab === 'terbit',
                        'bg-white text-[var(--ink-muted)] hover:text-[var(--ink)] dark:bg-[var(--surface)]' => $tab !== 'terbit',
                    ])
                >
                    Rilis Aktif
                </a>
                <a
                    href="{{ route('pengumuman.publik.index', ['tab' => 'arsip', 'cari' => $cari]) }}"
                    @class([
                        'rounded-xl px-3.5 py-1.5 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0082FF] text-white' => $tab === 'arsip',
                        'bg-white text-[var(--ink-muted)] hover:text-[var(--ink)] dark:bg-[var(--surface)]' => $tab !== 'arsip',
                    ])
                >
                    Arsip Publik
                </a>
            </div>
        </x-card>

        @if ($daftarPengumuman->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-[var(--line)] bg-white p-10 text-center text-sm text-[var(--ink-muted)] dark:bg-[var(--surface)]">
                Belum ada pengumuman umum pada kategori ini.
            </div>
        @else
            <section class="mt-6 grid gap-4 sm:grid-cols-2" aria-label="Daftar pengumuman umum">
                @foreach ($daftarPengumuman as $item)
                    @php
                        $urlGambarPengumuman = $item->urlGambar();
                    @endphp
                    <x-card tag="article" class="flex flex-col justify-between overflow-hidden">
                        <div>
                            <a
                                href="{{ route('pengumuman.publik.show', $item) }}"
                                class="block aspect-[16/9] w-full overflow-hidden border-b border-[var(--line)] bg-[var(--bg)]/70"
                            >
                                @if ($urlGambarPengumuman)
                                    <img
                                        src="{{ $urlGambarPengumuman }}"
                                        alt="Gambar {{ $item->judul }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    >
                                @else
                                    <div class="flex h-full w-full flex-col items-center justify-center gap-2 p-4 text-center dark:bg-[var(--surface-muted)]/35">
                                        <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-xl border border-dashed border-[var(--line)] bg-white/85 text-[var(--ink-muted)]/55 dark:bg-[var(--surface)]">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                            </svg>
                                        </span>
                                        <span class="text-[11px] font-medium text-[var(--ink-muted)]/75">
                                            Gambar belum diunggah
                                        </span>
                                    </div>
                                @endif
                            </a>

                            <div class="p-5 pb-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($item->disematkan)
                                        <x-badge variant="oranye" class="font-bold">Disematkan</x-badge>
                                    @endif
                                    <x-badge variant="biru">Umum</x-badge>
                                    <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                        {{ $item->dipublikasikan_pada?->format('d M Y, H:i') }} WIB
                                    </span>
                                </div>
                                <h2 class="mt-2.5 text-base font-bold text-[var(--ink)]">{{ $item->judul }}</h2>
                                <p class="mt-1.5 line-clamp-3 text-xs leading-relaxed text-[var(--ink-muted)]">{{ $item->isi }}</p>
                            </div>
                        </div>

                        <div class="mx-5 mb-5 mt-4 flex items-center justify-between gap-2 border-t border-[var(--line)] pt-3">
                            @if ($item->path_lampiran)
                                <a href="{{ route('pengumuman.publik.lampiran', $item) }}" class="text-xs font-semibold text-[var(--orange-text)] no-underline hover:underline">
                                    Unduh Lampiran
                                </a>
                            @else
                                <span class="text-[11px] text-[var(--ink-muted)]">Tanpa lampiran</span>
                            @endif

                            <a href="{{ route('pengumuman.publik.show', $item) }}" class="text-xs font-semibold text-[var(--accent-text)] no-underline hover:underline">
                                Baca Selengkapnya &rarr;
                            </a>
                        </div>
                    </x-card>
                @endforeach
            </section>
        @endif
    </div>
@endsection
