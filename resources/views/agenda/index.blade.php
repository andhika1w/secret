@extends('layouts.app')

@section('title', 'Kalender & Agenda Kegiatan')

@section('content')
    @php
        $formActionTerakhir = old('form_action');
        $bukaModalTambah = $errors->any() && ($formActionTerakhir === null || $formActionTerakhir === 'tambah');
        $idEditTerbuka = null;

        if ($errors->any() && is_string($formActionTerakhir) && str_starts_with($formActionTerakhir, 'edit-')) {
            $idEditTerbuka = (int) substr($formActionTerakhir, 5);
        }

        $hariHeader = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $gayaJenis = static function (?string $jenis): array {
            return match ($jenis ?? 'rapat') {
                'rapat' => [
                    'chip' => 'border-[#0082FF]/25 bg-[#0082FF]/10 text-[#0060BF] hover:bg-[#0082FF]/18',
                    'badge' => 'bg-[#0082FF]/12 text-[#0060BF]',
                ],
                'kegiatan' => [
                    'chip' => 'border-[#FF6600]/25 bg-[#FF6600]/10 text-[#C2410C] hover:bg-[#FF6600]/18',
                    'badge' => 'bg-[#FF6600]/12 text-[#C2410C]',
                ],
                'pelatihan' => [
                    'chip' => 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100',
                    'badge' => 'bg-emerald-100 text-emerald-800',
                ],
                'evaluasi' => [
                    'chip' => 'border-indigo-200 bg-indigo-50 text-indigo-800 hover:bg-indigo-100',
                    'badge' => 'bg-indigo-100 text-indigo-800',
                ],
                default => [
                    'chip' => 'border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200',
                    'badge' => 'bg-slate-100 text-slate-700',
                ],
            };
        };

        $kumpulanAgendaModal = collect($agendaByTanggal)
            ->flatten(1)
            ->merge($daftarAgendaBulan)
            ->unique('id')
            ->values();
    @endphp

    <div class="space-y-6">
        {{-- Header Kalender & Agenda --}}
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_12px_32px_-20px_rgba(0,130,255,0.22)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">
                            Kalender Organisasi
                        </span>
                        <span class="text-[var(--line)]">&bull;</span>
                        <span class="text-xs font-semibold text-[var(--ink-muted)]">
                            {{ $bisaKelolaAgenda ? 'Superadmin, Ketua & Ketua Divisi dapat menjadwalkan agenda dan men-tag anggota' : 'Pantau jadwal agenda dan penunjukan tugas Anda' }}
                        </span>
                    </div>

                    <h1 class="mt-1 text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Kalender &amp; Agenda Kegiatan
                    </h1>
                    <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        Jadwalkan rapat, tentukan jam dan ruangan, serta tandai anggota yang ditunjuk. Pembukaan sesi kehadiran dikelola terpisah di
                        <a href="{{ route('absensi.index') }}" class="font-semibold text-[#0060BF] no-underline hover:underline">Presensi</a>.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($bisaKelolaAgenda)
                        <button
                            type="button"
                            id="btn-buka-modal-tambah-agenda"
                            data-default-date="{{ now()->format('Y-m-d') }}"
                            class="btn-primary inline-flex h-10 cursor-pointer items-center gap-2 px-4 text-xs font-semibold shadow-sm"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                            </svg>
                            <span>Tambah Agenda</span>
                        </button>
                    @endif

                    @if ($bisaEksporLaporan)
                        <a
                            href="{{ route('agenda.ekspor', ['bulan' => $bulanAktif, 'divisi_id' => $rawDivisi ?: null, 'jenis' => $filterJenis ?: null, 'hanya_ditunjuk' => $hanyaDitunjuk ? '1' : null, 'cari' => $cari ?: null]) }}"
                            class="inline-flex h-10 items-center rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                        >
                            Ekspor CSV
                        </a>
                    @endif

                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-10 items-center rounded-xl border border-[var(--line)] bg-[var(--bg)] px-4 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                    >
                        Buka Presensi &rarr;
                    </a>
                </div>
            </div>
        </section>

        {{-- 4 Kartu Ringkasan --}}
        <section class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Agenda Bulan Ini</p>
                <p class="font-mono-num mt-2 text-3xl font-bold text-[var(--ink)]">{{ $ringkasan['bulan_ini'] }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#0060BF]">Akan Datang</p>
                <p class="font-mono-num mt-2 text-3xl font-bold text-[#0060BF]">{{ $ringkasan['mendatang'] }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Berlangsung</p>
                <p class="font-mono-num mt-2 text-3xl font-bold text-emerald-700">{{ $ringkasan['berlangsung'] }}</p>
            </div>
            <a
                href="{{ route('agenda.index', ['bulan' => $bulanAktif, 'hanya_ditunjuk' => $hanyaDitunjuk ? '0' : '1']) }}"
                @class([
                    'block rounded-2xl border p-5 no-underline shadow-sm transition-colors',
                    'border-[#FF6600] bg-[#FFF7F0]' => $hanyaDitunjuk,
                    'border-[var(--line)] bg-white hover:border-[#FF6600]/60' => ! $hanyaDitunjuk,
                ])
            >
                <p class="text-xs font-semibold uppercase tracking-wider text-[#C2410C]">Anda Ditunjuk</p>
                <div class="mt-2 flex items-baseline justify-between gap-2">
                    <p class="font-mono-num text-3xl font-bold text-[#C2410C]">{{ $ringkasan['ditunjuk_saya'] }}</p>
                    <span class="text-[11px] font-semibold text-[#C2410C]">{{ $hanyaDitunjuk ? 'Tampilkan semua' : 'Filter &rarr;' }}</span>
                </div>
            </a>
        </section>

        @include('agenda.partials.kalender-grid')
        @include('agenda.partials.daftar-bulan')
    </div>

    @include('agenda.partials.modal-detail')
    @include('agenda.partials.modal-edit')
    @include('agenda.partials.modal-tambah')
    @include('agenda.partials.scripts')
@endsection
