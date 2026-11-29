@extends('layouts.app')

@section('title', 'Dashboard Ketua')

@section('content')
    <div class="space-y-6">
        @include('absensi._banner-wajib')

        <section class="relative overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_14px_36px_-18px_rgba(0,130,255,0.2)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center sm:p-7">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-bold tracking-wide text-[#0060BF]">
                            RUANG KERJA KETUA
                        </span>
                        <span class="inline-flex items-center rounded-full bg-[#FF6600]/10 px-3 py-1 text-xs font-semibold text-[#C2410C]">
                            Di bawah Superadmin (Pembimbing &amp; Kaprodi)
                        </span>
                    </div>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-[var(--ink)] sm:text-3xl">
                        Selamat datang, {{ $user->name }}
                    </h1>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">
                        Mengelola operasional organisasi, struktur divisi, persetujuan Tahap 1, serta serah terima jabatan BHP dan Ketua Divisi.
                    </p>
                </div>
                <span class="shrink-0 self-start rounded-xl bg-[#FF6600] px-3.5 py-2 text-xs font-semibold text-white sm:self-center">
                    {{ $user->labelJabatan() }}
                </span>
            </div>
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
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Giliran Persetujuan</p>
                <p class="mt-3 text-base font-bold text-[#0060BF]">Tahap 1 (Ketua)</p>
                <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Dilanjutkan ke Pembimbing &amp; Kaprodi</p>
            </div>
        </section>

        @include('agenda._kalender-dashboard')

        <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
            <h2 class="text-base font-bold text-[var(--ink)]">Cakupan Kewenangan Ketua</h2>
            <ul class="mt-3 list-disc space-y-1.5 pl-5 text-sm text-[var(--ink-muted)]">
                <li>Mengelola akun BHP, Ketua Divisi, dan Anggota, serta struktur divisi organisasi.</li>
                <li>Menyetujui pengajuan Agenda, Proker, dan LPJ pada Tahap 1 serta mengatur sakelar Wi-Fi kampus.</li>
                <li>Pergantian atau pencabutan jabatan Ketua hanya dapat dilakukan oleh <strong>Superadmin</strong> (Pembimbing Biro / Kaprodi).</li>
            </ul>
        </section>
    </div>
@endsection
