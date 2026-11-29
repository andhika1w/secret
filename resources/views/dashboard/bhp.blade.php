@extends('layouts.app')

@section('title', 'Dashboard BHP')

@section('content')
    <div class="space-y-6">
        @include('absensi._banner-wajib')

        <section class="relative overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_14px_36px_-18px_rgba(0,130,255,0.2)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center sm:p-7">
                <div>
                    <span class="inline-flex items-center rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-bold tracking-wide text-[#0060BF]">
                        BADAN PENGURUS HARIAN
                    </span>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-[var(--ink)] sm:text-3xl">
                        Selamat datang, {{ $user->name }}
                    </h1>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">
                        {{ $isBendahara ? 'Pengelolaan transaksi kas organisasi, bukti pengeluaran, dan verifikasi iuran anggota.' : 'Pengelolaan struktur divisi, sesi presensi kegiatan, dan verifikasi berkas organisasi.' }}
                    </p>
                </div>
                <span @class([
                    'shrink-0 self-start rounded-xl px-3.5 py-2 text-xs font-semibold text-white sm:self-center',
                    'bg-[#FF6600]' => $isBendahara,
                    'bg-[#0082FF]' => ! $isBendahara,
                ])>
                    Sub-jabatan: {{ $user->labelJabatan() }}
                </span>
            </div>
        </section>

        <section class="grid gap-5 sm:grid-cols-3">
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Anggota Aktif</p>
                <p class="mt-3 font-mono-num text-3xl font-bold text-[var(--ink)]">{{ $totalAnggota }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Divisi Terdaftar</p>
                <p class="mt-3 font-mono-num text-3xl font-bold text-[var(--ink)]">{{ $totalDivisi }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Fokus Modul</p>
                <p class="mt-3 text-base font-bold text-[#0060BF]">
                    {{ $isBendahara ? 'Keuangan, Kas & Iuran' : 'Presensi, Agenda & Divisi' }}
                </p>
            </div>
        </section>

        @include('agenda._kalender-dashboard')

        <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
            <h2 class="text-base font-bold text-[var(--ink)]">Tugas Utama {{ $user->labelJabatan() }}</h2>
            <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm text-[var(--ink-muted)]">
                @if ($isSekretaris)
                    <li>Mengelola struktur divisi, data anggota seluruh organisasi, dan verifikasi awal agenda/proker.</li>
                    <li>Membuka dan menutup sesi presensi kegiatan serta mengatur validasi IP Wi-Fi kampus.</li>
                @else
                    <li>Mencatat transaksi kas masuk/keluar secara eksklusif dan memperbarui status iuran anggota.</li>
                    <li>Mengajukan laporan periode kas untuk disetujui dan dikunci oleh Superadmin.</li>
                @endif
            </ul>
        </section>
    </div>
@endsection
