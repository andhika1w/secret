@extends('layouts.ketua-divisi')

@section('title', 'Dashboard Ketua Divisi')

@section('content')
    <div x-data="{ cariAnggota: '' }" class="space-y-6">
        @include('absensi._banner-wajib')
        @include('proker.partials.banner-antrean')

        {{-- Command Header Ruang Koordinasi Divisi --}}
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-md bg-[#0082FF]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/30">
                        Divisi {{ strtoupper($user->divisi?->kode ?? 'UMUM') }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-md bg-[#FF6600]/25 px-2 py-0.5 text-[11px] font-semibold text-orange-200 ring-1 ring-inset ring-orange-300/30">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                        Isolasi Per Divisi Aktif
                    </span>
                </div>
                <span class="font-mono-num text-xs font-medium text-sky-200">
                    {{ now()->format('d M Y') }}
                </span>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:p-6 lg:flex-row lg:items-center">
                <div class="min-w-0 space-y-1">
                    <h1 class="text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Halo, {{ $user->name }}
                    </h1>
                    <p class="max-w-2xl text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        {{ $user->divisi?->deskripsi ?? 'Kelola pengajuan program kerja & LPJ, jadwal rapat divisi, serta pantau kehadiran anggota divisi Anda.' }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('proker.index') }}"
                        class="inline-flex h-9 items-center rounded-lg bg-[#0082FF] px-3.5 text-xs font-semibold text-white no-underline shadow-2xs transition-colors hover:bg-[#006AD1] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Proker &amp; LPJ
                    </a>
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        + Tambah Agenda
                    </a>
                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Daftar Anggota
                    </a>
                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                    >
                        Presensi
                    </a>
                </div>
            </div>
        </header>

        {{-- 4 Kartu Metrik Divisi --}}
        <section aria-label="Ringkasan metrik divisi" class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <a
                href="{{ route('anggota-divisi.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#0082FF] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Anggota Divisi</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $anggotaDivisi }}</p>
                <p class="mt-1 truncate text-xs text-[var(--ink-muted)]">Personel divisi {{ $user->divisi?->nama ?? '-' }}</p>
            </a>

            <a
                href="{{ route('agenda.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#FF6600] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#FF6600] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Agenda Mendatang</p>
                    <span class="text-xs font-semibold text-[#C2410C]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $agendaMendatangCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Jadwal biro &amp; divisi</p>
            </a>

            <a
                href="{{ route('absensi.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-emerald-500 bg-white p-4 no-underline shadow-2xs transition-colors hover:border-emerald-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Kehadiran Saya</p>
                    <span class="text-xs font-semibold text-emerald-700" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $riwayatHadirCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Rekap &amp; presensi divisi</p>
            </a>

            <a
                href="{{ route('pengumuman.index') }}"
                class="group block rounded-xl border border-[var(--line)] border-l-4 border-l-[#0B1F3A] bg-white p-4 no-underline shadow-2xs transition-colors hover:border-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Pengumuman Aktif</p>
                    <span class="text-xs font-semibold text-[#0060BF]" aria-hidden="true">&rarr;</span>
                </div>
                <p class="font-mono-num mt-2 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $pengumumanAktifCount ?? 0 }}</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Publikasi yang terlihat</p>
            </a>
        </section>

        @include('agenda.kalender-dashboard')

        {{-- Tabel Personel Divisi & Pengumuman Terbaru --}}
        <section class="grid gap-5 sm:gap-6 xl:grid-cols-12">
            <div class="min-w-0 overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs xl:col-span-7">
                <div class="flex flex-col justify-between gap-3 border-b border-[var(--line)] px-4 py-3.5 sm:flex-row sm:items-center sm:px-5">
                    <div>
                        <h2 class="text-sm font-bold text-[var(--ink)] sm:text-base">
                            Anggota Divisi {{ $user->divisi?->nama ?? '' }}
                        </h2>
                        <p class="text-xs text-[var(--ink-muted)]">Hanya menampilkan personel aktif pada divisi Anda.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($daftarAnggotaDivisi->isNotEmpty())
                            <input
                                type="search"
                                x-model="cariAnggota"
                                placeholder="Cari nama atau NIM..."
                                aria-label="Cari anggota divisi"
                                class="h-8 w-full rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs text-[var(--ink)] placeholder:text-[var(--ink-muted)] focus:border-[#0082FF] focus:outline-none focus:ring-2 focus:ring-[#0082FF]/20 sm:w-40"
                            >
                        @endif
                        <span class="font-mono-num shrink-0 rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2.5 py-1 text-xs font-bold text-[#0060BF]">
                            {{ $anggotaDivisi }} orang
                        </span>
                        <a
                            href="{{ route('anggota-divisi.index') }}"
                            class="inline-flex h-8 shrink-0 items-center gap-1 rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                        >
                            <span>Detail</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>

                @if ($daftarAnggotaDivisi->isEmpty())
                    <div class="px-4 py-12 text-center">
                        <p class="text-sm font-semibold text-[var(--ink)]">Belum ada anggota terdaftar</p>
                        <p class="mt-1 text-xs text-[var(--ink-muted)]">Personel divisi yang terdaftar akan muncul di tabel ini.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead>
                                <tr class="border-b border-[var(--line)] bg-[var(--bg)]/70 text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">
                                    <th class="px-4 py-2.5 sm:px-5">Personel</th>
                                    <th class="px-3 py-2.5">NIM</th>
                                    <th class="px-4 py-2.5 text-right sm:px-5">Jabatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--line)]">
                                @foreach ($daftarAnggotaDivisi as $anggota)
                                    @php
                                        $teksCariAnggota = mb_strtolower($anggota->name.' '.($anggota->nim ?? '').' '.$anggota->labelJabatan());
                                    @endphp
                                    <tr
                                        data-search="{{ $teksCariAnggota }}"
                                        x-show="cariAnggota.trim() === '' || $el.dataset.search.includes(cariAnggota.trim().toLowerCase())"
                                        class="transition-colors hover:bg-[var(--bg)]/60"
                                    >
                                        <td class="px-4 py-3 align-middle sm:px-5">
                                            <div class="flex items-center gap-2.5">
                                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[var(--line)] bg-[var(--surface-muted)] text-[11px] font-bold text-[var(--navy)]">
                                                    {{ strtoupper(mb_substr($anggota->name, 0, 2)) }}
                                                </span>
                                                <span class="truncate text-sm font-semibold text-[var(--ink)]">{{ $anggota->name }}</span>
                                            </div>
                                        </td>
                                        <td class="font-mono-num px-3 py-3 align-middle text-[var(--ink-muted)]">
                                            {{ $anggota->nim ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-right align-middle sm:px-5">
                                            <span @class([
                                                'inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold',
                                                'border-[#FF6600]/25 bg-[#FFF1E6] text-[#C2410C]' => $anggota->peran === \App\Enums\Peran::KetuaDivisi,
                                                'border-[#0082FF]/20 bg-[#E6F2FF] text-[#0060BF]' => $anggota->peran !== \App\Enums\Peran::KetuaDivisi,
                                            ])>
                                                {{ $anggota->labelJabatan() }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="min-w-0 xl:col-span-5">
                @include('dashboard.partials.pengumuman-terbaru')
            </div>
        </section>
    </div>
@endsection
