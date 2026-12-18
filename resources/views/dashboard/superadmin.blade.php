@extends('layouts.superadmin')

@section('title', 'Dashboard Superadmin')

@section('content')
    <div x-data="{ cariLog: '' }" class="space-y-6">
        {{-- Command Header Pengawasan Superadmin --}}
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-md bg-[#0082FF]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/30">
                        Wewenang Superadmin
                    </span>
                    <span class="text-xs font-semibold text-slate-200">
                        {{ $user->labelJabatan() }}
                    </span>
                </div>
                <span class="font-mono-num text-xs font-medium text-sky-200">
                    {{ now()->format('d M Y') }}
                </span>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:p-6 lg:flex-row lg:items-center">
                <div class="min-w-0 space-y-1">
                    <h1 class="text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Selamat datang, {{ $user->name }}
                    </h1>
                    <p class="max-w-2xl text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        Pusat pengawasan keanggotaan, persetujuan hapus personel, program kerja &amp; LPJ, serta jejak audit aktivitas lintas modul.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#0082FF] px-3.5 text-xs font-semibold text-white no-underline shadow-2xs transition-colors hover:bg-[#006AD1] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        <span>Anggota &amp; Divisi</span>
                    </a>
                    <a
                        href="{{ route('proker.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Proker &amp; LPJ
                    </a>
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Kalender Agenda
                    </a>
                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Rekap Presensi
                    </a>
                </div>
            </div>
        </header>

        {{-- Antrean Persetujuan Proker & LPJ --}}
        @include('proker.partials.banner-antrean')

        {{-- Lembar Disposisi: Permintaan Penghapusan Anggota --}}
        @if (($permintaanHapusPendingCount ?? 0) > 0)
            <section
                aria-labelledby="judul-disposisi-hapus"
                class="overflow-hidden rounded-xl border border-[#FF6600]/35 border-l-4 border-l-[#FF6600] bg-white shadow-2xs"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] bg-[#FFF7F0]/60 px-4 py-3.5 sm:px-5">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-[#FFF1E6] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#C2410C]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                            Keputusan Superadmin ({{ $permintaanHapusPendingCount }} Menunggu)
                        </span>
                        <h2 id="judul-disposisi-hapus" class="mt-1 text-sm font-bold text-[var(--ink)] sm:text-base">
                            Permintaan Penghapusan Anggota dari Ketua
                        </h2>
                    </div>

                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg bg-[#0B1F3A] px-3.5 text-xs font-semibold text-white no-underline shadow-2xs transition-colors hover:bg-[#0082FF]"
                    >
                        <span>Tinjau &amp; Putuskan</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <div class="divide-y divide-[var(--line)]">
                    @foreach ($permintaanHapusPending as $permintaan)
                        @php
                            $targetAnggota = $permintaan->persetujuanable;
                        @endphp
                        <div class="flex flex-col justify-between gap-1.5 px-4 py-3 sm:flex-row sm:items-center sm:px-5">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-bold text-[var(--ink)]">
                                        {{ $targetAnggota?->name ?? 'Akun tidak ditemukan' }}
                                    </p>
                                    @if ($targetAnggota)
                                        <span class="rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2 py-0.5 text-[10px] font-semibold text-[#0060BF]">
                                            {{ $targetAnggota->labelJabatan() }}{{ $targetAnggota->divisi ? ' · '.$targetAnggota->divisi->nama : '' }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 truncate text-xs text-[var(--ink-muted)]">
                                    Alasan: {{ $permintaan->catatan ?: '-' }}
                                </p>
                            </div>
                            <span class="font-mono-num shrink-0 text-[11px] font-medium text-[var(--ink-muted)]">
                                {{ $permintaan->created_at?->diffForHumans() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 4 Kartu Metrik Pengawasan --}}
        <section aria-label="Ringkasan metrik organisasi" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#0082FF] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Pengurus &amp; Anggota</p>
                    <span class="text-xs font-semibold text-[#0060BF] transition-colors group-hover:text-[#0082FF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $totalAnggota }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Personel aktif non-superadmin</p>
            </a>

            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#FF6600] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#FF6600] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Divisi Aktif</p>
                    <span class="text-xs font-semibold text-[#C2410C]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $totalDivisi }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Unit divisi operasional biro</p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                @class([
                    'group block rounded-xl border border-[var(--line)] border-l-4 bg-white p-4 no-underline shadow-2xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]',
                    'border-l-emerald-500 hover:border-emerald-500' => ($sesiAktifCount ?? 0) > 0,
                    'border-l-slate-300 hover:border-[#0082FF]' => ($sesiAktifCount ?? 0) === 0,
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Sesi Presensi Aktif</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $sesiAktifCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">
                    {{ ($sesiAktifCount ?? 0) > 0 ? 'Sedang berlangsung saat ini' : 'Bebas absen (Pantau)' }}
                </p>
            </a>

            <a
                href="{{ route('anggota-divisi.index', ['divisi_id' => 'inti']) }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#0B1F3A] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Ketua Menjabat</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="mt-2 truncate text-base font-bold text-[var(--ink)] sm:text-lg">{{ $ketuaAktif?->name ?? 'Belum ditetapkan' }}</p>
                <p class="font-mono-num mt-1 truncate text-xs text-[var(--ink-muted)]">
                    {{ $ketuaAktif?->nim ?? '-' }} &middot; {{ $ketuaAktif?->periode_aktif ?? '-' }}
                </p>
            </a>
        </section>

        {{-- Pemantauan Live Sesi Presensi Terbuka --}}
        @if (($sesiAktifTerbuka ?? collect())->isNotEmpty())
            <section
                aria-label="Pemantauan presensi sedang berlangsung"
                class="overflow-hidden rounded-xl border border-emerald-200 border-l-4 border-l-emerald-500 bg-white shadow-2xs"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] bg-emerald-50/45 px-4 py-3 sm:px-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                            Pemantauan Presensi Live ({{ $sesiAktifCount }})
                        </span>
                        <span class="text-xs text-[var(--ink-muted)]">Pilih sesi untuk memeriksa rekap kehadiran peserta secara langsung.</span>
                    </div>
                    <a href="{{ route('absensi.index') }}" class="text-xs font-semibold text-[#0060BF] no-underline hover:underline">
                        Semua Sesi &rarr;
                    </a>
                </div>

                <div class="grid gap-3 p-4 sm:grid-cols-3 sm:p-5">
                    @foreach ($sesiAktifTerbuka as $sesiAktif)
                        @php
                            $divisiSesi = $sesiAktif->divisiEfektif();
                        @endphp
                        <a
                            href="{{ route('absensi.sesi.show', $sesiAktif) }}"
                            class="group block rounded-lg border border-[var(--line)] bg-[var(--bg)]/55 p-3.5 no-underline transition-colors hover:border-[#0082FF] hover:bg-white"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2 py-0.5 text-[10px] font-bold text-[#0060BF]">
                                    {{ $divisiSesi ? 'Divisi '.$divisiSesi->nama : 'Seluruh Biro' }}
                                </span>
                                <span class="font-mono-num text-[11px] font-semibold text-[var(--ink-muted)]">
                                    s.d. {{ $sesiAktif->waktu_tutup?->format('H:i') }} WIB
                                </span>
                            </div>
                            <p class="mt-2 truncate text-xs font-bold text-[var(--ink)] group-hover:text-[#0060BF]">
                                {{ $sesiAktif->judulTampil() }}
                            </p>
                            <p class="mt-1 text-[11px] font-semibold text-[#0060BF]">Pantau rekap &rarr;</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @include('agenda.kalender-dashboard')

        {{-- Buku Log Audit & Pengumuman Terbaru --}}
        <section class="grid gap-5 sm:gap-6 xl:grid-cols-12">
            <div class="min-w-0 overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs xl:col-span-7">
                <div class="flex flex-col justify-between gap-3 border-b border-[var(--line)] px-4 py-3.5 sm:flex-row sm:items-center sm:px-5">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--surface-muted)] text-[var(--navy)]">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-[var(--ink)] sm:text-base">Log Aktivitas Terbaru</h2>
                            <p class="text-xs text-[var(--ink-muted)]">Jejak audit perubahan terbaru lintas modul organisasi.</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @if (($logAktivitasTerbaru ?? collect())->isNotEmpty())
                            <input
                                type="search"
                                x-model="cariLog"
                                placeholder="Filter modul / pelaku..."
                                aria-label="Filter log aktivitas"
                                class="h-8 w-full rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs text-[var(--ink)] placeholder:text-[var(--ink-muted)] focus:border-[#0082FF] focus:outline-none focus:ring-2 focus:ring-[#0082FF]/20 sm:w-44"
                            >
                        @endif
                        <span class="font-mono-num shrink-0 rounded-md border border-[var(--line)] bg-[var(--bg)] px-2.5 py-1 text-xs font-semibold text-[var(--ink-muted)]">
                            {{ ($logAktivitasTerbaru ?? collect())->count() }} catatan
                        </span>
                    </div>
                </div>

                @if (($logAktivitasTerbaru ?? collect())->isEmpty())
                    <div class="px-4 py-12 text-center">
                        <p class="text-sm font-semibold text-[var(--ink)]">Belum ada aktivitas tercatat</p>
                        <p class="mt-1 text-xs text-[var(--ink-muted)]">Perubahan data lintas modul akan otomatis dicatat di sini.</p>
                    </div>
                @else
                    <div class="divide-y divide-[var(--line)]">
                        @foreach ($logAktivitasTerbaru as $log)
                            @php
                                $teksCariLog = mb_strtolower($log->modul.' '.$log->nama_pelaku_snapshot.' '.$log->labelPeranPelaku().' '.$log->ringkasanTampil());
                            @endphp
                            <div
                                data-search="{{ $teksCariLog }}"
                                x-show="cariLog.trim() === '' || $el.dataset.search.includes(cariLog.trim().toLowerCase())"
                                class="flex flex-col justify-between gap-2 px-4 py-3 transition-colors hover:bg-[var(--bg)]/60 sm:flex-row sm:items-center sm:px-5"
                            >
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#0060BF]">
                                            {{ $log->modul }}
                                        </span>
                                        <span class="truncate text-xs font-bold text-[var(--ink)]">{{ $log->nama_pelaku_snapshot }}</span>
                                        <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">({{ $log->labelPeranPelaku() }})</span>
                                    </div>
                                    <p class="break-words text-xs leading-relaxed text-[var(--ink-muted)]">
                                        {{ $log->ringkasanTampil() }}
                                    </p>
                                </div>
                                <span
                                    class="font-mono-num shrink-0 text-[11px] font-medium text-[var(--ink-muted)]"
                                    title="{{ $log->dibuat_pada?->format('d M Y, H:i:s') }}"
                                >
                                    {{ $log->dibuat_pada?->diffForHumans() ?? '-' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="min-w-0 xl:col-span-5">
                @include('dashboard.partials.pengumuman-terbaru')
            </div>
        </section>
    </div>
@endsection
