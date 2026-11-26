@extends('layouts.app')

@section('title', 'Dashboard BHP')

@section('content')
    <div class="mb-6">
        @include('absensi._banner-wajib')
    </div>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[var(--navy)] p-6 text-white">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-[#66B5FF]">
                Badan Pengurus Harian
            </p>
            <h1 class="mt-1 text-2xl font-bold sm:text-3xl">
                Selamat datang, {{ $user->name }}
            </h1>
        </div>
        <span class="rounded-xl bg-[var(--accent)] px-3.5 py-2 text-xs font-semibold text-white">
            Sub-jabatan: {{ $user->labelJabatan() }}
        </span>
    </div>

    <section class="grid gap-4 sm:grid-cols-3">
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Anggota Aktif</p>
            <p class="mt-2 font-mono-num text-3xl font-bold text-[var(--navy)]">{{ $totalAnggota }}</p>
        </div>
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Divisi Terdaftar</p>
            <p class="mt-2 font-mono-num text-3xl font-bold text-[var(--navy)]">{{ $totalDivisi }}</p>
        </div>
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Fokus Modul</p>
            <p class="mt-2 text-base font-bold text-[var(--accent-text)]">
                {{ $isBendahara ? 'Keuangan, Kas & Iuran' : 'Presensi, Agenda & Divisi' }}
            </p>
        </div>
    </section>

    <section class="mt-6 card-portal p-6">
        <h2 class="text-lg font-bold text-[var(--navy)]">Tugas Utama {{ $user->labelJabatan() }}</h2>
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
@endsection
