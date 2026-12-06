@extends('layouts.app')

@section('title', 'Konten Landing Page')

@section('content')
    <div class="space-y-6">
        {{-- Header Modul --}}
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm">
            <div aria-hidden="true" class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div class="min-w-0">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">
                        Manajemen Situs Publik
                    </span>
                    <h1 class="mt-1 text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Konten Landing Page
                    </h1>
                    <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        Kelola program publik, testimoni anggota, pertanyaan umum (FAQ), dan daftar pelanggan buletin yang tampil di situs publik Biro TI.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('beranda') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-4 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:bg-white hover:text-[#0060BF]"
                    >
                        <span>Lihat Beranda</span>
                        <span aria-hidden="true">&#8599;</span>
                    </a>
                    <a
                        href="{{ route('program.index') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                    >
                        <span>Halaman Program</span>
                        <span aria-hidden="true">&#8599;</span>
                    </a>
                </div>
            </div>
        </section>

        {{-- Ringkasan 5 Kartu Metrik --}}
        <section aria-label="Ringkasan konten publik" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <a
                href="{{ route('konten-publik.index', ['tab' => 'program']) }}"
                @class([
                    'rounded-2xl border bg-white p-4 no-underline shadow-sm transition-all hover:shadow-md',
                    'border-[#0082FF] ring-2 ring-[#0082FF]/15' => $tabAktif === 'program',
                    'border-[var(--line)]' => $tabAktif !== 'program',
                ])
            >
                <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Program Publik</p>
                <p class="font-mono-num mt-2 text-2xl font-extrabold text-[var(--navy)]">{{ $ringkasan['program_total'] }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">{{ $ringkasan['program_aktif'] }} tampil aktif</p>
            </a>

            <a
                href="{{ route('konten-publik.index', ['tab' => 'buku']) }}"
                @class([
                    'rounded-2xl border bg-white p-4 no-underline shadow-sm transition-all hover:shadow-md',
                    'border-[#0082FF] ring-2 ring-[#0082FF]/15' => $tabAktif === 'buku',
                    'border-[var(--line)]' => $tabAktif !== 'buku',
                ])
            >
                <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Buku Periode</p>
                <p class="font-mono-num mt-2 text-2xl font-extrabold text-[var(--navy)]">{{ $ringkasan['buku_total'] }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">{{ $ringkasan['buku_aktif'] }} edisi publik</p>
            </a>

            <a
                href="{{ route('konten-publik.index', ['tab' => 'testimoni']) }}"
                @class([
                    'rounded-2xl border bg-white p-4 no-underline shadow-sm transition-all hover:shadow-md',
                    'border-[#0082FF] ring-2 ring-[#0082FF]/15' => $tabAktif === 'testimoni',
                    'border-[var(--line)]' => $tabAktif !== 'testimoni',
                ])
            >
                <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Testimoni</p>
                <p class="font-mono-num mt-2 text-2xl font-extrabold text-[var(--navy)]">{{ $ringkasan['testimoni_total'] }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">{{ $ringkasan['testimoni_aktif'] }} tampil aktif</p>
            </a>

            <a
                href="{{ route('konten-publik.index', ['tab' => 'faq']) }}"
                @class([
                    'rounded-2xl border bg-white p-4 no-underline shadow-sm transition-all hover:shadow-md',
                    'border-[#0082FF] ring-2 ring-[#0082FF]/15' => $tabAktif === 'faq',
                    'border-[var(--line)]' => $tabAktif !== 'faq',
                ])
            >
                <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Pertanyaan Umum (FAQ)</p>
                <p class="font-mono-num mt-2 text-2xl font-extrabold text-[var(--navy)]">{{ $ringkasan['faq_total'] }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">{{ $ringkasan['faq_aktif'] }} tampil aktif</p>
            </a>

            <a
                href="{{ route('konten-publik.index', ['tab' => 'subscriber']) }}"
                @class([
                    'rounded-2xl border bg-white p-4 no-underline shadow-sm transition-all hover:shadow-md',
                    'border-[#0082FF] ring-2 ring-[#0082FF]/15' => $tabAktif === 'subscriber',
                    'border-[var(--line)]' => $tabAktif !== 'subscriber',
                ])
            >
                <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Pelanggan Buletin</p>
                <p class="font-mono-num mt-2 text-2xl font-extrabold text-[var(--navy)]">{{ $ringkasan['subscriber_total'] }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">{{ $ringkasan['subscriber_aktif'] }} surel aktif</p>
            </a>
        </section>

        {{-- Navigasi Tab Utama --}}
        <nav aria-label="Kategori konten publik" class="flex flex-wrap gap-2 rounded-2xl border border-[var(--line)] bg-white p-2 shadow-sm">
            @php
                $daftarTab = [
                    'program' => ['label' => 'Program Publik', 'jumlah' => $ringkasan['program_total']],
                    'buku' => ['label' => 'Buku Periode', 'jumlah' => $ringkasan['buku_total']],
                    'testimoni' => ['label' => 'Testimoni', 'jumlah' => $ringkasan['testimoni_total']],
                    'faq' => ['label' => 'FAQ', 'jumlah' => $ringkasan['faq_total']],
                    'subscriber' => ['label' => 'Pelanggan Buletin', 'jumlah' => $ringkasan['subscriber_total']],
                ];
            @endphp

            @foreach ($daftarTab as $kunciTab => $infoTab)
                <a
                    href="{{ route('konten-publik.index', ['tab' => $kunciTab]) }}"
                    @class([
                        'inline-flex h-10 items-center gap-2 rounded-xl px-4 text-xs font-bold no-underline transition-colors',
                        'bg-[#0082FF] text-white shadow-sm' => $tabAktif === $kunciTab,
                        'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]' => $tabAktif !== $kunciTab,
                    ])
                >
                    <span>{{ $infoTab['label'] }}</span>
                    <span @class([
                        'font-mono-num rounded-full px-2 py-0.5 text-[10px]',
                        'bg-white/20 text-white' => $tabAktif === $kunciTab,
                        'bg-[var(--surface-muted)] text-[var(--ink-muted)]' => $tabAktif !== $kunciTab,
                    ])>
                        {{ $infoTab['jumlah'] }}
                    </span>
                </a>
            @endforeach
        </nav>

        {{-- Konten Tab Aktif --}}
        @if ($tabAktif === 'program')
            @include('konten-publik.partials.program')
        @elseif ($tabAktif === 'buku')
            @include('konten-publik.partials.buku')
        @elseif ($tabAktif === 'testimoni')
            @include('konten-publik.partials.testimoni')
        @elseif ($tabAktif === 'faq')
            @include('konten-publik.partials.faq')
        @else
            @include('konten-publik.partials.subscriber')
        @endif
    </div>
@endsection
