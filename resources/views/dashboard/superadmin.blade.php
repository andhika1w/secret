@extends('layouts.app')

@section('title', 'Dashboard Superadmin')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[var(--navy)] p-6 text-white">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-[#66B5FF]">
                Ruang Kerja Superadmin
            </p>
            <h1 class="mt-1 text-2xl font-bold sm:text-3xl">
                Selamat datang, {{ $user->name }}
            </h1>
        </div>
        <span class="rounded-xl bg-[var(--accent)] px-3.5 py-2 text-xs font-semibold text-white">
            {{ $isPengawas ? 'Mode Pengawas (Baca & Setujui)' : 'Akses Penuh (Ketua)' }}
        </span>
    </div>

    <section class="grid gap-4 sm:grid-cols-3">
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Anggota Aktif</p>
            <p class="mt-2 font-mono-num text-3xl font-bold text-[var(--navy)]">{{ $totalAnggota }}</p>
        </div>
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Divisi Aktif</p>
            <p class="mt-2 font-mono-num text-3xl font-bold text-[var(--navy)]">{{ $totalDivisi }}</p>
        </div>
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Giliran Persetujuan</p>
            <p class="mt-2 text-base font-bold text-[var(--accent-text)]">{{ $user->labelJabatan() }}</p>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Tahap berjenjang siap dihubungkan</p>
        </div>
    </section>

    <section class="mt-6 card-portal p-6">
        <h2 class="text-lg font-bold text-[var(--navy)]">Cakupan Kewenangan {{ $user->labelJabatan() }}</h2>
        <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm text-[var(--ink-muted)]">
            @if ($isPengawas)
                <li>Memantau seluruh data anggota, divisi, rekap presensi, laporan kas, dan log aktivitas secara baca-saja.</li>
                <li>Menyetujui atau meminta revisi pengajuan Agenda, Proker, dan LPJ sesuai giliran tahap pengawas.</li>
            @else
                <li>Mengelola akun pengguna, peran, divisi, serta melakukan serah terima akun jabatan antar periode.</li>
                <li>Menyetujui pengajuan Agenda, Proker, dan LPJ pada Tahap 1 serta mengatur sakelar Wi-Fi kampus.</li>
                <li>Memantau seluruh log aktivitas organisasi yang mencatat snapshot nama pelaku.</li>
            @endif
        </ul>
    </section>
@endsection
