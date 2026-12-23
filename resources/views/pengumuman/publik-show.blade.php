@extends('layouts.publik')

@section('title', $pengumuman->judul.' — Pengumuman Publik')
@section('description', \Illuminate\Support\Str::limit(strip_tags($pengumuman->isi), 155))

@section('content')
    <div class="container mx-auto w-full max-w-3xl px-4 py-8 sm:px-6">
        <a href="{{ route('pengumuman.publik.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--accent-text)] no-underline hover:underline">
            &larr; Kembali ke Pengumuman Publik
        </a>

        <x-card tag="article" :gradient="true" class="mt-4 hover:shadow-sm">
            <div class="p-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge variant="biru" class="px-3 py-1 text-xs font-bold">Umum (Publik)</x-badge>
                    <x-badge variant="netral" class="px-3 py-1 text-xs">{{ $pengumuman->labelStatus() }}</x-badge>
                    <span class="font-mono-num text-xs text-[var(--ink-muted)]">
                        {{ $pengumuman->dipublikasikan_pada?->format('d M Y, H:i') }} WIB
                    </span>
                </div>

                <h1 class="mt-3 text-2xl font-bold tracking-tight text-[var(--ink)]">{{ $pengumuman->judul }}</h1>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">
                    Diterbitkan oleh {{ $pengumuman->nama_penerbit_snapshot ?: $pengumuman->nama_pembuat_snapshot }}
                </p>

                @if ($pengumuman->urlGambar())
                    <div class="mt-5 overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--bg)]">
                        <img
                            src="{{ $pengumuman->urlGambar() }}"
                            alt="Gambar {{ $pengumuman->judul }}"
                            class="max-h-[420px] w-full object-cover"
                        >
                    </div>
                @endif

                <div class="mt-6 whitespace-pre-line border-t border-[var(--line)] pt-6 text-sm leading-relaxed text-[var(--ink)]">
                    {{ $pengumuman->isi }}
                </div>

                @if ($pengumuman->path_lampiran)
                    <div class="mt-6 flex items-center justify-between gap-3 rounded-xl border border-[var(--line)] bg-[var(--bg)] p-4">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[var(--ink)]">Lampiran Berkas</p>
                            <p class="truncate text-xs text-[var(--ink-muted)]">{{ $pengumuman->nama_lampiran_asli }}</p>
                        </div>
                        <x-btn-primary :href="route('pengumuman.publik.lampiran', $pengumuman)" class="h-9 shrink-0">
                            Unduh Lampiran
                        </x-btn-primary>
                    </div>
                @endif
            </div>
        </x-card>
    </div>
@endsection
