@extends('layouts.app')

@section('title', 'Dashboard Anggota')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[var(--navy)] p-6 text-white">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-[#66B5FF]">
                Portal Anggota
            </p>
            <h1 class="mt-1 text-2xl font-bold sm:text-3xl">
                Selamat datang, {{ $user->name }}
            </h1>
        </div>
        <span class="font-mono-num rounded-xl bg-[var(--accent)] px-3.5 py-2 text-xs font-semibold text-white">
            NIM: {{ $user->nim ?? '-' }}
        </span>
    </div>

    <section class="grid gap-4 sm:grid-cols-3">
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Divisi</p>
            <p class="mt-2 text-base font-bold text-[var(--navy)]">{{ $user->divisi?->nama ?? 'Belum ditetapkan' }}</p>
        </div>
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Sesi Presensi Aktif</p>
            <p class="mt-2 text-base font-bold text-[var(--accent-text)]">Belum ada sesi dibuka</p>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Modul presensi masuk pada tahap Rilis 1A berikutnya.</p>
        </div>
        <div class="card-portal p-5">
            <p class="text-xs font-medium text-[var(--ink-muted)]">Status Iuran Pribadi</p>
            <p class="mt-2 text-base font-bold text-[var(--navy)]">Menunggu modul kas</p>
        </div>
    </section>
@endsection
