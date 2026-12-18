@extends('layouts.app')

@section('title', 'Presensi')

@section('content')
    @php
        $adaPrefillAgenda = $bisaKelola && $prefillAgendaId !== null && $daftarAgenda->contains('id', $prefillAgendaId);
        $modeSesiAwal = old('mode_sesi', $adaPrefillAgenda ? 'agenda' : 'mandiri');
        $bukaModalSesiAwal = $bisaKelola && ($adaPrefillAgenda || $errors->hasAny(['agenda_id', 'judul_sesi', 'lokasi', 'waktu_buka', 'waktu_tutup', 'kode_token']));
        $bukaModalWifiAwal = $bisaKelola && $errors->hasAny(['wajib_wifi', 'daftar_cidr']);
        $jumlahSesiAktif = $sesiSedangDibuka->count();
        $jumlahSesiSelesai = max(0, $daftarSesi->count() - $jumlahSesiAktif);
    @endphp

    <div
        x-data="{
            modalSesi: @js($bukaModalSesiAwal),
            modalWifi: @js($bukaModalWifiAwal),
            modeSesi: @js($modeSesiAwal),
            tabRiwayat: 'semua',
            cariSesi: '',
            tambahIpSaatIni(cidr) {
                if (!cidr || !this.$refs.textareaCidr) return;
                const daftar = this.$refs.textareaCidr.value
                    .split(/[\s,;]+/)
                    .map((v) => v.trim())
                    .filter(Boolean);
                if (!daftar.includes(cidr)) {
                    daftar.push(cidr);
                }
                this.$refs.textareaCidr.value = daftar.join(', ');
                this.$refs.textareaCidr.focus();
            }
        }"
        @keydown.escape.window="modalSesi = false; modalWifi = false"
        class="space-y-6"
    >
        {{-- Command Bar / Header Fungsional --}}
        <header class="rounded-xl border border-[var(--line)] bg-white p-5 shadow-2xs sm:p-6">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-md bg-[#0B1F3A] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                            Pusat Presensi
                        </span>

                        @if ($wajibAbsen)
                            <span class="inline-flex items-center gap-1.5 rounded-md border border-[#FF6600]/25 bg-[#FFF1E6] px-2.5 py-0.5 text-[11px] font-semibold text-[#C2410C]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                                Wajib Absen &middot; {{ $user->labelJabatan() }}
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-md border border-[var(--line)] bg-[var(--surface-muted)] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--ink-muted)]">
                                Pengawas (Bebas Absen)
                            </span>
                        @endif

                        <span @class([
                            'inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-[11px] font-semibold',
                            'border-emerald-200 bg-emerald-50 text-emerald-800' => $wifiGlobalAktif,
                            'border-[var(--line)] bg-[var(--bg)] text-[var(--ink-muted)]' => ! $wifiGlobalAktif,
                        ])>
                            <span @class([
                                'h-1.5 w-1.5 rounded-full',
                                'bg-emerald-600' => $wifiGlobalAktif,
                                'bg-slate-400' => ! $wifiGlobalAktif,
                            ])></span>
                            Wi-Fi Kampus: {{ $wifiGlobalAktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <h1 class="text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Presensi &amp; Tiket Kehadiran
                    </h1>
                    <p class="max-w-2xl text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        Pencatatan kehadiran rapat dan kegiatan organisasi secara mandiri maupun terhubung dengan jadwal
                        <a href="{{ route('agenda.index') }}" class="font-semibold text-[var(--accent-text)] underline-offset-4 hover:underline">Agenda</a>.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:bg-[var(--surface-muted)]"
                    >
                        <svg aria-hidden="true" class="h-4 w-4 text-[var(--ink-muted)]" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                        </svg>
                        <span>Jadwal Agenda</span>
                    </a>

                    @if ($bisaKelola)
                        <button
                            type="button"
                            @click="modalWifi = true"
                            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] shadow-2xs transition-colors hover:border-[#FF6600]/50 hover:bg-[#FFF1E6]/50"
                        >
                            <svg aria-hidden="true" class="h-4 w-4 text-[#C2410C]" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M.676 6.941A12.964 12.964 0 0 1 10 3c3.657 0 6.963 1.511 9.324 3.941a.75.75 0 0 1-.008 1.052l-.355.355a.75.75 0 0 1-1.064-.007A10.97 10.97 0 0 0 10 5a10.97 10.97 0 0 0-7.897 3.341.75.75 0 0 1-1.064.007l-.355-.355a.75.75 0 0 1-.008-1.052Zm3.168 3.168A8.969 8.969 0 0 1 10 7.5c2.478 0 4.723 1.002 6.356 2.609a.75.75 0 0 1-.011 1.057l-.357.357a.75.75 0 0 1-1.06-.004A6.978 6.978 0 0 0 10 9.5a6.978 6.978 0 0 0-4.928 2.019.75.75 0 0 1-1.06.004l-.357-.357a.75.75 0 0 1-.011-1.057Zm3.184 3.184A4.98 4.98 0 0 1 10 12c1.193 0 2.288.419 3.146 1.118a.75.75 0 0 1-.043 1.112l-.362.362a.75.75 0 0 1-1.045.019A2.988 2.988 0 0 0 10 14c-.638 0-1.229.2-1.714.54a.75.75 0 0 1-1.033-.025l-.36-.36a.75.75 0 0 1-.044-1.112l.179-.15ZM10 17.5a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5Z" clip-rule="evenodd" />
                            </svg>
                            <span>Pengaturan Wi-Fi</span>
                        </button>

                        <button
                            type="button"
                            @click="modalSesi = true"
                            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#006AD1]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                            </svg>
                            <span>Buka Sesi Baru</span>
                        </button>
                    @endif
                </div>
            </div>
        </header>

        {{-- Tiket Check-In Sesi Sedang Dibuka --}}
        @if ($wajibAbsen)
            <section aria-labelledby="judul-sesi-aktif" class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 id="judul-sesi-aktif" class="text-sm font-bold uppercase tracking-wider text-[var(--ink)]">
                            Tiket Presensi Aktif
                        </h2>
                        <p class="text-xs text-[var(--ink-muted)]">
                            Konfirmasi kehadiran sebelum jendela waktu sesi ditutup.
                        </p>
                    </div>
                    <span @class([
                        'font-mono-num inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs font-bold',
                        'border-emerald-200 bg-emerald-50 text-emerald-800' => $jumlahSesiAktif > 0,
                        'border-[var(--line)] bg-white text-[var(--ink-muted)]' => $jumlahSesiAktif === 0,
                    ])>
                        @if ($jumlahSesiAktif > 0)
                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                        @endif
                        {{ $jumlahSesiAktif }} aktif
                    </span>
                </div>

                @if ($sesiSedangDibuka->isEmpty())
                    <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-[var(--line)] bg-white px-4 py-10 text-center">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-[var(--surface-muted)] text-[var(--ink-muted)]">
                            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <p class="mt-3 text-sm font-semibold text-[var(--ink)]">Tidak ada sesi presensi yang sedang dibuka</p>
                        <p class="mt-1 max-w-md text-xs text-[var(--ink-muted)]">
                            {{ $bisaKelola ? 'Klik tombol "Buka Sesi Baru" di kanan atas untuk membuka daftar hadir kegiatan.' : 'Tiket pengisian kehadiran akan otomatis muncul di sini saat pengurus membuka sesi.' }}
                        </p>
                    </div>
                @else
                    <div class="grid gap-4 md:grid-cols-2">
                        @foreach ($sesiSedangDibuka as $sesiAktif)
                            @php
                                $catatanSaya = $absensiSayaBySesi->get($sesiAktif->id);
                                $divisiAktif = $sesiAktif->divisiEfektif();
                                $lokasiAktif = $sesiAktif->lokasiTampil();
                            @endphp
                            <article class="flex flex-col justify-between overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs transition-colors hover:border-[#0082FF]/50">
                                {{-- Kepala Tiket Navy --}}
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center gap-1.5 rounded bg-emerald-500/20 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-200 ring-1 ring-inset ring-emerald-400/30">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                                Dibuka
                                            </span>
                                            <span class="text-xs font-semibold text-sky-100">
                                                {{ $divisiAktif ? 'Divisi '.$divisiAktif->nama : 'Seluruh Anggota' }}
                                            </span>
                                        </div>

                                        <span class="font-mono-num text-xs font-semibold text-sky-200">
                                            {{ $sesiAktif->waktu_buka?->format('H:i') }} &ndash; {{ $sesiAktif->waktu_tutup?->format('H:i') }} WIB
                                        </span>
                                    </div>

                                    <div class="space-y-2 p-4 sm:p-5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if ($sesiAktif->agenda !== null)
                                                <span class="rounded border border-[var(--line)] bg-[var(--bg)] px-2 py-0.5 text-[10px] font-semibold text-[var(--ink-muted)]">
                                                    Terkait Agenda
                                                </span>
                                            @endif
                                            @if ($sesiAktif->wajib_wifi_kampus || $wifiGlobalAktif)
                                                <span class="rounded border border-[#FF6600]/25 bg-[#FFF1E6] px-2 py-0.5 text-[10px] font-semibold text-[#C2410C]">
                                                    Wajib Wi-Fi Kampus
                                                </span>
                                            @endif
                                            @if ($sesiAktif->kode_token)
                                                <span class="rounded border border-[#0082FF]/25 bg-[#E6F2FF] px-2 py-0.5 text-[10px] font-semibold text-[#0060BF]">
                                                    Pakai Token
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="text-base font-bold leading-snug text-[var(--ink)]">
                                            {{ $sesiAktif->judulTampil() }}
                                        </h3>

                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-[var(--ink-muted)]">
                                            <span>{{ $sesiAktif->judul_sesi }}</span>
                                            @if ($lokasiAktif)
                                                <span class="inline-flex items-center gap-1 font-medium text-[var(--ink)]">
                                                    <svg aria-hidden="true" class="h-3.5 w-3.5 text-[var(--ink-muted)]" viewBox="0 0 20 20" fill="currentColor">
                                                        <path fill-rule="evenodd" d="m9.69 18.933.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 0 0 .281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 1 0 3 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 0 0 2.273 1.765 11.842 11.842 0 0 0 .976.544l.062.029.018.008.006.003ZM10 11.25a2.25 2.25 0 1 0 0-4.5 2.25 2.25 0 0 0 0 4.5Z" clip-rule="evenodd" />
                                                    </svg>
                                                    {{ $lokasiAktif }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                {{-- Garis Sobekan Tiket & Area Check-In --}}
                                <div class="border-t border-dashed border-slate-300 bg-[var(--bg)]/65 px-4 py-3.5 sm:px-5">
                                    @if ($catatanSaya)
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-900">
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                                </svg>
                                                <span>Tercatat: {{ strtoupper($catatanSaya->status) }}</span>
                                            </span>
                                            <span class="font-mono-num text-[11px] font-bold text-emerald-800">
                                                {{ $catatanSaya->waktu_absen?->format('H:i:s') }} WIB
                                            </span>
                                        </div>
                                    @else
                                        <form method="POST" action="{{ route('absensi.hadir', $sesiAktif) }}" class="flex flex-col gap-2 sm:flex-row">
                                            @csrf
                                            @if ($sesiAktif->kode_token)
                                                <input
                                                    type="text"
                                                    name="kode_token"
                                                    required
                                                    maxlength="20"
                                                    placeholder="KODE TOKEN"
                                                    aria-label="Kode token sesi"
                                                    class="font-mono-num h-10 flex-1 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-bold tracking-widest text-[var(--ink)] uppercase placeholder:font-normal placeholder:tracking-normal focus:border-[#0082FF] focus:outline-none focus:ring-2 focus:ring-[#0082FF]/20"
                                                >
                                            @endif
                                            <button
                                                type="submit"
                                                class="inline-flex h-10 w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#006AD1] sm:w-auto"
                                            >
                                                <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                                </svg>
                                                <span>Hadir Sekarang</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Tabel Data Riwayat & Daftar Sesi Presensi (gaya shadcn/ui Data Table) --}}
        <section aria-labelledby="judul-riwayat-sesi" class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
            <div class="flex flex-col justify-between gap-3 border-b border-[var(--line)] p-4 sm:flex-row sm:items-center sm:px-5">
                <div>
                    <h2 id="judul-riwayat-sesi" class="text-base font-bold text-[var(--ink)]">Daftar Sesi Presensi</h2>
                    <p class="text-xs text-[var(--ink-muted)]">Log seluruh sesi kehadiran beserta ringkasan peserta hadir.</p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    {{-- Segmented Tabs --}}
                    <div role="tablist" aria-label="Filter status sesi" class="inline-flex rounded-lg border border-[var(--line)] bg-[var(--bg)] p-0.5 text-xs">
                        <button
                            type="button"
                            @click="tabRiwayat = 'semua'"
                            :class="tabRiwayat === 'semua' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                            class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                        >
                            Semua ({{ $daftarSesi->count() }})
                        </button>
                        <button
                            type="button"
                            @click="tabRiwayat = 'dibuka'"
                            :class="tabRiwayat === 'dibuka' ? 'bg-white font-semibold text-emerald-700 shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                            class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                        >
                            Dibuka ({{ $jumlahSesiAktif }})
                        </button>
                        <button
                            type="button"
                            @click="tabRiwayat = 'ditutup'"
                            :class="tabRiwayat === 'ditutup' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                            class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                        >
                            Selesai ({{ $jumlahSesiSelesai }})
                        </button>
                    </div>

                    <div class="relative">
                        <input
                            type="search"
                            x-model="cariSesi"
                            placeholder="Cari sesi atau lokasi..."
                            aria-label="Cari sesi presensi"
                            class="h-8 w-full rounded-lg border border-[var(--line)] bg-white px-3 text-xs text-[var(--ink)] placeholder:text-[var(--ink-muted)] focus:border-[#0082FF] focus:outline-none focus:ring-2 focus:ring-[#0082FF]/20 sm:w-48"
                        >
                    </div>
                </div>
            </div>

            @if ($daftarSesi->isEmpty())
                <div class="px-4 py-12 text-center">
                    <p class="text-sm font-semibold text-[var(--ink)]">Belum ada sesi presensi yang tercatat</p>
                    <p class="mt-1 text-xs text-[var(--ink-muted)]">Riwayat sesi akan muncul di sini setelah sesi pertama dibuka.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] border-collapse text-left text-xs">
                        <thead>
                            <tr class="border-b border-[var(--line)] bg-[var(--bg)]/70 text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">
                                <th class="px-5 py-3">Sesi &amp; Cakupan</th>
                                <th class="px-3 py-3">Jadwal &amp; Lokasi</th>
                                <th class="px-3 py-3">Kehadiran</th>
                                @if ($wajibAbsen)
                                    <th class="px-3 py-3">Status Saya</th>
                                @endif
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)]">
                            @foreach ($daftarSesi as $sesi)
                                @php
                                    $catatan = $absensiSayaBySesi->get($sesi->id);
                                    $terbuka = $sesi->sedangBerlangsung();
                                    $divisiSesi = $sesi->divisiEfektif();
                                    $lokasiSesi = $sesi->lokasiTampil();
                                    $teksPencarian = mb_strtolower($sesi->judulTampil().' '.$sesi->judul_sesi.' '.($lokasiSesi ?? '').' '.($divisiSesi?->nama ?? 'global'));
                                @endphp
                                <tr
                                    data-status="{{ $terbuka ? 'dibuka' : 'ditutup' }}"
                                    data-search="{{ $teksPencarian }}"
                                    x-show="(tabRiwayat === 'semua' || tabRiwayat === $el.dataset.status) && (cariSesi.trim() === '' || $el.dataset.search.includes(cariSesi.trim().toLowerCase()))"
                                    class="transition-colors hover:bg-[var(--bg)]/60"
                                >
                                    <td class="px-5 py-3.5 align-middle">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span @class([
                                                'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[10px] font-bold',
                                                'border-emerald-200 bg-emerald-50 text-emerald-800' => $terbuka,
                                                'border-slate-200 bg-slate-100 text-slate-600' => ! $terbuka,
                                            ])>
                                                <span @class([
                                                    'h-1.5 w-1.5 rounded-full',
                                                    'bg-emerald-600' => $terbuka,
                                                    'bg-slate-400' => ! $terbuka,
                                                ])></span>
                                                {{ $terbuka ? 'Dibuka' : 'Ditutup' }}
                                            </span>
                                            <span class="rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2 py-0.5 text-[10px] font-semibold text-[#0060BF]">
                                                {{ $divisiSesi ? 'Divisi '.$divisiSesi->nama : 'Global' }}
                                            </span>
                                            @if ($sesi->kode_token && $bisaKelola)
                                                <span class="font-mono-num rounded-md border border-[#FF6600]/25 bg-[#FFF1E6] px-2 py-0.5 text-[10px] font-bold text-[#C2410C]">
                                                    Token: {{ $sesi->kode_token }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-1.5 text-sm font-bold text-[var(--ink)]">
                                            {{ $sesi->judulTampil() }}
                                        </p>
                                        @if ($sesi->agenda !== null)
                                            <p class="text-[11px] text-[var(--ink-muted)]">{{ $sesi->judul_sesi }}</p>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3.5 align-middle">
                                        <p class="font-mono-num font-semibold text-[var(--ink)]">
                                            {{ $sesi->waktu_buka?->format('d M Y') }}
                                        </p>
                                        <p class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                            {{ $sesi->waktu_buka?->format('H:i') }} &ndash; {{ $sesi->waktu_tutup?->format('H:i') }} WIB
                                        </p>
                                        @if ($lokasiSesi)
                                            <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">{{ $lokasiSesi }}</p>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3.5 align-middle">
                                        <span class="font-mono-num inline-flex items-center rounded-md border border-[var(--line)] bg-[var(--bg)] px-2.5 py-1 text-xs font-bold text-[var(--ink)]">
                                            {{ $sesi->hadir_count }} hadir
                                        </span>
                                    </td>

                                    @if ($wajibAbsen)
                                        <td class="px-3 py-3.5 align-middle">
                                            @if ($catatan)
                                                <span @class([
                                                    'inline-flex items-center rounded-md border px-2.5 py-1 text-[11px] font-bold uppercase',
                                                    'border-emerald-200 bg-emerald-50 text-emerald-800' => $catatan->status === 'hadir',
                                                    'border-[#0082FF]/25 bg-[#E6F2FF] text-[#0060BF]' => in_array($catatan->status, ['izin', 'sakit'], true),
                                                    'border-rose-200 bg-rose-50 text-rose-800' => $catatan->status === 'alfa',
                                                ])>
                                                    {{ strtoupper($catatan->status) }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-md border border-[#FF6600]/25 bg-[#FFF1E6] px-2.5 py-1 text-[11px] font-semibold text-[#C2410C]">
                                                    Belum Absen
                                                </span>
                                            @endif
                                        </td>
                                    @endif

                                    <td class="px-5 py-3.5 text-right align-middle">
                                        @if ($bisaLihatRekap)
                                            <a
                                                href="{{ route('absensi.sesi.show', $sesi) }}"
                                                class="inline-flex h-8 items-center gap-1 whitespace-nowrap rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                                            >
                                                <span>Detail &amp; Rekap</span>
                                                <span aria-hidden="true">&rarr;</span>
                                            </a>
                                        @else
                                            <span class="text-[11px] text-[var(--ink-muted)]">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Dialog Modal: Buka Sesi Presensi Baru & Validasi Wi-Fi Kampus (Khusus Ketua & Sekretaris BHP) --}}
        @if ($bisaKelola)
            {{-- Modal Buka Sesi Presensi Baru --}}
            <div
                x-show="modalSesi"
                x-cloak
                x-transition.opacity
                @click.self="modalSesi = false"
                role="dialog"
                aria-modal="true"
                aria-labelledby="judul-dialog-sesi"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-xs"
            >
                <div class="max-h-[92dvh] w-full max-w-xl overflow-y-auto rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] px-5 py-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent-text)]">Pengelolaan Presensi</p>
                            <h2 id="judul-dialog-sesi" class="mt-0.5 text-base font-bold text-[var(--ink)]">Buka Sesi Presensi Baru</h2>
                            <p class="text-xs text-[var(--ink-muted)]">Buat sesi presensi cepat mandiri atau hubungkan ke agenda terjadwal.</p>
                        </div>
                        <button
                            type="button"
                            @click="modalSesi = false"
                            aria-label="Tutup dialog buka sesi"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('absensi.sesi.store') }}" class="space-y-4 p-5">
                        @csrf
                        <input type="hidden" name="mode_sesi" :value="modeSesi">

                        <div class="inline-flex rounded-lg border border-[var(--line)] bg-[var(--bg)] p-1">
                            <button
                                type="button"
                                @click="modeSesi = 'mandiri'"
                                :class="modeSesi === 'mandiri' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                                class="cursor-pointer rounded-md px-3 py-1.5 text-xs transition-colors"
                            >
                                Sesi Mandiri
                            </button>
                            @if ($daftarAgenda->isNotEmpty())
                                <button
                                    type="button"
                                    @click="modeSesi = 'agenda'"
                                    :class="modeSesi === 'agenda' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                                    class="cursor-pointer rounded-md px-3 py-1.5 text-xs transition-colors"
                                >
                                    Kaitkan ke Agenda
                                </button>
                            @endif
                        </div>

                        <div x-show="modeSesi === 'mandiri'" class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="divisi_id" class="field-label">Cakupan Peserta</label>
                                <select id="divisi_id" name="divisi_id" class="field-input">
                                    <option value="">Seluruh Anggota</option>
                                    @foreach ($daftarDivisi as $divisi)
                                        <option value="{{ $divisi->id }}" @selected((int) old('divisi_id') === $divisi->id)>
                                            Khusus Divisi {{ $divisi->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="lokasi" class="field-label">Lokasi (Opsional)</label>
                                <input
                                    id="lokasi"
                                    name="lokasi"
                                    type="text"
                                    maxlength="200"
                                    value="{{ old('lokasi') }}"
                                    placeholder="Ruang Sekretariat / Lab TI"
                                    class="field-input"
                                >
                            </div>
                        </div>

                        @if ($daftarAgenda->isNotEmpty())
                            <div x-show="modeSesi === 'agenda'" x-cloak class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="agenda_id" class="field-label mb-0">Pilih Agenda Terdaftar</label>
                                    <a href="{{ route('agenda.index') }}" class="text-xs font-semibold text-[var(--accent-text)] no-underline hover:underline">
                                        Kelola Agenda &rarr;
                                    </a>
                                </div>
                                <select id="agenda_id" name="agenda_id" class="field-input">
                                    @foreach ($daftarAgenda as $agendaItem)
                                        <option
                                            value="{{ $agendaItem->id }}"
                                            @selected((int) old('agenda_id', $prefillAgendaId ?? 0) === $agendaItem->id)
                                        >
                                            {{ $agendaItem->judul }} ({{ $agendaItem->waktu_mulai?->format('d M Y') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="judul_sesi" class="field-label">Nama Sesi Presensi</label>
                                <input
                                    id="judul_sesi"
                                    name="judul_sesi"
                                    type="text"
                                    required
                                    value="{{ old('judul_sesi', 'Sesi Kehadiran Utama') }}"
                                    class="field-input"
                                >
                            </div>
                            <div>
                                <label for="kode_token" class="field-label">Kode Token (Opsional)</label>
                                <input
                                    id="kode_token"
                                    name="kode_token"
                                    type="text"
                                    maxlength="20"
                                    value="{{ old('kode_token') }}"
                                    placeholder="Kosongkan jika 1-klik"
                                    class="field-input font-mono-num uppercase placeholder:normal-case"
                                >
                            </div>
                            <div>
                                <label for="waktu_buka" class="field-label">Waktu Buka</label>
                                <input
                                    id="waktu_buka"
                                    name="waktu_buka"
                                    type="datetime-local"
                                    required
                                    value="{{ old('waktu_buka', now()->format('Y-m-d\TH:i')) }}"
                                    class="field-input font-mono-num"
                                >
                            </div>
                            <div>
                                <label for="waktu_tutup" class="field-label">Waktu Tutup</label>
                                <input
                                    id="waktu_tutup"
                                    name="waktu_tutup"
                                    type="datetime-local"
                                    required
                                    value="{{ old('waktu_tutup', now()->addHours(2)->format('Y-m-d\TH:i')) }}"
                                    class="field-input font-mono-num"
                                >
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 p-3 text-xs font-medium text-[var(--ink)]">
                            <input
                                type="checkbox"
                                name="wajib_wifi_kampus"
                                value="1"
                                @checked(old('wajib_wifi_kampus'))
                                class="h-4 w-4 rounded border-[var(--line)] accent-[#0082FF]"
                            >
                            <span>Wajibkan jaringan Wi-Fi kampus khusus pada sesi ini</span>
                        </label>

                        <div class="flex items-center justify-end gap-2 border-t border-[var(--line)] pt-4">
                            <button
                                type="button"
                                @click="modalSesi = false"
                                class="inline-flex h-10 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#0082FF] px-5 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#006AD1]"
                            >
                                Buka Sesi Sekarang
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Pengaturan Validasi Wi-Fi Kampus --}}
            <div
                x-show="modalWifi"
                x-cloak
                x-transition.opacity
                @click.self="modalWifi = false"
                role="dialog"
                aria-modal="true"
                aria-labelledby="judul-dialog-wifi"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-xs"
            >
                <div class="max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                    <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] px-5 py-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">Keamanan Jaringan</p>
                            <h2 id="judul-dialog-wifi" class="mt-0.5 text-base font-bold text-[var(--ink)]">Validasi Wi-Fi Kampus</h2>
                            <p class="text-xs text-[var(--ink-muted)]">Batasi pengisian presensi mandiri hanya dari rentang IP/CIDR kampus.</p>
                        </div>
                        <button
                            type="button"
                            @click="modalWifi = false"
                            aria-label="Tutup dialog pengaturan Wi-Fi"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('absensi.wifi.update') }}" class="space-y-4 p-5">
                        @csrf
                        @method('PATCH')

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 p-3 text-xs font-semibold text-[var(--ink)]">
                            <input
                                type="checkbox"
                                name="wajib_wifi"
                                value="1"
                                @checked($wifiGlobalAktif)
                                class="h-4 w-4 rounded border-[var(--line)] accent-[#FF6600]"
                            >
                            <span>Wajib Wi-Fi Kampus untuk semua sesi presensi</span>
                        </label>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="daftar_cidr" class="field-label mb-0">Daftar IP / Subnet CIDR Wi-Fi Kampus</label>
                                @if ($cidrSaatIni !== null)
                                    <button
                                        type="button"
                                        @click="tambahIpSaatIni(@js($cidrSaatIni))"
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-md border border-[#FF6600]/30 bg-[#FFF1E6] px-2.5 py-1 text-[11px] font-semibold text-[#C2410C] transition-colors hover:bg-[#FF6600] hover:text-white"
                                    >
                                        + Masukkan IP Saat Ini ({{ $ipSaatIni }})
                                    </button>
                                @endif
                            </div>

                            <textarea
                                id="daftar_cidr"
                                name="daftar_cidr"
                                x-ref="textareaCidr"
                                rows="3"
                                placeholder="Contoh: 103.18.24.0/24, 10.10.0.0/16"
                                class="field-textarea font-mono-num mt-1.5"
                            >{{ old('daftar_cidr', $daftarCidrWifi) }}</textarea>

                            @error('daftar_cidr')
                                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror

                            <p class="mt-1.5 text-[11px] leading-relaxed text-[var(--ink-muted)]">
                                IP koneksi Anda saat ini: <span class="font-mono-num font-semibold text-[var(--ink)]">{{ $ipSaatIni ?? '-' }}</span> ({{ $cidrSaatIni ?? '-' }}). Biarkan sakelar nonaktif saat pengembangan lokal kecuali menguji IP lokal.
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-[var(--line)] pt-4">
                            <button
                                type="button"
                                @click="modalWifi = false"
                                class="inline-flex h-10 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#FF6600] px-5 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#E05A00]"
                            >
                                Simpan Pengaturan Wi-Fi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
