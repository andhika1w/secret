@extends('layouts.app')

@section('title', 'Dashboard Ketua Divisi')

@section('content')
    <div class="space-y-6">
        @include('absensi._banner-wajib')

        {{-- Hero Header Divisi (#FFFFFF dengan aksen #0082FF & #FF6600) --}}
        <section class="relative overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_14px_36px_-18px_rgba(0,130,255,0.2)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-5 p-6 sm:flex-row sm:items-center sm:p-7">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-bold tracking-wide text-[#0060BF]">
                            DIVISI {{ strtoupper($user->divisi?->kode ?? 'UMUM') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FF6600]/10 px-3 py-1 text-xs font-semibold text-[#C2410C]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                            Isolasi Per Divisi Aktif
                        </span>
                    </div>

                    <h1 class="text-2xl font-bold tracking-tight text-[var(--ink)] sm:text-3xl">
                        Halo, {{ $user->name }}
                    </h1>
                    <p class="max-w-2xl text-sm text-[var(--ink-muted)]">
                        {{ $user->divisi?->deskripsi ?? 'Kelola program kerja, usulan agenda, LPJ, dan pantau keaktifan anggota divisi Anda.' }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-3 self-start rounded-xl border border-[var(--line)] bg-[var(--bg)] px-4 py-3 sm:self-center">
                    <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-[#0082FF] text-white shadow-sm">
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M4.25 2A2.25 2.25 0 0 0 2 4.25v11.5A2.25 2.25 0 0 0 4.25 18h11.5A2.25 2.25 0 0 0 18 15.75V4.25A2.25 2.25 0 0 0 15.75 2H4.25Zm4.03 6.28a.75.75 0 0 0-1.06-1.06L4.97 9.47a.75.75 0 0 0 0 1.06l2.25 2.25a.75.75 0 0 0 1.06-1.06L6.56 10l1.72-1.72Zm3.44-1.06a.75.75 0 1 0-1.06 1.06L12.44 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06l2.25-2.25a.75.75 0 0 0 0-1.06l-2.25-2.25Z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Divisi Aktif</p>
                        <p class="text-sm font-bold text-[var(--ink)]">{{ $user->divisi?->nama ?? 'Belum ditetapkan' }}</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Kartu Ringkasan (Grid Konsisten) --}}
        <section class="grid gap-5 sm:grid-cols-3">
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Anggota Divisi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0082FF]/10 text-[#0082FF]">
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 font-mono-num text-3xl font-bold text-[var(--ink)]">{{ $anggotaDivisi }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Pengurus &amp; anggota aktif divisi</p>
            </div>

            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Proker &amp; LPJ</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#FF6600]/10 text-[#FF6600]">
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 0 0 3 3.5v13A1.5 1.5 0 0 0 4.5 18h11a1.5 1.5 0 0 0 1.5-1.5V7.621a1.5 1.5 0 0 0-.44-1.06l-4.12-4.122A1.5 1.5 0 0 0 11.378 2H4.5Zm2.25 8.5a.75.75 0 0 0 0 1.5h6.5a.75.75 0 0 0 0-1.5h-6.5Zm0 3a.75.75 0 0 0 0 1.5h6.5a.75.75 0 0 0 0-1.5h-6.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-lg font-bold text-[var(--ink)]">Alur Berjenjang</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">BHP &rarr; Ketua &rarr; Pembimbing &rarr; Kaprodi</p>
            </div>

            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Presensi Divisi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0082FF]/10 text-[#0082FF]">
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </div>
                <p class="mt-3 text-lg font-bold text-[var(--ink)]">Siap Rilis 1A</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Rekap kehadiran khusus divisi sendiri</p>
            </div>
        </section>

        {{-- Konten Utama 2 Kolom --}}
        <section class="grid gap-6 lg:grid-cols-12">
            {{-- Daftar Anggota Divisi --}}
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm lg:col-span-7">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                    <div>
                        <h2 class="text-base font-bold text-[var(--ink)]">Anggota Divisi {{ $user->divisi?->nama ?? '' }}</h2>
                        <p class="text-xs text-[var(--ink-muted)]">Hanya menampilkan personel yang terdaftar pada divisi Anda.</p>
                    </div>
                    <span class="font-mono-num rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-xs font-semibold text-[#0060BF]">
                        {{ $anggotaDivisi }} orang
                    </span>
                </div>

                @if ($daftarAnggotaDivisi->isEmpty())
                    <p class="py-8 text-center text-sm text-[var(--ink-muted)]">
                        Belum ada anggota terdaftar pada divisi ini.
                    </p>
                @else
                    <div class="mt-4 divide-y divide-[var(--line)]">
                        @foreach ($daftarAnggotaDivisi as $anggota)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[var(--surface-muted)] text-xs font-bold text-[var(--navy)]">
                                        {{ strtoupper(mb_substr($anggota->name, 0, 2)) }}
                                    </span>
                                    <div>
                                        <p class="text-sm font-semibold text-[var(--ink)]">{{ $anggota->name }}</p>
                                        <p class="font-mono-num text-xs text-[var(--ink-muted)]">NIM: {{ $anggota->nim ?? '-' }}</p>
                                    </div>
                                </div>
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-[#FF6600]/12 text-[#C2410C]' => $anggota->peran === \App\Enums\Peran::KetuaDivisi,
                                    'bg-[#0082FF]/10 text-[#0060BF]' => $anggota->peran !== \App\Enums\Peran::KetuaDivisi,
                                ])>
                                    {{ $anggota->labelJabatan() }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Ruang Kerja & Alur Persetujuan --}}
            <div class="space-y-4 rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm lg:col-span-5">
                <div class="border-b border-[var(--line)] pb-4">
                    <h2 class="text-base font-bold text-[var(--ink)]">Ruang Kerja Divisi</h2>
                    <p class="text-xs text-[var(--ink-muted)]">Modul yang akan aktif bertahap sesuai fase rilis.</p>
                </div>

                <div class="space-y-3">
                    <div class="flex items-start gap-3 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-3.5">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#0082FF] text-xs font-bold text-white">1</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-[var(--ink)]">Usulan Agenda Divisi</p>
                                <span class="rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-semibold text-[#0060BF]">Rilis 1A</span>
                            </div>
                            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Ajukan kegiatan divisi untuk diverifikasi BHP dan disetujui berjenjang.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-3.5">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#FF6600] text-xs font-bold text-white">2</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-[var(--ink)]">Program Kerja &amp; LPJ</p>
                                <span class="rounded-md bg-[#FF6600]/12 px-2 py-0.5 text-[11px] font-semibold text-[#C2410C]">Rilis 1B</span>
                            </div>
                            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Susun proker divisi dan unggah LPJ setelah proker disetujui Kaprodi.</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-3.5">
                        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#0082FF] text-xs font-bold text-white">3</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-[var(--ink)]">Pengumuman &amp; Arsip Divisi</p>
                                <span class="rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-semibold text-[#0060BF]">Fase 2</span>
                            </div>
                            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Bagikan informasi dan dokumen internal khusus anggota divisi.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
