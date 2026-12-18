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
                    'chip' => 'border-[#0082FF]/25 bg-[#E6F2FF] text-[#0060BF] hover:border-[#0082FF]',
                    'badge' => 'border border-[#0082FF]/20 bg-[#E6F2FF] text-[#0060BF]',
                    'accent' => 'border-l-[#0082FF]',
                ],
                'kegiatan' => [
                    'chip' => 'border-[#FF6600]/25 bg-[#FFF1E6] text-[#C2410C] hover:border-[#FF6600]',
                    'badge' => 'border border-[#FF6600]/25 bg-[#FFF1E6] text-[#C2410C]',
                    'accent' => 'border-l-[#FF6600]',
                ],
                'pelatihan' => [
                    'chip' => 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:border-emerald-400',
                    'badge' => 'border border-emerald-200 bg-emerald-50 text-emerald-800',
                    'accent' => 'border-l-emerald-500',
                ],
                'evaluasi' => [
                    'chip' => 'border-indigo-200 bg-indigo-50 text-indigo-800 hover:border-indigo-400',
                    'badge' => 'border border-indigo-200 bg-indigo-50 text-indigo-800',
                    'accent' => 'border-l-indigo-500',
                ],
                default => [
                    'chip' => 'border-slate-200 bg-slate-100 text-slate-700 hover:border-slate-400',
                    'badge' => 'border border-slate-200 bg-slate-100 text-slate-700',
                    'accent' => 'border-l-slate-400',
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
        {{-- Command Header Kalender & Agenda --}}
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-md bg-[#0082FF]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/30">
                        Kalender Organisasi
                    </span>
                    <span class="text-xs font-semibold text-slate-200">
                        {{ $bisaLintasDivisi ? 'Seluruh Divisi & Biro' : ($user->divisi ? 'Divisi '.$user->divisi->nama : 'Jadwal Anggota') }}
                    </span>
                </div>
                <span class="font-mono-num text-xs font-medium text-sky-200">
                    {{ $labelBulan }}
                </span>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:p-6 lg:flex-row lg:items-center">
                <div class="min-w-0 space-y-1">
                    <h1 class="text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Kalender &amp; Agenda Kegiatan
                    </h1>
                    <p class="max-w-2xl text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        Jadwal rapat, pelatihan, evaluasi, serta penunjukan anggota dan kuota pendaftaran peserta.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($bisaEksporLaporan)
                        <a
                            href="{{ route('agenda.ekspor', ['bulan' => $bulanAktif, 'divisi_id' => $rawDivisi ?: null, 'jenis' => $filterJenis ?: null, 'hanya_ditunjuk' => $hanyaDitunjuk ? '1' : null, 'cari' => $cari ?: null]) }}"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-emerald-500/40 hover:bg-emerald-50/50"
                        >
                            <svg aria-hidden="true" class="h-4 w-4 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z" />
                                <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                            </svg>
                            <span>Ekspor Excel</span>
                        </a>
                    @endif

                    <a
                        href="{{ route('absensi.index') }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)]"
                    >
                        <span>Buka Presensi</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>

                    @if ($bisaKelolaAgenda)
                        <button
                            type="button"
                            id="btn-buka-modal-tambah-agenda"
                            data-default-date="{{ now()->format('Y-m-d') }}"
                            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#006AD1]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                            </svg>
                            <span>Tambah Agenda</span>
                        </button>
                    @endif
                </div>
            </div>
        </header>

        {{-- 4 Kartu Ringkasan Jadwal --}}
        <section aria-label="Ringkasan jadwal bulan aktif" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-[var(--line)] border-l-4 border-l-[#0B1F3A] bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Agenda Bulan Ini</p>
                <p class="font-mono-num mt-1.5 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $ringkasan['bulan_ini'] }}</p>
                <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">Total jadwal {{ $labelBulan }}</p>
            </div>

            <div class="rounded-xl border border-[var(--line)] border-l-4 border-l-[#0082FF] bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#0060BF]">Akan Datang</p>
                <p class="font-mono-num mt-1.5 text-2xl font-bold text-[#0060BF] sm:text-3xl">{{ $ringkasan['mendatang'] }}</p>
                <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">Jadwal belum dimulai</p>
            </div>

            <div class="rounded-xl border border-[var(--line)] border-l-4 border-l-emerald-500 bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Berlangsung</p>
                <p class="font-mono-num mt-1.5 text-2xl font-bold text-emerald-700 sm:text-3xl">{{ $ringkasan['berlangsung'] }}</p>
                <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">Aktif pada jam ini</p>
            </div>

            <a
                href="{{ route('agenda.index', ['bulan' => $bulanAktif, 'hanya_ditunjuk' => $hanyaDitunjuk ? '0' : '1']) }}"
                @class([
                    'block rounded-xl border border-l-4 border-l-[#FF6600] p-4 no-underline shadow-2xs transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]',
                    'border-[#FF6600] bg-[#FFF7F0]' => $hanyaDitunjuk,
                    'border-[var(--line)] bg-white hover:border-[#FF6600]' => ! $hanyaDitunjuk,
                ])
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#C2410C]">Anda Ditunjuk</p>
                    <span class="text-[11px] font-semibold text-[#C2410C]">{{ $hanyaDitunjuk ? 'Reset' : 'Filter →' }}</span>
                </div>
                <p class="font-mono-num mt-1.5 text-2xl font-bold text-[#C2410C] sm:text-3xl">{{ $ringkasan['ditunjuk_saya'] }}</p>
                <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">
                    {{ $hanyaDitunjuk ? 'Menampilkan khusus tag Anda' : 'Klik untuk memfilter tag Anda' }}
                </p>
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
