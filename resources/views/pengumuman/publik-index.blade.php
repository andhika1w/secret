@extends('layouts.publik')

@section('title', 'Pengumuman Publik — Biro TI')
@section('description', 'Papan informasi resmi Biro TI: pengumuman umum yang sedang berlaku serta arsip publikasi kegiatan.')

@section('content')
    {{-- Banner Navy Gelap --}}
    <section class="relative overflow-hidden bg-[#0B1F3A] text-white">
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-24 h-72 w-72 rounded-full bg-[#0082FF]/20 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-24 h-64 w-64 rounded-full bg-[#FF6600]/15 blur-3xl"></div>

        <div class="container relative mx-auto w-full max-w-5xl px-4 py-10 sm:px-6 sm:py-12">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/8 px-3 py-1 text-[11px] font-bold uppercase tracking-[0.14em] text-sky-200">
                        <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                        <span>Informasi Resmi</span>
                    </div>
                    <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-white sm:text-4xl">
                        Pengumuman Umum
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-sky-100/80">
                        Rilis resmi Biro Teknik Informatika yang aktif berlaku maupun arsip kegiatan terdahulu.
                    </p>
                </div>

                {{-- Kotak Pencarian Menyatu --}}
                <form
                    method="GET"
                    action="{{ route('pengumuman.publik.index') }}"
                    aria-label="Pencarian pengumuman publik"
                    class="flex w-full items-center gap-2 lg:w-auto"
                >
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="relative min-w-0 flex-1 lg:w-64">
                        <svg aria-hidden="true" class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-sky-200/70" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                        </svg>
                        <input
                            type="search"
                            name="cari"
                            value="{{ $cari }}"
                            placeholder="Cari pengumuman..."
                            aria-label="Cari pengumuman publik"
                            class="h-10 w-full rounded-xl border border-white/20 bg-white/10 pr-3 pl-10 text-xs text-white placeholder:text-sky-200/65 focus:border-[#38BDF8] focus:bg-white/15 focus:outline-none"
                        >
                    </div>
                    <button
                        type="submit"
                        class="inline-flex h-10 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-[#0082FF] px-4 text-xs font-bold text-white transition-colors hover:bg-[#006AD1]"
                    >
                        Cari
                    </button>
                </form>
            </div>

            {{-- Tab Kategori di Dalam Banner --}}
            <div class="mt-7 flex flex-wrap items-center justify-between gap-3 border-t border-white/12 pt-5">
                <nav aria-label="Kategori pengumuman" class="inline-flex rounded-xl border border-white/15 bg-white/8 p-1">
                    <a
                        href="{{ route('pengumuman.publik.index', ['tab' => 'terbit', 'cari' => $cari]) }}"
                        @class([
                            'rounded-lg px-4 py-1.5 text-xs font-bold no-underline transition-colors',
                            'bg-[#0082FF] text-white shadow-xs' => $tab === 'terbit',
                            'text-sky-100/80 hover:text-white' => $tab !== 'terbit',
                        ])
                    >
                        Rilis Aktif
                    </a>
                    <a
                        href="{{ route('pengumuman.publik.index', ['tab' => 'arsip', 'cari' => $cari]) }}"
                        @class([
                            'rounded-lg px-4 py-1.5 text-xs font-bold no-underline transition-colors',
                            'bg-[#0082FF] text-white shadow-xs' => $tab === 'arsip',
                            'text-sky-100/80 hover:text-white' => $tab !== 'arsip',
                        ])
                    >
                        Arsip Publik
                    </a>
                </nav>

                <div class="flex items-center gap-3 text-xs text-sky-100/80">
                    @if ($cari !== '')
                        <span>
                            Hasil untuk <strong class="text-white">&ldquo;{{ $cari }}&rdquo;</strong>
                        </span>
                        <a
                            href="{{ route('pengumuman.publik.index', ['tab' => $tab]) }}"
                            class="font-semibold text-[#FF9B4D] no-underline hover:underline"
                        >
                            Reset
                        </a>
                    @else
                        <span class="font-mono-num">
                            {{ $daftarPengumuman->count() }} pengumuman
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Daftar Pengumuman Horizontal --}}
    <div class="container mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 sm:py-10">
        @if ($daftarPengumuman->isEmpty())
            <div class="rounded-xl border border-dashed border-[var(--line)] bg-white px-6 py-14 text-center">
                <p class="text-sm font-semibold text-[var(--navy)]">
                    Belum ada pengumuman umum pada kategori ini.
                </p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">
                    @if ($cari !== '')
                        Coba gunakan kata kunci lain atau lihat seluruh rilis yang tersedia.
                    @else
                        Pengumuman terbaru yang diterbitkan untuk publik akan tampil di sini.
                    @endif
                </p>
            </div>
        @else
            <section class="space-y-4" aria-label="Daftar pengumuman umum">
                @foreach ($daftarPengumuman as $item)
                    @php
                        $urlGambarPengumuman = $item->urlGambar();
                    @endphp
                    <article class="group flex flex-col overflow-hidden rounded-xl border border-[var(--line)] bg-white transition-colors hover:border-[#0082FF]/50 sm:flex-row">
                        <a
                            href="{{ route('pengumuman.publik.show', $item) }}"
                            class="relative block aspect-[16/9] w-full shrink-0 overflow-hidden border-b border-[var(--line)] bg-[#F1F5F9] sm:aspect-auto sm:w-64 sm:border-r sm:border-b-0 md:w-72"
                        >
                            @if ($urlGambarPengumuman)
                                <img
                                    src="{{ $urlGambarPengumuman }}"
                                    alt="Gambar {{ $item->judul }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                                >
                            @else
                                <div class="flex h-full min-h-[160px] w-full flex-col items-center justify-center gap-2 p-5 text-center">
                                    <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-xl border border-dashed border-[var(--line)] bg-white text-[var(--ink-muted)]/50">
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

                        <div class="flex min-w-0 flex-1 flex-col justify-between p-5 sm:p-6">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($item->disematkan)
                                        <span class="inline-flex items-center rounded-md bg-[#FF6600]/10 px-2 py-0.5 text-[11px] font-bold text-[#C2410C]">
                                            Disematkan
                                        </span>
                                    @endif
                                    <span class="inline-flex items-center rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-semibold text-[#0060BF]">
                                        Umum
                                    </span>
                                    <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                        {{ $item->dipublikasikan_pada?->format('d M Y, H:i') }} WIB
                                    </span>
                                </div>

                                <h2 class="mt-2.5 text-base font-extrabold tracking-tight text-[var(--navy)] sm:text-lg">
                                    <a
                                        href="{{ route('pengumuman.publik.show', $item) }}"
                                        class="text-inherit no-underline transition-colors group-hover:text-[#0060BF]"
                                    >
                                        {{ $item->judul }}
                                    </a>
                                </h2>

                                <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-[var(--ink-muted)] sm:line-clamp-3 sm:text-[13px]">
                                    {{ $item->isi }}
                                </p>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] pt-3.5">
                                @if ($item->path_lampiran)
                                    <a
                                        href="{{ route('pengumuman.publik.lampiran', $item) }}"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#C2410C] no-underline hover:underline"
                                    >
                                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                            <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z" />
                                            <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                                        </svg>
                                        <span>Unduh Lampiran</span>
                                    </a>
                                @else
                                    <span></span>
                                @endif

                                <a
                                    href="{{ route('pengumuman.publik.show', $item) }}"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[var(--accent-text)] no-underline transition-colors hover:text-[#0082FF]"
                                >
                                    <span>Baca Selengkapnya</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection
