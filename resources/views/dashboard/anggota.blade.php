@extends('layouts.app')

@section('title', 'Dashboard Anggota')

@section('content')
    <div class="space-y-6">
        @include('absensi._banner-wajib')

        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#0060BF]">
                    Portal Anggota
                </p>
                <h1 class="mt-1 text-2xl font-bold text-[var(--ink)] sm:text-3xl">
                    Selamat datang, {{ $user->name }}
                </h1>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-mono-num rounded-xl bg-[#0082FF] px-3.5 py-2 text-xs font-semibold text-white">
                    NIM: {{ $user->nim ?? '-' }}
                </span>
                <a
                    href="{{ route('profil.edit') }}"
                    class="rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3.5 py-2 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:bg-white hover:text-[#0060BF]"
                >
                    Kelola Profil &amp; Sandi &rarr;
                </a>
            </div>
        </div>

        <section class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-[var(--ink-muted)]">Divisi</p>
                <p class="mt-2 text-base font-bold text-[var(--ink)]">{{ $user->divisi?->nama ?? 'Belum ditetapkan' }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-[var(--ink-muted)]">Kehadiran Tercatat</p>
                <p class="mt-2 font-mono-num text-2xl font-bold text-[#0060BF]">{{ $riwayatHadirCount ?? 0 }}</p>
                <a href="{{ route('absensi.index') }}" class="mt-1 inline-block text-xs font-semibold text-[#FF6600] no-underline hover:underline">
                    Buka halaman presensi &rarr;
                </a>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-[var(--ink-muted)]">Status Iuran Pribadi</p>
                <p class="mt-2 text-base font-bold text-[var(--ink)]">Menunggu modul kas</p>
            </div>
        </section>

        @include('agenda._kalender-dashboard')
    </div>
@endsection
