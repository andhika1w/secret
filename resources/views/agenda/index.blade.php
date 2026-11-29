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

        {{-- Kalender Bulanan & Filter --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
            {{-- Toolbar Navigasi Bulan --}}
            <div class="flex flex-col justify-between gap-4 border-b border-[var(--line)] pb-4 lg:flex-row lg:items-center">
                <div class="flex flex-wrap items-center gap-2.5">
                    <a
                        href="{{ route('agenda.index', ['bulan' => $bulanSebelumnya, 'divisi_id' => $rawDivisi ?: null, 'jenis' => $filterJenis ?: null, 'hanya_ditunjuk' => $hanyaDitunjuk ? '1' : null, 'cari' => $cari ?: null]) }}"
                        aria-label="Bulan sebelumnya"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)] text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                    >
                        &larr;
                    </a>
                    <h2 class="min-w-[165px] text-center text-base font-bold text-[var(--ink)] sm:text-lg">
                        {{ $labelBulan }}
                    </h2>
                    <a
                        href="{{ route('agenda.index', ['bulan' => $bulanBerikutnya, 'divisi_id' => $rawDivisi ?: null, 'jenis' => $filterJenis ?: null, 'hanya_ditunjuk' => $hanyaDitunjuk ? '1' : null, 'cari' => $cari ?: null]) }}"
                        aria-label="Bulan berikutnya"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)] text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                    >
                        &rarr;
                    </a>
                    <a
                        href="{{ route('agenda.index', ['bulan' => now()->format('Y-m')]) }}"
                        class="inline-flex h-9 items-center rounded-xl border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                    >
                        Hari Ini
                    </a>
                </div>

                {{-- Legenda Jenis Agenda --}}
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                    @foreach (\App\Models\Agenda::JENIS_OPTIONS as $kodeJenis => $namaJenis)
                        @php
                            $styleJenis = $gayaJenis($kodeJenis);
                        @endphp
                        <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 {{ $styleJenis['badge'] }}">
                            {{ $namaJenis }}
                        </span>
                    @endforeach
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#FFF7F0] px-2.5 py-0.5 text-[#C2410C]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                        Ditunjuk
                    </span>
                </div>
            </div>

            {{-- Form Filter --}}
            <form method="GET" action="{{ route('agenda.index') }}" class="mt-4 grid gap-2.5 sm:grid-cols-12">
                <input type="hidden" name="bulan" value="{{ $bulanAktif }}">

                <select name="divisi_id" aria-label="Filter cakupan divisi" class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-3">
                    <option value="">Semua Cakupan</option>
                    <option value="global" @selected($rawDivisi === 'global')>Seluruh Biro (Global)</option>
                    @foreach ($daftarDivisi as $divisi)
                        <option value="{{ $divisi->id }}" @selected($rawDivisi === (string) $divisi->id)>
                            Divisi {{ $divisi->nama }}
                        </option>
                    @endforeach
                </select>

                <select name="jenis" aria-label="Filter jenis agenda" class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-2">
                    <option value="">Semua Jenis</option>
                    @foreach (\App\Models\Agenda::JENIS_OPTIONS as $kodeJenis => $namaJenis)
                        <option value="{{ $kodeJenis }}" @selected($filterJenis === $kodeJenis)>{{ $namaJenis }}</option>
                    @endforeach
                </select>

                <input
                    type="text"
                    name="cari"
                    value="{{ $cari }}"
                    placeholder="Cari judul atau ruangan..."
                    aria-label="Cari agenda atau ruangan"
                    class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3.5 text-xs focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-3"
                >

                <label class="flex h-10 cursor-pointer items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium text-[var(--ink)] sm:col-span-2">
                    <input type="checkbox" name="hanya_ditunjuk" value="1" @checked($hanyaDitunjuk) class="h-4 w-4 accent-[#FF6600]">
                    <span class="truncate">Ditunjuk ke saya</span>
                </label>

                <button type="submit" class="h-10 w-full cursor-pointer rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1] sm:col-span-2">
                    Filter
                </button>
            </form>

            {{-- Grid Kalender 7 Kolom (Desktop & Tablet) --}}
            <div class="mt-5 overflow-x-auto">
                <div class="min-w-[700px] overflow-hidden rounded-2xl border border-[var(--line)]">
                    <div class="grid grid-cols-7 border-b border-[var(--line)] bg-[var(--bg)]">
                        @foreach ($hariHeader as $namaHari)
                            <div class="px-2 py-2.5 text-center text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                                {{ $namaHari }}
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-7 divide-x divide-y divide-[var(--line)] bg-white">
                        @foreach ($hariKalender as $sel)
                            @php
                                $agendaHariIni = $agendaByTanggal[$sel['kunci']] ?? [];
                            @endphp
                            <div @class([
                                'group relative flex min-h-[116px] flex-col gap-1.5 p-2 transition-colors',
                                'bg-slate-50/70 text-slate-400' => ! $sel['dalamBulan'],
                                'bg-[#0082FF]/[0.04]' => $sel['hariIni'],
                            ])>
                                <div class="flex items-center justify-between gap-1">
                                    <span @class([
                                        'font-mono-num inline-flex h-6 min-w-6 items-center justify-center rounded-lg px-1.5 text-xs font-bold',
                                        'bg-[#0082FF] text-white shadow-xs' => $sel['hariIni'],
                                        'text-[var(--ink)]' => ! $sel['hariIni'] && $sel['dalamBulan'],
                                        'text-slate-400' => ! $sel['hariIni'] && ! $sel['dalamBulan'],
                                    ])>
                                        {{ $sel['tanggal']->day }}
                                    </span>

                                    @if ($bisaKelolaAgenda)
                                        <button
                                            type="button"
                                            data-open-tambah-tanggal="{{ $sel['kunci'] }}"
                                            title="Tambah agenda pada {{ $sel['tanggal']->format('d M Y') }}"
                                            aria-label="Tambah agenda pada {{ $sel['tanggal']->format('d M Y') }}"
                                            class="inline-flex h-6 w-6 cursor-pointer items-center justify-center rounded-lg border border-transparent text-xs font-bold text-[#0060BF] opacity-70 transition-all hover:border-[#0082FF]/30 hover:bg-[#0082FF]/10 hover:opacity-100 sm:opacity-0 sm:group-hover:opacity-100"
                                        >
                                            +
                                        </button>
                                    @endif
                                </div>

                                <div class="space-y-1">
                                    @foreach (array_slice($agendaHariIni, 0, 3) as $itemAgenda)
                                        @php
                                            $warna = $gayaJenis($itemAgenda->jenis);
                                            $sayaDitunjuk = $itemAgenda->anggotaDitunjuk->contains('id', $user->id);
                                        @endphp
                                        <button
                                            type="button"
                                            data-modal-target="modal-detail-agenda-{{ $itemAgenda->id }}"
                                            class="flex w-full cursor-pointer items-center gap-1.5 rounded-lg border px-1.5 py-1 text-left text-[11px] font-semibold transition-colors {{ $warna['chip'] }}"
                                            title="{{ $itemAgenda->judul }} ({{ $itemAgenda->waktu_mulai?->format('H:i') }} &bull; {{ $itemAgenda->lokasi }})"
                                        >
                                            @if ($sayaDitunjuk)
                                                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#FF6600]" title="Anda ditunjuk"></span>
                                            @endif
                                            <span class="font-mono-num shrink-0 text-[10px] opacity-80">
                                                {{ $itemAgenda->waktu_mulai?->format('H:i') }}
                                            </span>
                                            <span class="min-w-0 flex-1 truncate">
                                                {{ $itemAgenda->judul }}
                                            </span>
                                        </button>
                                    @endforeach

                                    @if (count($agendaHariIni) > 3)
                                        <p class="px-1 text-[10px] font-semibold text-[var(--ink-muted)]">
                                            +{{ count($agendaHariIni) - 3 }} agenda lagi
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        {{-- Daftar Kronologis Agenda Bulan Ini --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div>
                    <h2 class="text-base font-bold text-[var(--ink)]">Daftar Agenda {{ $labelBulan }}</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                        Klik agenda pada kalender atau kartu di bawah untuk melihat detail ruangan, jam, dan anggota yang ditunjuk.
                    </p>
                </div>
                <span class="font-mono-num rounded-lg bg-[var(--surface-muted)] px-2.5 py-1 text-xs font-semibold text-[var(--ink-muted)]">
                    {{ $daftarAgendaBulan->count() }} agenda
                </span>
            </div>

            @if ($daftarAgendaBulan->isEmpty())
                <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-[var(--line)] bg-[var(--bg)]/50 px-6 py-10 text-center">
                    <p class="text-sm font-bold text-[var(--ink)]">Belum ada agenda pada {{ $labelBulan }}</p>
                    <p class="mt-1 text-xs text-[var(--ink-muted)]">
                        {{ $bisaKelolaAgenda ? 'Klik tombol Tambah Agenda atau ikon + pada tanggal di kalender untuk membuat agenda rapat/kegiatan.' : 'Belum ada jadwal yang sesuai filter saat ini.' }}
                    </p>
                </div>
            @else
                <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($daftarAgendaBulan as $agenda)
                        @php
                            $statusJadwal = $agenda->statusJadwal();
                            $warna = $gayaJenis($agenda->jenis);
                            $sayaDitunjuk = $agenda->anggotaDitunjuk->contains('id', $user->id);
                            $bisaEditBaris = $bisaKelolaAgenda && ($bisaLintasDivisi || $agenda->divisi_id === $user->divisi_id);
                        @endphp
                        <article class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $warna['badge'] }}">
                                            {{ $agenda->labelJenis() }}
                                        </span>
                                        <span @class([
                                            'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                            'bg-emerald-100 text-emerald-800' => $statusJadwal === 'berlangsung',
                                            'bg-slate-100 text-slate-700' => $statusJadwal === 'mendatang',
                                            'bg-slate-100 text-slate-500' => $statusJadwal === 'selesai',
                                        ])>
                                            {{ match ($statusJadwal) {
                                                'berlangsung' => 'Berlangsung',
                                                'mendatang' => 'Akan Datang',
                                                default => 'Selesai',
                                            } }}
                                        </span>
                                    </div>

                                    <span @class([
                                        'rounded-lg px-2 py-0.5 text-[10px] font-semibold',
                                        'bg-[#FF6600]/10 text-[#C2410C]' => $agenda->divisi !== null,
                                        'bg-[var(--surface-muted)] text-[var(--ink-muted)]' => $agenda->divisi === null,
                                    ])>
                                        {{ $agenda->divisi ? 'Divisi '.$agenda->divisi->nama : 'Seluruh Biro' }}
                                    </span>
                                </div>

                                <div class="mt-3 flex items-start justify-between gap-2">
                                    <h3 class="text-sm font-bold leading-snug text-[var(--ink)]">
                                        {{ $agenda->judul }}
                                    </h3>
                                    @if ($sayaDitunjuk)
                                        <span class="shrink-0 rounded-full bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold text-white">
                                            Anda Ditunjuk
                                        </span>
                                    @endif
                                </div>

                                <dl class="mt-3 space-y-1.5 rounded-xl border border-[var(--line)]/70 bg-[var(--bg)]/60 p-3 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-[var(--ink-muted)]">Jadwal</dt>
                                        <dd class="font-mono-num text-right font-medium text-[var(--ink)]">
                                            {{ $agenda->waktu_mulai?->format('d M Y, H:i') }}&ndash;{{ $agenda->waktu_selesai?->format('H:i') }}
                                        </dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-[var(--ink-muted)]">Ruangan</dt>
                                        <dd class="truncate font-medium text-[var(--ink)]">{{ $agenda->lokasi }}</dd>
                                    </div>
                                </dl>

                                {{-- Chip Anggota yang Ditunjuk --}}
                                <div class="mt-3">
                                    <p class="text-[11px] font-semibold text-[var(--ink-muted)]">
                                        Anggota Ditunjuk ({{ $agenda->anggotaDitunjuk->count() }})
                                    </p>
                                    @if ($agenda->anggotaDitunjuk->isEmpty())
                                        <p class="mt-1 text-[11px] text-[var(--ink-muted)]">Tidak ada tag anggota khusus</p>
                                    @else
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            @foreach ($agenda->anggotaDitunjuk->take(4) as $pesertaTag)
                                                <span @class([
                                                    'rounded-md px-2 py-0.5 text-[11px] font-semibold',
                                                    'bg-[#FF6600]/15 text-[#C2410C]' => $pesertaTag->id === $user->id,
                                                    'bg-[#0082FF]/10 text-[#0060BF]' => $pesertaTag->id !== $user->id,
                                                ])>
                                                    {{ '@' . $pesertaTag->name }}
                                                </span>
                                            @endforeach
                                            @if ($agenda->anggotaDitunjuk->count() > 4)
                                                <span class="rounded-md bg-[var(--surface-muted)] px-2 py-0.5 text-[11px] font-semibold text-[var(--ink-muted)]">
                                                    +{{ $agenda->anggotaDitunjuk->count() - 4 }} lagi
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-[var(--line)]/70 pt-3">
                                <button
                                    type="button"
                                    data-modal-target="modal-detail-agenda-{{ $agenda->id }}"
                                    class="inline-flex h-9 flex-1 cursor-pointer items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 px-3 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                                >
                                    Detail
                                </button>

                                @if ($bisaKelolaAbsensi)
                                    <a
                                        href="{{ route('absensi.index', ['agenda_id' => $agenda->id]) }}"
                                        class="inline-flex h-9 items-center justify-center rounded-xl bg-[#0082FF]/10 px-3 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:bg-[#0082FF] hover:text-white"
                                    >
                                        Presensi &rarr;
                                    </a>
                                @endif

                                @if ($bisaEditBaris)
                                    <button
                                        type="button"
                                        data-modal-target="modal-edit-agenda-{{ $agenda->id }}"
                                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/10"
                                    >
                                        Ubah
                                    </button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- Modal Detail & Modal Edit untuk Seluruh Agenda yang Tampil di Kalender / Daftar --}}
    @foreach ($kumpulanAgendaModal as $agendaModal)
        @php
            $warnaModal = $gayaJenis($agendaModal->jenis);
            $statusModal = $agendaModal->statusJadwal();
            $sayaDitunjukModal = $agendaModal->anggotaDitunjuk->contains('id', $user->id);
            $bisaEditModal = $bisaKelolaAgenda && ($bisaLintasDivisi || $agendaModal->divisi_id === $user->divisi_id);
        @endphp

        {{-- Modal Detail Agenda --}}
        <div
            id="modal-detail-agenda-{{ $agendaModal->id }}"
            class="agenda-modal fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-detail-judul-{{ $agendaModal->id }}"
        >
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-[var(--line)] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $warnaModal['badge'] }}">
                                {{ $agendaModal->labelJenis() }}
                            </span>
                            <span class="rounded-full bg-[var(--surface-muted)] px-2.5 py-0.5 text-[10px] font-semibold text-[var(--ink-muted)]">
                                {{ $agendaModal->divisi ? 'Divisi '.$agendaModal->divisi->nama : 'Seluruh Biro' }}
                            </span>
                            @if ($sayaDitunjukModal)
                                <span class="rounded-full bg-[#FF6600] px-2.5 py-0.5 text-[10px] font-bold text-white">
                                    Anda Ditunjuk
                                </span>
                            @endif
                        </div>
                        <h3 id="modal-detail-judul-{{ $agendaModal->id }}" class="mt-2 text-lg font-bold text-[var(--ink)]">
                            {{ $agendaModal->judul }}
                        </h3>
                    </div>

                    <button
                        type="button"
                        data-modal-close
                        aria-label="Tutup popup detail"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]"
                    >
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                <dl class="mt-4 space-y-2 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-4 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[var(--ink-muted)]">Tanggal &amp; Jam</dt>
                        <dd class="font-mono-num font-bold text-[var(--ink)]">
                            {{ $agendaModal->waktu_mulai?->format('d M Y, H:i') }} &ndash; {{ $agendaModal->waktu_selesai?->format('H:i') }} WIB
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[var(--ink-muted)]">Ruangan / Lokasi</dt>
                        <dd class="font-semibold text-[var(--ink)]">{{ $agendaModal->lokasi }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[var(--ink-muted)]">Status Jadwal</dt>
                        <dd class="font-semibold text-[var(--ink)]">
                            {{ match ($statusModal) {
                                'berlangsung' => 'Sedang Berlangsung',
                                'mendatang' => 'Akan Datang',
                                default => 'Selesai',
                            } }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[var(--ink-muted)]">Dibuat Oleh</dt>
                        <dd class="font-medium text-[var(--ink)]">{{ $agendaModal->nama_pembuat_snapshot ?? $agendaModal->pembuat?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-[var(--ink-muted)]">Sesi Presensi Terhubung</dt>
                        <dd class="font-mono-num font-semibold text-[#0060BF]">{{ $agendaModal->sesi_absensi_count }} sesi</dd>
                    </div>
                </dl>

                @if ($agendaModal->deskripsi)
                    <div class="mt-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Catatan / Deskripsi</p>
                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-[var(--ink)]">{{ $agendaModal->deskripsi }}</p>
                    </div>
                @endif

                <div class="mt-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                        Anggota yang Ditunjuk ({{ $agendaModal->anggotaDitunjuk->count() }})
                    </p>
                    @if ($agendaModal->anggotaDitunjuk->isEmpty())
                        <p class="mt-1.5 text-xs text-[var(--ink-muted)]">Belum ada anggota ditunjuk secara khusus.</p>
                    @else
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($agendaModal->anggotaDitunjuk as $pesertaModal)
                                <span @class([
                                    'inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold',
                                    'bg-[#FF6600]/15 text-[#C2410C]' => $pesertaModal->id === $user->id,
                                    'bg-[#0082FF]/10 text-[#0060BF]' => $pesertaModal->id !== $user->id,
                                ])>
                                    {{ '@' . $pesertaModal->name }}
                                    @if ($pesertaModal->divisi)
                                        <span class="opacity-70">({{ $pesertaModal->divisi->kode }})</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] pt-4">
                    @if ($bisaKelolaAbsensi)
                        <a
                            href="{{ route('absensi.index', ['agenda_id' => $agendaModal->id]) }}"
                            class="inline-flex h-9 items-center rounded-xl bg-[#0082FF]/10 px-3.5 text-xs font-semibold text-[#0060BF] no-underline hover:bg-[#0082FF] hover:text-white"
                        >
                            Buka Presensi &rarr;
                        </a>
                    @endif

                    @if ($bisaEditModal)
                        <button
                            type="button"
                            data-switch-to-modal="modal-edit-agenda-{{ $agendaModal->id }}"
                            class="btn-primary h-9 cursor-pointer px-4 text-xs font-semibold"
                        >
                            Ubah Agenda
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Modal Edit Agenda --}}
        @if ($bisaEditModal)
            @php
                $isEditIni = $idEditTerbuka === $agendaModal->id;
                $terpilihEditIds = $isEditIni
                    ? collect(old('ditunjuk_ids', []))->map(fn ($id) => (int) $id)->all()
                    : $agendaModal->anggotaDitunjuk->pluck('id')->all();
            @endphp
            <div
                id="modal-edit-agenda-{{ $agendaModal->id }}"
                @class([
                    'agenda-modal fixed inset-0 z-50 items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs',
                    'flex' => $isEditIni,
                    'hidden' => ! $isEditIni,
                ])
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-edit-judul-{{ $agendaModal->id }}"
            >
                <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-[var(--line)] bg-white p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] pb-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">Ubah Agenda Kalender</p>
                            <h3 id="modal-edit-judul-{{ $agendaModal->id }}" class="mt-0.5 text-base font-bold text-[var(--ink)]">
                                {{ $agendaModal->judul }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            data-modal-close
                            aria-label="Tutup popup edit"
                            class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </div>

                    @if ($isEditIni && $errors->any())
                        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
                            <ul class="list-disc space-y-1 pl-4">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('agenda.update', $agendaModal) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_action" value="edit-{{ $agendaModal->id }}">

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="judul_edit_{{ $agendaModal->id }}" class="field-label">Judul Agenda</label>
                                <input
                                    id="judul_edit_{{ $agendaModal->id }}"
                                    name="judul"
                                    type="text"
                                    required
                                    maxlength="200"
                                    value="{{ $isEditIni ? old('judul') : $agendaModal->judul }}"
                                    class="field-input"
                                >
                            </div>

                            <div>
                                <label for="jenis_edit_{{ $agendaModal->id }}" class="field-label">Jenis Agenda</label>
                                <select id="jenis_edit_{{ $agendaModal->id }}" name="jenis" class="field-input">
                                    @foreach (\App\Models\Agenda::JENIS_OPTIONS as $kodeJenis => $namaJenis)
                                        <option value="{{ $kodeJenis }}" @selected(($isEditIni ? old('jenis') : $agendaModal->jenis) === $kodeJenis)>
                                            {{ $namaJenis }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="lokasi_edit_{{ $agendaModal->id }}" class="field-label">Ruangan / Lokasi</label>
                                <input
                                    id="lokasi_edit_{{ $agendaModal->id }}"
                                    name="lokasi"
                                    type="text"
                                    required
                                    maxlength="200"
                                    value="{{ $isEditIni ? old('lokasi') : $agendaModal->lokasi }}"
                                    class="field-input"
                                >
                            </div>

                            <div>
                                <label for="divisi_edit_{{ $agendaModal->id }}" class="field-label">Cakupan Divisi</label>
                                @if ($bisaLintasDivisi)
                                    <select id="divisi_edit_{{ $agendaModal->id }}" name="divisi_id" class="field-input">
                                        <option value="">Seluruh Biro (Global)</option>
                                        @foreach ($daftarDivisi as $divisi)
                                            <option value="{{ $divisi->id }}" @selected((int) ($isEditIni ? old('divisi_id') : $agendaModal->divisi_id) === $divisi->id)>
                                                Divisi {{ $divisi->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="hidden" name="divisi_id" value="{{ $agendaModal->divisi_id }}">
                                    <input type="text" disabled value="Divisi {{ $agendaModal->divisi?->nama ?? '-' }}" class="field-input bg-[var(--surface-muted)] text-[var(--ink-muted)]">
                                @endif
                            </div>

                            <div>
                                <label for="tanggal_edit_{{ $agendaModal->id }}" class="field-label">Tanggal</label>
                                <input
                                    id="tanggal_edit_{{ $agendaModal->id }}"
                                    name="tanggal"
                                    type="date"
                                    required
                                    value="{{ $isEditIni ? old('tanggal') : $agendaModal->waktu_mulai?->format('Y-m-d') }}"
                                    class="field-input font-mono-num"
                                >
                            </div>

                            <div>
                                <label for="jam_mulai_edit_{{ $agendaModal->id }}" class="field-label">Jam Mulai</label>
                                <input
                                    id="jam_mulai_edit_{{ $agendaModal->id }}"
                                    name="jam_mulai"
                                    type="time"
                                    required
                                    value="{{ $isEditIni ? old('jam_mulai') : $agendaModal->waktu_mulai?->format('H:i') }}"
                                    class="field-input font-mono-num"
                                >
                            </div>

                            <div>
                                <label for="jam_selesai_edit_{{ $agendaModal->id }}" class="field-label">Jam Selesai</label>
                                <input
                                    id="jam_selesai_edit_{{ $agendaModal->id }}"
                                    name="jam_selesai"
                                    type="time"
                                    required
                                    value="{{ $isEditIni ? old('jam_selesai') : $agendaModal->waktu_selesai?->format('H:i') }}"
                                    class="field-input font-mono-num"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="deskripsi_edit_{{ $agendaModal->id }}" class="field-label">Deskripsi / Catatan Rapat</label>
                                <textarea id="deskripsi_edit_{{ $agendaModal->id }}" name="deskripsi" rows="2" maxlength="2000" class="field-textarea">{{ $isEditIni ? old('deskripsi') : $agendaModal->deskripsi }}</textarea>
                            </div>
                        </div>

                        {{-- Tag Anggota yang Ditunjuk --}}
                        <div class="tag-picker rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 p-3.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold text-[var(--ink)]">Tag Anggota yang Ditunjuk</p>
                                <span class="tag-counter font-mono-num rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-bold text-[#0060BF]">
                                    {{ count($terpilihEditIds) }} dipilih
                                </span>
                            </div>

                            <input
                                type="search"
                                placeholder="Cari nama atau divisi anggota..."
                                class="tag-search mt-2.5 h-9 w-full rounded-lg border border-[var(--line)] bg-white px-3 text-xs focus:border-[#0082FF] focus:outline-none"
                            >

                            <div class="mt-2.5 grid max-h-44 gap-1.5 overflow-y-auto pr-1 sm:grid-cols-2">
                                @foreach ($daftarKandidatTag as $kandidat)
                                    <label
                                        data-tag-label="{{ strtolower($kandidat->name.' '.($kandidat->divisi?->nama ?? 'inti').' '.$kandidat->labelJabatan()) }}"
                                        class="tag-option flex cursor-pointer items-center gap-2 rounded-lg border border-[var(--line)]/70 bg-white px-2.5 py-2 text-xs transition-colors hover:border-[#0082FF]"
                                    >
                                        <input
                                            type="checkbox"
                                            name="ditunjuk_ids[]"
                                            value="{{ $kandidat->id }}"
                                            @checked(in_array($kandidat->id, $terpilihEditIds, true))
                                            class="tag-checkbox h-3.5 w-3.5 shrink-0 accent-[#0082FF]"
                                        >
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate font-semibold text-[var(--ink)]">{{ $kandidat->name }}</span>
                                            <span class="block truncate text-[10px] text-[var(--ink-muted)]">
                                                {{ $kandidat->labelJabatan() }}{{ $kandidat->divisi ? ' · '.$kandidat->divisi->nama : '' }}
                                            </span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[var(--line)] pt-4">
                            <span class="text-[11px] text-[var(--ink-muted)]">Perubahan akan langsung muncul pada kalender anggota terkait.</span>
                            <div class="flex items-center gap-2">
                                <button type="button" data-modal-close class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                                    Batal
                                </button>
                                <button type="submit" class="btn-primary h-9 cursor-pointer px-4 text-xs font-semibold">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('agenda.destroy', $agendaModal) }}" class="mt-3 border-t border-[var(--line)] pt-3">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-9 w-full cursor-pointer rounded-xl border border-rose-200 bg-rose-50 px-4 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100">
                            Hapus Agenda Ini
                        </button>
                    </form>
                </div>
            </div>
        @endif
    @endforeach

    {{-- Modal Tambah Agenda Baru (untuk Superadmin, Ketua, & Ketua Divisi) --}}
    @if ($bisaKelolaAgenda)
        @php
            $terpilihTambahIds = $bukaModalTambah
                ? collect(old('ditunjuk_ids', []))->map(fn ($id) => (int) $id)->all()
                : [];
        @endphp
        <div
            id="modal-tambah-agenda"
            @class([
                'agenda-modal fixed inset-0 z-50 items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs',
                'flex' => $bukaModalTambah,
                'hidden' => ! $bukaModalTambah,
            ])
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-tambah-agenda-judul"
        >
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-[var(--line)] bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] pb-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">Kalender Kegiatan</p>
                        <h3 id="modal-tambah-agenda-judul" class="mt-0.5 text-base font-bold text-[var(--ink)]">
                            Tambah Agenda Baru
                        </h3>
                    </div>
                    <button
                        type="button"
                        data-modal-close
                        aria-label="Tutup form tambah agenda"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]"
                    >
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                @if ($bukaModalTambah && $errors->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('agenda.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="form_action" value="tambah">

                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="judul_baru" class="field-label">Judul Agenda</label>
                            <input
                                id="judul_baru"
                                name="judul"
                                type="text"
                                required
                                maxlength="200"
                                value="{{ $bukaModalTambah ? old('judul') : '' }}"
                                placeholder="Contoh: Rapat Koordinasi Bulanan / Technical Meeting"
                                class="field-input"
                            >
                        </div>

                        <div>
                            <label for="jenis_baru" class="field-label">Jenis Agenda</label>
                            <select id="jenis_baru" name="jenis" class="field-input">
                                @foreach (\App\Models\Agenda::JENIS_OPTIONS as $kodeJenis => $namaJenis)
                                    <option value="{{ $kodeJenis }}" @selected(($bukaModalTambah ? old('jenis', 'rapat') : 'rapat') === $kodeJenis)>
                                        {{ $namaJenis }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="lokasi_baru" class="field-label">Ruangan / Lokasi</label>
                            <input
                                id="lokasi_baru"
                                name="lokasi"
                                type="text"
                                required
                                maxlength="200"
                                value="{{ $bukaModalTambah ? old('lokasi') : '' }}"
                                placeholder="Contoh: Ruang Rapat H.2.1 / Sekretariat"
                                class="field-input"
                            >
                        </div>

                        <div>
                            <label for="divisi_baru" class="field-label">Cakupan Divisi</label>
                            @if ($bisaLintasDivisi)
                                <select id="divisi_baru" name="divisi_id" class="field-input">
                                    <option value="">Seluruh Biro (Global)</option>
                                    @foreach ($daftarDivisi as $divisi)
                                        <option value="{{ $divisi->id }}" @selected($bukaModalTambah && (int) old('divisi_id') === $divisi->id)>
                                            Divisi {{ $divisi->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input type="hidden" name="divisi_id" value="{{ $user->divisi_id }}">
                                <input
                                    id="divisi_baru"
                                    type="text"
                                    disabled
                                    value="Divisi {{ $user->divisi?->nama ?? '-' }}"
                                    class="field-input bg-[var(--surface-muted)] text-[var(--ink-muted)]"
                                >
                            @endif
                        </div>

                        <div>
                            <label for="tanggal_baru" class="field-label">Tanggal</label>
                            <input
                                id="tanggal_baru"
                                name="tanggal"
                                type="date"
                                required
                                value="{{ $bukaModalTambah ? old('tanggal', now()->format('Y-m-d')) : now()->format('Y-m-d') }}"
                                class="field-input font-mono-num"
                            >
                        </div>

                        <div>
                            <label for="jam_mulai_baru" class="field-label">Jam Mulai</label>
                            <input
                                id="jam_mulai_baru"
                                name="jam_mulai"
                                type="time"
                                required
                                value="{{ $bukaModalTambah ? old('jam_mulai', '09:00') : '09:00' }}"
                                class="field-input font-mono-num"
                            >
                        </div>

                        <div>
                            <label for="jam_selesai_baru" class="field-label">Jam Selesai</label>
                            <input
                                id="jam_selesai_baru"
                                name="jam_selesai"
                                type="time"
                                required
                                value="{{ $bukaModalTambah ? old('jam_selesai', '11:00') : '11:00' }}"
                                class="field-input font-mono-num"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="deskripsi_baru" class="field-label">Deskripsi / Catatan Rapat (Opsional)</label>
                            <textarea
                                id="deskripsi_baru"
                                name="deskripsi"
                                rows="2"
                                maxlength="2000"
                                placeholder="Bahasan rapat, perlengkapan, atau arahan tugas..."
                                class="field-textarea"
                            >{{ $bukaModalTambah ? old('deskripsi') : '' }}</textarea>
                        </div>
                    </div>

                    {{-- Tag Anggota yang Ditunjuk --}}
                    <div class="tag-picker rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold text-[var(--ink)]">Tag Anggota yang Ditunjuk</p>
                                <p class="text-[11px] text-[var(--ink-muted)]">
                                    Anggota yang ditandai akan melihat badge "Anda Ditunjuk" pada kalender mereka.
                                </p>
                            </div>
                            <span class="tag-counter font-mono-num rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-bold text-[#0060BF]">
                                {{ count($terpilihTambahIds) }} dipilih
                            </span>
                        </div>

                        <input
                            type="search"
                            placeholder="Cari nama atau divisi anggota..."
                            class="tag-search mt-2.5 h-9 w-full rounded-lg border border-[var(--line)] bg-white px-3 text-xs focus:border-[#0082FF] focus:outline-none"
                        >

                        <div class="mt-2.5 grid max-h-44 gap-1.5 overflow-y-auto pr-1 sm:grid-cols-2">
                            @foreach ($daftarKandidatTag as $kandidat)
                                <label
                                    data-tag-label="{{ strtolower($kandidat->name.' '.($kandidat->divisi?->nama ?? 'inti').' '.$kandidat->labelJabatan()) }}"
                                    class="tag-option flex cursor-pointer items-center gap-2 rounded-lg border border-[var(--line)]/70 bg-white px-2.5 py-2 text-xs transition-colors hover:border-[#0082FF]"
                                >
                                    <input
                                        type="checkbox"
                                        name="ditunjuk_ids[]"
                                        value="{{ $kandidat->id }}"
                                        @checked(in_array($kandidat->id, $terpilihTambahIds, true))
                                        class="tag-checkbox h-3.5 w-3.5 shrink-0 accent-[#0082FF]"
                                    >
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold text-[var(--ink)]">{{ $kandidat->name }}</span>
                                        <span class="block truncate text-[10px] text-[var(--ink-muted)]">
                                            {{ $kandidat->labelJabatan() }}{{ $kandidat->divisi ? ' · '.$kandidat->divisi->nama : '' }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] pt-4">
                        <button type="button" data-modal-close class="h-10 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                            Batal
                        </button>
                        <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                            Simpan Agenda ke Kalender
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function openModal(modal) {
                if (!modal) {
                    return;
                }
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            function closeModal(modal) {
                if (!modal) {
                    return;
                }
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            const modalTambah = document.getElementById('modal-tambah-agenda');
            const inputTanggalBaru = document.getElementById('tanggal_baru');
            const btnHeaderTambah = document.getElementById('btn-buka-modal-tambah-agenda');

            if (btnHeaderTambah && modalTambah) {
                btnHeaderTambah.addEventListener('click', function () {
                    const defaultDate = btnHeaderTambah.getAttribute('data-default-date');
                    if (inputTanggalBaru && defaultDate) {
                        inputTanggalBaru.value = defaultDate;
                    }
                    openModal(modalTambah);
                });
            }

            document.querySelectorAll('[data-open-tambah-tanggal]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const tgl = btn.getAttribute('data-open-tambah-tanggal');
                    if (inputTanggalBaru && tgl) {
                        inputTanggalBaru.value = tgl;
                    }
                    openModal(modalTambah);
                });
            });

            document.querySelectorAll('[data-modal-target]').forEach(function (trigger) {
                trigger.addEventListener('click', function () {
                    const target = document.getElementById(trigger.getAttribute('data-modal-target'));
                    openModal(target);
                });
            });

            document.querySelectorAll('[data-switch-to-modal]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    closeModal(btn.closest('.agenda-modal'));
                    const target = document.getElementById(btn.getAttribute('data-switch-to-modal'));
                    openModal(target);
                });
            });

            document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    closeModal(btn.closest('.agenda-modal'));
                });
            });

            document.querySelectorAll('.agenda-modal').forEach(function (modal) {
                modal.addEventListener('click', function (event) {
                    if (event.target === modal) {
                        closeModal(modal);
                    }
                });
            });

            document.querySelectorAll('.tag-picker').forEach(function (picker) {
                const search = picker.querySelector('.tag-search');
                const counter = picker.querySelector('.tag-counter');
                const checkboxes = picker.querySelectorAll('.tag-checkbox');
                const options = picker.querySelectorAll('.tag-option');

                function updateCounter() {
                    if (!counter) {
                        return;
                    }
                    let count = 0;
                    checkboxes.forEach(function (cb) {
                        if (cb.checked) {
                            count++;
                        }
                    });
                    counter.textContent = count + ' dipilih';
                }

                checkboxes.forEach(function (cb) {
                    cb.addEventListener('change', updateCounter);
                });

                if (search) {
                    search.addEventListener('input', function () {
                        const q = search.value.trim().toLowerCase();
                        options.forEach(function (opt) {
                            const text = opt.getAttribute('data-tag-label') || '';
                            opt.classList.toggle('hidden', q !== '' && !text.includes(q));
                        });
                    });
                }
            });
        });
    </script>
@endsection
