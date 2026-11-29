@extends('layouts.app')

@section('title', 'Dashboard Superadmin')

@section('content')
    <div class="space-y-6">
        <section class="relative overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_14px_36px_-18px_rgba(0,130,255,0.2)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center sm:p-7">
                <div>
                    <span class="inline-flex items-center rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-bold tracking-wide text-[#0060BF]">
                        SUPERADMIN &middot; KEDUDUKAN TERTINGGI
                    </span>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-[var(--ink)] sm:text-3xl">
                        Selamat datang, {{ $user->name }}
                    </h1>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">
                        Pembimbing Biro dan Kaprodi memiliki kewenangan pengawasan penuh serta hak mengganti Ketua apabila masa jabatan berakhir atau terjadi pelanggaran.
                    </p>
                </div>
                <span class="shrink-0 self-start rounded-xl bg-[#0082FF] px-3.5 py-2 text-xs font-semibold text-white sm:self-center">
                    {{ $user->labelJabatan() }}
                </span>
            </div>
        </section>

        <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0060BF]">Pemantauan Presensi</p>
                <p class="mt-0.5 text-sm text-[var(--ink-muted)]">
                    Superadmin dibebaskan dari pengisian presensi. Saat ini terdapat <strong>{{ $sesiAktifCount ?? 0 }}</strong> sesi aktif yang sedang berlangsung.
                </p>
            </div>
            <a href="{{ route('absensi.index') }}" class="inline-flex h-10 items-center rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white no-underline hover:bg-[#006AD1]">
                Lihat Rekap Presensi
            </a>
        </section>

        <section class="grid gap-5 sm:grid-cols-3">
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Anggota Aktif</p>
                <p class="mt-3 font-mono-num text-3xl font-bold text-[var(--ink)]">{{ $totalAnggota }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Divisi Aktif</p>
                <p class="mt-3 font-mono-num text-3xl font-bold text-[var(--ink)]">{{ $totalDivisi }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Ketua Menjabat</p>
                <p class="mt-3 text-base font-bold text-[var(--ink)]">{{ $ketuaAktif?->name ?? 'Belum ditetapkan' }}</p>
                <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                    Periode {{ $ketuaAktif?->periode_aktif ?? '-' }}
                </p>
            </div>
        </section>

        @include('agenda._kalender-dashboard')

        <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
            <h2 class="text-base font-bold text-[var(--ink)]">Wewenang Superadmin ({{ $user->labelJabatan() }})</h2>
            <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm text-[var(--ink-muted)]">
                <li>Mengganti atau melakukan serah terima akun <strong>Ketua</strong> jika masa jabatan habis atau terjadi pelanggaran.</li>
                <li>Memantau seluruh data anggota, divisi, rekap presensi, laporan kas, dan log aktivitas organisasi.</li>
                <li>Menyetujui atau meminta revisi pengajuan Agenda, Proker, dan LPJ pada giliran tahap persetujuan.</li>
            </ul>
        </section>
    </div>
@endsection
