@extends('layouts.superadmin')

@section('title', 'Dashboard Superadmin')

@section('content')
    <div class="space-y-6">
        {{-- Executive Navy Hero & Pintasan Cepat --}}
        <section class="relative overflow-hidden rounded-2xl bg-[#0B1F3A] p-6 text-white shadow-[0_18px_40px_-20px_rgba(11,31,58,0.6)] sm:p-7">
            <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 h-56 w-56 rounded-full bg-[#0082FF]/25 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/3 h-48 w-48 rounded-full bg-[#FF6600]/18 blur-3xl"></div>

            <div class="relative flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#0082FF]/25 px-3 py-1 text-[11px] font-bold tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/25">
                            SUPERADMIN &middot; PENGAWAS TERTINGGI
                        </span>
                        <span class="rounded-full bg-white/10 px-2.5 py-1 text-xs font-semibold text-slate-200">
                            {{ $user->labelJabatan() }}
                        </span>
                        <span class="font-mono-num text-xs text-slate-300">
                            &bull; {{ now()->format('d M Y') }}
                        </span>
                    </div>

                    <h1 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        Selamat datang, {{ $user->name }}
                    </h1>
                    <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-300">
                        Pusat pengawasan keanggotaan, persetujuan hapus anggota, kalender kegiatan, dan jejak aktivitas lintas modul.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white no-underline shadow-sm transition-colors duration-200 hover:bg-[#006AD1]"
                    >
                        <span>Anggota &amp; Divisi</span>
                    </a>
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Kalender Agenda
                    </a>
                    <a
                        href="{{ route('pengumuman.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Pengumuman
                    </a>
                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-white/15 bg-white/10 px-3.5 text-xs font-semibold text-white no-underline transition-colors duration-200 hover:bg-white/20"
                    >
                        Rekap Presensi
                    </a>
                </div>
            </div>
        </section>

        {{-- Alert Strip: Antrean Persetujuan Proker & LPJ --}}
        @include('proker.partials.banner-antrean')

        {{-- Alert Strip: Antrean Persetujuan Tertunda --}}
        @if (($permintaanHapusPendingCount ?? 0) > 0)
            <section class="rounded-2xl border border-[#FF6600]/35 bg-[#FFF7F0] p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#FF6600]/20 pb-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#C2410C]">
                            Memerlukan Keputusan Superadmin ({{ $permintaanHapusPendingCount }} Menunggu)
                        </p>
                        <h2 class="mt-0.5 text-base font-bold text-[var(--ink)]">
                            Permintaan Penghapusan Anggota dari Ketua
                        </h2>
                    </div>
                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="inline-flex h-9 shrink-0 cursor-pointer items-center rounded-xl bg-[#FF6600] px-4 text-xs font-semibold text-white no-underline shadow-sm transition-colors duration-200 hover:bg-[#EA580C]"
                    >
                        Tinjau &amp; Putuskan &rarr;
                    </a>
                </div>

                <div class="mt-3 divide-y divide-[#FF6600]/15">
                    @foreach ($permintaanHapusPending as $permintaan)
                        @php
                            $targetAnggota = $permintaan->persetujuanable;
                        @endphp
                        <div class="flex flex-col justify-between gap-1.5 py-2.5 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[var(--ink)]">
                                    {{ $targetAnggota?->name ?? 'Akun tidak ditemukan' }}
                                    @if ($targetAnggota)
                                        <span class="ml-1.5 rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-[#0060BF]">
                                            {{ $targetAnggota->labelJabatan() }}
                                            @if ($targetAnggota->divisi)
                                                &middot; {{ $targetAnggota->divisi->nama }}
                                            @endif
                                        </span>
                                    @endif
                                </p>
                                <p class="truncate text-xs text-[var(--ink-muted)]">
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

        {{-- 4-Column Bento KPI Strip --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Pengurus &amp; Anggota</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0082FF]/10 text-[#0060BF]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $totalAnggota }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Personel aktif non-superadmin</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Divisi Aktif</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FF6600]/12 text-[#C2410C]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M2 4.25A2.25 2.25 0 0 1 4.25 2h3.5A2.25 2.25 0 0 1 10 4.25v3.5A2.25 2.25 0 0 1 7.75 10h-3.5A2.25 2.25 0 0 1 2 7.75v-3.5Zm10 0A2.25 2.25 0 0 1 14.25 2h1.5A2.25 2.25 0 0 1 18 4.25v3.5A2.25 2.25 0 0 1 15.75 10h-1.5A2.25 2.25 0 0 1 12 7.75v-3.5ZM2 14.25A2.25 2.25 0 0 1 4.25 12h1.5A2.25 2.25 0 0 1 8 14.25v1.5A2.25 2.25 0 0 1 5.75 18h-1.5A2.25 2.25 0 0 1 2 15.75v-1.5Zm10 0A2.25 2.25 0 0 1 14.25 12h1.5A2.25 2.25 0 0 1 18 14.25v1.5A2.25 2.25 0 0 1 15.75 18h-1.5A2.25 2.25 0 0 1 12 15.75v-1.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $totalDivisi }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>Unit divisi operasional biro</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Sesi Presensi Aktif</p>
                    <span @class([
                        'flex h-9 w-9 items-center justify-center rounded-xl',
                        'bg-emerald-100 text-emerald-700' => ($sesiAktifCount ?? 0) > 0,
                        'bg-slate-100 text-slate-600' => ($sesiAktifCount ?? 0) === 0,
                    ])>
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="font-mono-num mt-3 text-3xl font-bold text-[var(--ink)]">{{ $sesiAktifCount ?? 0 }}</p>
                <p class="mt-1 flex items-center justify-between text-xs text-[var(--ink-muted)]">
                    <span>{{ ($sesiAktifCount ?? 0) > 0 ? 'Sedang berlangsung saat ini' : 'Bebas absen (Pantau)' }}</span>
                    <span class="font-semibold text-[#0060BF] opacity-0 transition-opacity group-hover:opacity-100">&rarr;</span>
                </p>
            </a>

            <a
                href="{{ route('anggota-divisi.index', ['divisi_id' => 'inti']) }}"
                class="group block cursor-pointer rounded-2xl border border-[var(--line)] bg-white p-5 no-underline shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[#0082FF]/50 hover:shadow-md"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Ketua Menjabat</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0B1F3A]/8 text-[#0B1F3A]">
                        <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3.465 14.493a1.23 1.23 0 0 0 .41 1.412A9.957 9.957 0 0 0 10 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 0 0-13.074.003Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 truncate text-base font-bold text-[var(--ink)]">{{ $ketuaAktif?->name ?? 'Belum ditetapkan' }}</p>
                <p class="font-mono-num mt-1 truncate text-xs text-[var(--ink-muted)]">
                    NIM: {{ $ketuaAktif?->nim ?? '-' }} &middot; {{ $ketuaAktif?->periode_aktif ?? '-' }}
                </p>
            </a>
        </section>

        {{-- Live Strip: Sesi Presensi Sedang Berlangsung --}}
        @if (($sesiAktifTerbuka ?? collect())->isNotEmpty())
            <section class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                            Pemantauan Presensi Live ({{ $sesiAktifCount }})
                        </span>
                        <span class="text-xs text-[var(--ink-muted)]">Klik sesi untuk meninjau kehadiran peserta.</span>
                    </div>
                    <a href="{{ route('absensi.index') }}" class="text-xs font-semibold text-[#0060BF] no-underline hover:underline">
                        Semua Sesi &rarr;
                    </a>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    @foreach ($sesiAktifTerbuka as $sesiAktif)
                        @php
                            $divisiSesi = $sesiAktif->divisiEfektif();
                        @endphp
                        <a
                            href="{{ route('absensi.sesi.show', $sesiAktif) }}"
                            class="block cursor-pointer rounded-xl border border-emerald-200 bg-white p-3.5 no-underline transition-colors duration-200 hover:border-[#0082FF]"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[10px] font-bold text-[#0060BF]">
                                    {{ $divisiSesi ? 'Divisi '.$divisiSesi->nama : 'Seluruh Biro' }}
                                </span>
                                <span class="font-mono-num text-[11px] font-semibold text-[var(--ink-muted)]">
                                    s.d. {{ $sesiAktif->waktu_tutup?->format('H:i') }} WIB
                                </span>
                            </div>
                            <p class="mt-2 truncate text-xs font-bold text-[var(--ink)]">{{ $sesiAktif->judulTampil() }}</p>
                            <p class="mt-0.5 text-[11px] font-semibold text-[#0060BF]">Pantau rekap &rarr;</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @include('agenda.kalender-dashboard')

        {{-- Bottom Asymmetric Bento Grid --}}
        <section class="grid gap-5 sm:gap-6 xl:grid-cols-12">
            <div class="min-w-0 rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm sm:p-6 xl:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#0B1F3A]/8 text-[#0B1F3A]">
                            <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-[var(--ink)]">Log Aktivitas Terbaru</h2>
                            <p class="text-xs text-[var(--ink-muted)]">Jejak audit perubahan terbaru lintas modul organisasi.</p>
                        </div>
                    </div>
                    <span class="font-mono-num shrink-0 rounded-lg bg-[var(--surface-muted)] px-2.5 py-1 text-xs font-semibold text-[var(--ink-muted)]">
                        {{ ($logAktivitasTerbaru ?? collect())->count() }} catatan
                    </span>
                </div>

                @if (($logAktivitasTerbaru ?? collect())->isEmpty())
                    <p class="py-10 text-center text-sm text-[var(--ink-muted)]">
                        Belum ada aktivitas yang tercatat pada log sistem.
                    </p>
                @else
                    <div class="mt-2 divide-y divide-[var(--line)]">
                        @foreach ($logAktivitasTerbaru as $log)
                            <div class="flex flex-col justify-between gap-2 py-3 sm:flex-row sm:items-center">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#0060BF]">
                                            {{ $log->modul }}
                                        </span>
                                        <span class="truncate text-xs font-bold text-[var(--ink)]">{{ $log->nama_pelaku_snapshot }}</span>
                                        <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">({{ $log->labelPeranPelaku() }})</span>
                                    </div>
                                    <p class="break-words text-xs leading-relaxed text-[var(--ink-muted)]">
                                        {{ $log->ringkasanTampil() }}
                                    </p>
                                </div>
                                <span class="font-mono-num shrink-0 text-[11px] font-medium text-[var(--ink-muted)]" title="{{ $log->dibuat_pada?->format('d M Y, H:i:s') }}">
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
