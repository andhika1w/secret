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
                    <x-card tag="article" class="flex flex-col justify-between p-5">
                        <div>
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

                        <div class="mt-4 flex items-center justify-between gap-2 border-t border-[var(--line)] pt-3">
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
