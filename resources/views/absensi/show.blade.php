@extends('layouts.app')

@section('title', 'Rekap Presensi — '.$sesi->judul_sesi)

@section('content')
    @php
        $totalWajib = max(0, (int) $ringkasan['wajib']);
        $totalBelumAlfa = (int) $ringkasan['belum'] + (int) $ringkasan['alfa'];
        $persenHadir = $totalWajib > 0 ? (int) round(((int) $ringkasan['hadir'] / $totalWajib) * 100) : 0;
        $persenIzin = $totalWajib > 0 ? (int) round(((int) $ringkasan['izin_sakit'] / $totalWajib) * 100) : 0;
        $sedangBerlangsung = $sesi->sedangBerlangsung();
    @endphp

    <div
        x-data="{
            cariPeserta: '',
            tabStatus: 'semua',
            tokenDisalin: false,
            salinToken(teks) {
                if (!navigator.clipboard) return;
                navigator.clipboard.writeText(teks);
                this.tokenDisalin = true;
                setTimeout(() => { this.tokenDisalin = false; }, 1800);
            }
        }"
        class="space-y-6"
    >
        {{-- Toolbar Navigasi & Aksi Sesi --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('absensi.index') }}"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)]"
            >
                <span aria-hidden="true">&larr;</span>
                <span>Pusat Presensi</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('absensi.sesi.ekspor', ['sesi' => $sesi, 'divisi_id' => $filterDivisiId]) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-emerald-500/40 hover:bg-emerald-50/50"
                >
                    <svg aria-hidden="true" class="h-4 w-4 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z" />
                        <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                    </svg>
                    <span>Ekspor Excel</span>
                </a>

                <a
                    href="{{ route('absensi.sesi.cetak', ['sesi' => $sesi, 'divisi_id' => $filterDivisiId]) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-[#0082FF]/50 hover:bg-[var(--surface-muted)]"
                >
                    <svg aria-hidden="true" class="h-4 w-4 text-[var(--ink-muted)]" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5 2.75C5 1.784 5.784 1 6.75 1h6.5c.966 0 1.75.784 1.75 1.75v3.552c.377.046.752.097 1.126.153A2.212 2.212 0 0 1 18 8.653v4.097A2.25 2.25 0 0 1 15.75 15h-.241l.305 1.984A1.75 1.75 0 0 1 14.084 19H5.915a1.75 1.75 0 0 1-1.73-2.016L4.492 15H4.25A2.25 2.25 0 0 1 2 12.75V8.653c0-1.082.775-2.034 1.874-2.198.374-.056.75-.107 1.127-.153L5 6.25v-3.5Zm8.5 3.397a41.533 41.533 0 0 0-7 0V2.75a.25.25 0 0 1 .25-.25h6.5a.25.25 0 0 1 .25.25v3.397ZM6.608 12.5a.25.25 0 0 0-.247.212l-.693 4.5a.25.25 0 0 0 .247.288h8.17a.25.25 0 0 0 .246-.288l-.692-4.5a.25.25 0 0 0-.247-.212H6.608Z" clip-rule="evenodd" />
                    </svg>
                    <span>Cetak / PDF</span>
                </a>

                @if ($bisaKelola)
                    <form method="POST" action="{{ route('absensi.sesi.toggle', $sesi) }}">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            @class([
                                'inline-flex h-9 cursor-pointer items-center rounded-lg px-3.5 text-xs font-semibold text-white shadow-2xs transition-colors',
                                'bg-rose-600 hover:bg-rose-700' => $sesi->aktif,
                                'bg-[#0082FF] hover:bg-[#006AD1]' => ! $sesi->aktif,
                            ])
                        >
                            {{ $sesi->aktif ? 'Tutup Sesi Sekarang' : 'Buka Kembali Sesi' }}
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Kartu Kepala Sesi & Meter Tingkat Kehadiran --}}
        <section class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
            <div class="flex flex-col justify-between gap-5 p-5 sm:p-6 lg:flex-row lg:items-center">
                <div class="min-w-0 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-xs font-bold',
                            'border-emerald-200 bg-emerald-50 text-emerald-800' => $sedangBerlangsung,
                            'border-slate-200 bg-slate-100 text-slate-700' => ! $sedangBerlangsung,
                        ])>
                            <span @class([
                                'h-1.5 w-1.5 rounded-full',
                                'bg-emerald-600' => $sedangBerlangsung,
                                'bg-slate-400' => ! $sedangBerlangsung,
                            ])></span>
                            {{ $sedangBerlangsung ? 'Sedang Berlangsung' : 'Tidak Aktif / Selesai' }}
                        </span>

                        <span class="rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2.5 py-0.5 text-xs font-semibold text-[#0060BF]">
                            {{ $sesi->divisiEfektif() ? 'Divisi '.$sesi->divisiEfektif()->nama : 'Seluruh Organisasi' }}
                        </span>

                        @if ($sesi->agenda !== null)
                            <span class="rounded-md border border-[var(--line)] bg-[var(--bg)] px-2.5 py-0.5 text-xs font-semibold text-[var(--ink-muted)]">
                                Terkait Agenda
                            </span>
                        @endif

                        @if ($wifiWajibAktif)
                            <span class="rounded-md border border-[#FF6600]/25 bg-[#FFF1E6] px-2.5 py-0.5 text-xs font-semibold text-[#C2410C]">
                                Wajib Wi-Fi Kampus
                            </span>
                        @endif
                    </div>

                    <h1 class="text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        {{ $sesi->judulTampil() }}
                    </h1>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[var(--ink-muted)]">
                        <span class="font-medium text-[var(--ink)]">{{ $sesi->judul_sesi }}</span>
                        @if ($sesi->lokasiTampil())
                            <span>Lokasi: <strong class="text-[var(--ink)]">{{ $sesi->lokasiTampil() }}</strong></span>
                        @endif
                        <span class="font-mono-num">
                            {{ $sesi->waktu_buka?->format('d M Y, H:i') }} &ndash; {{ $sesi->waktu_tutup?->format('H:i') }} WIB
                        </span>
                    </div>
                </div>

                @if ($sesi->kode_token && $bisaKelola)
                    <div class="flex shrink-0 items-center justify-between gap-4 rounded-xl bg-[#0B1F3A] px-4 py-3 text-white sm:min-w-[230px]">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Kode Token Sesi</p>
                            <p class="font-mono-num mt-0.5 text-xl font-bold tracking-[0.2em] text-white">
                                {{ $sesi->kode_token }}
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="salinToken(@js($sesi->kode_token))"
                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-white/15 bg-white/10 px-2.5 text-[11px] font-semibold text-white transition-colors hover:bg-white/20"
                        >
                            <span x-text="tokenDisalin ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>
                @endif
            </div>

            {{-- Progress Bar Kehadiran --}}
            <div class="border-t border-[var(--line)] bg-[var(--bg)]/60 px-5 py-3.5 sm:px-6">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-semibold text-[var(--ink-muted)]">Tingkat Kehadiran Peserta</span>
                    <span class="font-mono-num font-bold text-[var(--ink)]">
                        {{ $ringkasan['hadir'] }} / {{ $ringkasan['wajib'] }} hadir ({{ $persenHadir }}%)
                    </span>
                </div>
                <div class="mt-2 flex h-2 w-full overflow-hidden rounded-full bg-slate-200">
                    @if ($persenHadir > 0)
                        <div class="h-full bg-emerald-500 transition-all" style="width: {{ min(100, $persenHadir) }}%"></div>
                    @endif
                    @if ($persenIzin > 0)
                        <div class="h-full bg-[#0082FF] transition-all" style="width: {{ min(100 - $persenHadir, $persenIzin) }}%"></div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Tiket Presensi Pribadi bagi Pengurus yang Belum Absen --}}
        @if ($wajibAbsen && ! $absensiSaya && $sedangBerlangsung)
            <section class="flex flex-col justify-between gap-4 rounded-xl border border-[#FF6600]/35 border-l-4 border-l-[#FF6600] bg-white p-4 shadow-2xs sm:flex-row sm:items-center sm:p-5">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">Presensi Pribadi Anda</p>
                    <p class="mt-0.5 text-sm font-semibold text-[var(--ink)]">
                        Sebagai {{ $user->labelJabatan() }}, silakan konfirmasi kehadiran Anda pada sesi ini.
                    </p>
                </div>
                <form method="POST" action="{{ route('absensi.hadir', $sesi) }}" class="flex items-center gap-2">
                    @csrf
                    @if ($sesi->kode_token)
                        <input
                            type="text"
                            name="kode_token"
                            required
                            placeholder="TOKEN"
                            aria-label="Kode token"
                            class="font-mono-num h-9 w-28 rounded-lg border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-bold tracking-widest uppercase focus:border-[#0082FF] focus:bg-white focus:outline-none"
                        >
                    @endif
                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#006AD1]">
                        Hadir Sekarang
                    </button>
                </form>
            </section>
        @endif

        {{-- 4 Kartu Metrik Ringkas --}}
        <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <div class="rounded-xl border border-[var(--line)] border-l-4 border-l-[#0B1F3A] bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Wajib Presensi</p>
                <p class="font-mono-num mt-1.5 text-2xl font-bold text-[var(--ink)] sm:text-3xl">{{ $ringkasan['wajib'] }}</p>
                <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">Tanpa Superadmin</p>
            </div>
            <div class="rounded-xl border border-[var(--line)] border-l-4 border-l-emerald-500 bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Hadir</p>
                <p class="font-mono-num mt-1.5 text-2xl font-bold text-emerald-700 sm:text-3xl">{{ $ringkasan['hadir'] }}</p>
                <p class="font-mono-num mt-0.5 text-[11px] text-[var(--ink-muted)]">{{ $persenHadir }}% dari peserta</p>
            </div>
            <div class="rounded-xl border border-[var(--line)] border-l-4 border-l-[#0082FF] bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#0060BF]">Izin / Sakit</p>
                <p class="font-mono-num mt-1.5 text-2xl font-bold text-[#0060BF] sm:text-3xl">{{ $ringkasan['izin_sakit'] }}</p>
                <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">Keterangan tercatat</p>
            </div>
            <div class="rounded-xl border border-[var(--line)] border-l-4 border-l-[#FF6600] bg-white p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#C2410C]">Belum / Alfa</p>
                <p class="font-mono-num mt-1.5 text-2xl font-bold text-[#C2410C] sm:text-3xl">{{ $totalBelumAlfa }}</p>
                <p class="font-mono-num mt-0.5 text-[11px] text-[var(--ink-muted)]">{{ $ringkasan['belum'] }} belum &middot; {{ $ringkasan['alfa'] }} alfa</p>
            </div>
        </section>

        {{-- Data Table Daftar Kehadiran Peserta --}}
        <section class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
            <div class="flex flex-col justify-between gap-3 border-b border-[var(--line)] p-4 sm:px-5 lg:flex-row lg:items-center">
                <div>
                    <h2 class="text-base font-bold text-[var(--ink)]">
                        Daftar Kehadiran Peserta
                        @if ($user->peran === \App\Enums\Peran::KetuaDivisi)
                            (Divisi {{ $user->divisi?->nama }})
                        @endif
                    </h2>
                    <p class="text-xs text-[var(--ink-muted)]">Gunakan filter status atau pencarian cepat untuk meninjau peserta tertentu.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div role="tablist" aria-label="Filter status kehadiran" class="inline-flex rounded-lg border border-[var(--line)] bg-[var(--bg)] p-0.5 text-xs">
                        <button
                            type="button"
                            @click="tabStatus = 'semua'"
                            :class="tabStatus === 'semua' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                            class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                        >
                            Semua
                        </button>
                        <button
                            type="button"
                            @click="tabStatus = 'hadir'"
                            :class="tabStatus === 'hadir' ? 'bg-white font-semibold text-emerald-700 shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                            class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                        >
                            Hadir
                        </button>
                        <button
                            type="button"
                            @click="tabStatus = 'izin_sakit'"
                            :class="tabStatus === 'izin_sakit' ? 'bg-white font-semibold text-[#0060BF] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                            class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                        >
                            Izin/Sakit
                        </button>
                        <button
                            type="button"
                            @click="tabStatus = 'belum_alfa'"
                            :class="tabStatus === 'belum_alfa' ? 'bg-white font-semibold text-[#C2410C] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                            class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                        >
                            Belum/Alfa
                        </button>
                    </div>

                    <input
                        type="search"
                        x-model="cariPeserta"
                        placeholder="Cari nama atau NIM..."
                        aria-label="Cari peserta"
                        class="h-8 w-44 rounded-lg border border-[var(--line)] bg-white px-3 text-xs text-[var(--ink)] placeholder:text-[var(--ink-muted)] focus:border-[#0082FF] focus:outline-none focus:ring-2 focus:ring-[#0082FF]/20"
                    >

                    @if ($bisaFilterDivisi)
                        <form method="GET" action="{{ route('absensi.sesi.show', $sesi) }}">
                            <label for="filter_divisi" class="sr-only">Filter Divisi</label>
                            <select
                                id="filter_divisi"
                                name="divisi_id"
                                onchange="this.form.submit()"
                                class="h-8 rounded-lg border border-[var(--line)] bg-[var(--bg)] px-2.5 text-xs font-semibold text-[var(--ink)] focus:border-[#0082FF] focus:outline-none"
                            >
                                <option value="">Semua Divisi</option>
                                @foreach ($daftarDivisi as $divisi)
                                    <option value="{{ $divisi->id }}" @selected($filterDivisiId === $divisi->id)>
                                        Divisi {{ $divisi->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[660px] border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-[var(--line)] bg-[var(--bg)]/70 text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">
                            <th class="px-5 py-3">Peserta</th>
                            <th class="px-3 py-3">Jabatan &amp; Divisi</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">Waktu &amp; Metode</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Koreksi Manual</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        @foreach ($daftarPesertaWajib as $peserta)
                            @php
                                $catatan = $absensiByUser->get($peserta->id);
                                $grupStatus = match (true) {
                                    $catatan === null => 'belum_alfa',
                                    $catatan->status === 'hadir' => 'hadir',
                                    in_array($catatan->status, ['izin', 'sakit'], true) => 'izin_sakit',
                                    default => 'belum_alfa',
                                };
                                $teksCariPeserta = mb_strtolower($peserta->name.' '.($peserta->nim ?? '').' '.($peserta->divisi?->nama ?? '').' '.$peserta->labelJabatan());
                                $fotoPeserta = $peserta->urlFotoProfil();
                            @endphp
                            <tr
                                data-status-group="{{ $grupStatus }}"
                                data-search="{{ $teksCariPeserta }}"
                                x-show="(tabStatus === 'semua' || tabStatus === $el.dataset.statusGroup) && (cariPeserta.trim() === '' || $el.dataset.search.includes(cariPeserta.trim().toLowerCase()))"
                                class="transition-colors hover:bg-[var(--bg)]/60"
                            >
                                <td class="px-5 py-3 align-middle">
                                    <div class="flex items-center gap-3">
                                        @if ($fotoPeserta)
                                            <img
                                                src="{{ $fotoPeserta }}"
                                                alt="Foto {{ $peserta->name }}"
                                                width="32"
                                                height="32"
                                                loading="lazy"
                                                class="h-8 w-8 shrink-0 rounded-full border border-[var(--line)] object-cover"
                                            >
                                        @else
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[var(--line)] bg-[var(--surface-muted)] text-[11px] font-bold text-[var(--navy)]">
                                                {{ strtoupper(mb_substr($peserta->name, 0, 2)) }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-[var(--ink)]">{{ $peserta->name }}</p>
                                            <p class="font-mono-num truncate text-[11px] text-[var(--ink-muted)]">{{ $peserta->nim ?? $peserta->email }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3 py-3 align-middle">
                                    <p class="font-semibold text-[var(--ink)]">{{ $peserta->labelJabatan() }}</p>
                                    @if ($peserta->divisi)
                                        <p class="text-[11px] text-[var(--ink-muted)]">Divisi {{ $peserta->divisi->nama }}</p>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-middle">
                                    @if (! $catatan)
                                        <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                            Belum Absen
                                        </span>
                                    @elseif ($catatan->status === 'hadir')
                                        <span class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                            Hadir
                                        </span>
                                    @elseif (in_array($catatan->status, ['izin', 'sakit'], true))
                                        <span class="inline-flex items-center rounded-md border border-[#0082FF]/25 bg-[#E6F2FF] px-2.5 py-1 text-[11px] font-bold text-[#0060BF]">
                                            {{ ucfirst($catatan->status) }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-800">
                                            Alfa
                                        </span>
                                    @endif
                                </td>

                                <td class="px-3 py-3 align-middle text-[var(--ink-muted)]">
                                    @if ($catatan)
                                        <p class="font-mono-num font-semibold text-[var(--ink)]">
                                            {{ $catatan->waktu_absen?->format('H:i:s') }} WIB
                                        </p>
                                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                                            <span>{{ $catatan->metode === 'mandiri' ? 'Mandiri' : 'Manual BHP' }}</span>
                                            @if ($catatan->terverifikasi_wifi_kampus)
                                                <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">
                                                    Wi-Fi Kampus
                                                </span>
                                            @endif
                                        </div>
                                        @if ($catatan->keterangan)
                                            <p class="mt-0.5 text-[11px] italic text-[var(--ink-muted)]">{{ $catatan->keterangan }}</p>
                                        @endif
                                    @else
                                        <span>&mdash;</span>
                                    @endif
                                </td>

                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right align-middle">
                                        <form method="POST" action="{{ route('absensi.manual', $sesi) }}" class="inline-flex items-center justify-end gap-1.5">
                                            @csrf
                                            <input type="hidden" name="user_id" value="{{ $peserta->id }}">
                                            <select
                                                name="status"
                                                aria-label="Status manual untuk {{ $peserta->name }}"
                                                class="h-8 rounded-lg border border-[var(--line)] bg-[var(--bg)] px-2 text-xs font-medium text-[var(--ink)] focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                            >
                                                @foreach (['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alfa' => 'Alfa'] as $val => $lbl)
                                                    <option value="{{ $val }}" @selected($catatan?->status === $val)>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                            <input
                                                type="text"
                                                name="keterangan"
                                                maxlength="255"
                                                value="{{ $catatan?->keterangan }}"
                                                placeholder="Catatan..."
                                                aria-label="Catatan untuk {{ $peserta->name }}"
                                                class="hidden h-8 w-28 rounded-lg border border-[var(--line)] bg-white px-2 text-xs text-[var(--ink)] focus:border-[#0082FF] focus:outline-none xl:inline-block"
                                            >
                                            <button
                                                type="submit"
                                                class="inline-flex h-8 cursor-pointer items-center rounded-lg bg-[#0B1F3A] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#0082FF]"
                                            >
                                                Simpan
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
