@extends('layouts.publik')

@section('title', 'Program Kerja — Biro TI')
@section('description', 'Daftar lengkap program kerja aktif dan unggulan seluruh divisi Biro TI pada periode berjalan.')

@section('content')
    <div class="container mx-auto w-full max-w-5xl px-4 py-6 sm:px-6 sm:py-8">
        <x-card tag="section" :gradient="true" class="hover:shadow-sm">
            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center">
                <div>
                    <x-badge variant="biru" class="px-3 py-1 text-xs font-bold">PROGRAM KERJA</x-badge>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-[var(--ink)]">Program Kerja Organisasi</h1>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">Jelajahi seluruh agenda pengembangan keilmuan, riset, kaderisasi, dan pengabdian Biro TI.</p>
                </div>

                <form method="GET" action="{{ route('program.index') }}" aria-label="Pencarian program kerja" class="flex items-center gap-2">
                    @if ($kategoriAktif !== '')
                        <input type="hidden" name="kategori" value="{{ $kategoriAktif }}">
                    @endif
                    <input
                        type="text"
                        name="cari"
                        value="{{ $cari }}"
                        placeholder="Cari program kerja..."
                        aria-label="Cari program kerja"
                        class="field-input mt-0 h-10 w-48 text-xs sm:w-56"
                    >
                    <x-btn-primary type="submit">Cari</x-btn-primary>
                </form>
            </div>

            <div class="flex flex-wrap gap-2 border-t border-[var(--line)] bg-[var(--bg)]/50 px-6 py-3">
                <a
                    href="{{ route('program.index', ['cari' => $cari ?: null]) }}"
                    @class([
                        'rounded-xl px-3.5 py-1.5 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0082FF] text-white' => $kategoriAktif === '',
                        'bg-white text-[var(--ink-muted)] hover:text-[var(--ink)] dark:bg-[var(--surface)]' => $kategoriAktif !== '',
                    ])
                >
                    Semua Kategori
                </a>
                @foreach ($daftarKategori as $kat)
                    <a
                        href="{{ route('program.index', ['kategori' => $kat, 'cari' => $cari ?: null]) }}"
                        @class([
                            'rounded-xl px-3.5 py-1.5 text-xs font-semibold no-underline transition-colors',
                            'bg-[#0082FF] text-white' => $kategoriAktif === $kat,
                            'bg-white text-[var(--ink-muted)] hover:text-[var(--ink)] dark:bg-[var(--surface)]' => $kategoriAktif !== $kat,
                        ])
                    >
                        {{ $kat }}
                    </a>
                @endforeach
            </div>
        </x-card>

        @if ($daftarProgram->isEmpty())
            <div class="mt-6 rounded-2xl border border-dashed border-[var(--line)] bg-white p-10 text-center text-sm text-[var(--ink-muted)] dark:bg-[var(--surface)]">
                Belum ada program kerja yang sesuai dengan filter saat ini.
            </div>
        @else
            <section class="mt-6 grid gap-5 sm:grid-cols-2" aria-label="Daftar program kerja">
                @foreach ($daftarProgram as $program)
                    @php
                        $urlGambarProgram = $program->urlGambar();
                        $urlTautanProgram = $program->urlTautanAman();
                    @endphp
                    <x-card tag="article" class="flex flex-col justify-between overflow-hidden">
                        <div>
                            @if ($urlGambarProgram)
                                <div class="aspect-[16/10] w-full overflow-hidden border-b border-[var(--line)] bg-[var(--bg)]">
                                    <img
                                        src="{{ $urlGambarProgram }}"
                                        alt="Dokumentasi {{ $program->judul }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    >
                                </div>
                            @endif

                            <div class="p-5 pb-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge variant="biru">{{ $program->kategori }}</x-badge>
                                    @if ($program->divisi)
                                        <x-badge variant="oranye">{{ $program->divisi->nama }}</x-badge>
                                    @endif
                                    @if ($program->unggulan)
                                        <x-badge variant="netral">Unggulan</x-badge>
                                    @endif
                                    <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">{{ $program->periode }}</span>
                                </div>

                                <h2 class="mt-2.5 text-base font-bold text-[var(--ink)]">{{ $program->judul }}</h2>
                                <p class="mt-1.5 text-xs leading-relaxed text-[var(--ink-muted)]">{{ $program->ringkasan }}</p>
                            </div>
                        </div>

                        <div class="mx-5 mb-5 mt-4 flex items-center justify-between gap-2 border-t border-[var(--line)] pt-3 text-xs">
                            <span @class([
                                'inline-flex items-center gap-1.5 font-semibold',
                                'text-emerald-700 dark:text-emerald-400' => $program->status === 'berjalan',
                                'text-[var(--accent-text)]' => $program->status === 'terjadwal',
                                'text-[var(--ink-muted)]' => $program->status === 'selesai',
                            ])>
                                <span aria-hidden="true" @class([
                                    'h-2 w-2 rounded-full',
                                    'bg-emerald-500' => $program->status === 'berjalan',
                                    'bg-[#0082FF]' => $program->status === 'terjadwal',
                                    'bg-slate-400' => $program->status === 'selesai',
                                ])></span>
                                {{ $program->labelStatus() }}
                            </span>

                            @if ($urlTautanProgram)
                                <a href="{{ $urlTautanProgram }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[var(--accent-text)] no-underline hover:underline">
                                    Official Website &#8599;
                                </a>
                            @else
                                <a href="{{ route('pengumuman.publik.index') }}" class="font-semibold text-[var(--accent-text)] no-underline hover:underline">
                                    Info Pengumuman &rarr;
                                </a>
                            @endif
                        </div>
                    </x-card>
                @endforeach
            </section>
        @endif
    </div>
@endsection
