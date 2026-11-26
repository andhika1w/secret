@extends('layouts.app')

@section('title', 'Presensi & Agenda')

@section('content')
    <div class="space-y-6">
        {{-- Header Pusat Presensi --}}
        <section class="relative overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_14px_36px_-18px_rgba(0,130,255,0.2)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center sm:p-7">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-bold tracking-wide text-[#0060BF]">
                            PUSAT PRESENSI KEGIATAN
                        </span>
                        @if ($wajibAbsen)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#FF6600]/10 px-3 py-1 text-xs font-semibold text-[#C2410C]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                                Wajib Mengisi Presensi ({{ $user->labelJabatan() }})
                            </span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                Mode Superadmin &middot; Dibebaskan dari Presensi
                            </span>
                        @endif
                    </div>

                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-[var(--ink)] sm:text-3xl">
                        Presensi &amp; Sesi Kehadiran
                    </h1>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">
                        Seluruh pengurus (Ketua, BHP, Ketua Divisi) dan Anggota wajib mengisi presensi kegiatan aktif, kecuali Superadmin (Pembimbing Biro &amp; Kaprodi).
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2 self-start sm:self-center">
                    <span @class([
                        'inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold',
                        'border-[#FF6600]/30 bg-[#FFF7F0] text-[#C2410C]' => $wifiGlobalAktif,
                        'border-[var(--line)] bg-[var(--bg)] text-[var(--ink-muted)]' => ! $wifiGlobalAktif,
                    ])>
                        <span @class([
                            'h-2 w-2 rounded-full',
                            'bg-[#FF6600]' => $wifiGlobalAktif,
                            'bg-slate-400' => ! $wifiGlobalAktif,
                        ])></span>
                        Wi-Fi Kampus: {{ $wifiGlobalAktif ? 'Aktif' : 'Nonaktif (Dev)' }}
                    </span>
                </div>
            </div>
        </section>

        {{-- Sesi Aktif untuk Pengisian Mandiri (Semua peran kecuali Superadmin) --}}
        @if ($wajibAbsen)
            <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                    <div>
                        <h2 class="text-base font-bold text-[var(--ink)]">Sesi Sedang Dibuka Sekarang</h2>
                        <p class="text-xs text-[var(--ink-muted)]">Tekan tombol hadir sebelum batas waktu sesi berakhir.</p>
                    </div>
                    <span class="font-mono-num rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-xs font-semibold text-[#0060BF]">
                        {{ $sesiSedangDibuka->count() }} aktif
                    </span>
                </div>

                @if ($sesiSedangDibuka->isEmpty())
                    <p class="py-8 text-center text-sm text-[var(--ink-muted)]">
                        Tidak ada sesi presensi yang sedang dibuka pada jam ini.
                    </p>
                @else
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        @foreach ($sesiSedangDibuka as $sesiAktif)
                            @php
                                $catatanSaya = $absensiSayaBySesi->get($sesiAktif->id);
                            @endphp
                            <div class="flex flex-col justify-between gap-4 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-5">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="rounded-md bg-[#0082FF]/10 px-2.5 py-0.5 text-[11px] font-bold text-[#0060BF]">
                                            {{ $sesiAktif->agenda->divisi ? 'Divisi '.$sesiAktif->agenda->divisi->nama : 'Seluruh Organisasi' }}
                                        </span>
                                        <span class="font-mono-num text-xs text-[var(--ink-muted)]">
                                            {{ $sesiAktif->waktu_buka?->format('H:i') }} &ndash; {{ $sesiAktif->waktu_tutup?->format('H:i') }} WIB
                                        </span>
                                    </div>
                                    <h3 class="mt-2 text-base font-bold text-[var(--ink)]">{{ $sesiAktif->agenda->judul }}</h3>
                                    <p class="text-xs font-medium text-[var(--ink-muted)]">
                                        {{ $sesiAktif->judul_sesi }} &middot; Lokasi: {{ $sesiAktif->agenda->lokasi }}
                                    </p>
                                </div>

                                @if ($catatanSaya)
                                    <div class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800">
                                        <span>Sudah Tercatat: {{ strtoupper($catatanSaya->status) }}</span>
                                        <span class="font-mono-num">{{ $catatanSaya->waktu_absen?->format('H:i:s') }}</span>
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('absensi.hadir', $sesiAktif) }}" class="flex flex-col gap-2.5 sm:flex-row">
                                        @csrf
                                        @if ($sesiAktif->kode_token)
                                            <input
                                                type="text"
                                                name="kode_token"
                                                required
                                                maxlength="20"
                                                placeholder="Kode token sesi"
                                                aria-label="Kode token sesi"
                                                class="font-mono-num h-11 flex-1 rounded-xl border border-[var(--line)] bg-white px-3.5 text-sm uppercase placeholder:normal-case focus:border-[#0082FF] focus:ring-2 focus:ring-[#0082FF]/20 focus:outline-none"
                                            >
                                        @endif
                                        <button
                                            type="submit"
                                            class="inline-flex h-11 cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#0082FF] px-5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#006AD1]"
                                        >
                                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                            </svg>
                                            <span>Hadir Sekarang</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Panel Pengelolaan Sesi & Wi-Fi Kampus (Khusus Ketua & Sekretaris BHP) --}}
        @if ($bisaKelola)
            <section class="grid gap-6 lg:grid-cols-12">
                <details class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm lg:col-span-7" @if ($errors->hasAny(['judul_agenda', 'lokasi_agenda', 'agenda_id', 'judul_sesi', 'waktu_buka', 'waktu_tutup'])) open @endif>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-[var(--ink)]">+ Buka Sesi Presensi Baru</h2>
                            <p class="text-xs text-[var(--ink-muted)]">Buat sesi pada agenda baru atau agenda yang sudah ada.</p>
                        </div>
                        <span class="rounded-lg bg-[#0082FF]/10 px-3 py-1 text-xs font-semibold text-[#0060BF]">Form Sesi</span>
                    </summary>

                    <form method="POST" action="{{ route('absensi.sesi.store') }}" class="mt-5 space-y-4 border-t border-[var(--line)] pt-5">
                        @csrf
                        <input type="hidden" name="mode_agenda" id="mode_agenda" value="{{ old('mode_agenda', 'baru') }}">

                        <div class="flex gap-2">
                            <button
                                type="button"
                                data-mode="baru"
                                class="tab-mode cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold"
                            >
                                Buat Agenda Sekaligus
                            </button>
                            @if ($daftarAgenda->isNotEmpty())
                                <button
                                    type="button"
                                    data-mode="pilih"
                                    class="tab-mode cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold"
                                >
                                    Pilih Agenda Terdaftar
                                </button>
                            @endif
                        </div>

                        <div id="panel-agenda-baru" class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="judul_agenda" class="block text-xs font-semibold text-[var(--ink)]">Judul Kegiatan / Agenda</label>
                                <input
                                    id="judul_agenda"
                                    name="judul_agenda"
                                    type="text"
                                    value="{{ old('judul_agenda') }}"
                                    placeholder="Contoh: Rapat Evaluasi Bulanan Biro TI"
                                    class="mt-1 block h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 px-3.5 text-sm focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="lokasi_agenda" class="block text-xs font-semibold text-[var(--ink)]">Lokasi</label>
                                <input
                                    id="lokasi_agenda"
                                    name="lokasi_agenda"
                                    type="text"
                                    value="{{ old('lokasi_agenda') }}"
                                    placeholder="Ruang Sekretariat / Lab TI"
                                    class="mt-1 block h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 px-3.5 text-sm focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="divisi_id" class="block text-xs font-semibold text-[var(--ink)]">Cakupan Peserta</label>
                                <select
                                    id="divisi_id"
                                    name="divisi_id"
                                    class="mt-1 block h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 px-3 text-sm focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                >
                                    <option value="">Seluruh Organisasi (Kecuali Superadmin)</option>
                                    @foreach ($daftarDivisi as $divisi)
                                        <option value="{{ $divisi->id }}" @selected((int) old('divisi_id') === $divisi->id)>
                                            Khusus Divisi {{ $divisi->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if ($daftarAgenda->isNotEmpty())
                            <div id="panel-agenda-pilih" class="hidden">
                                <label for="agenda_id" class="block text-xs font-semibold text-[var(--ink)]">Pilih Agenda</label>
                                <select
                                    id="agenda_id"
                                    name="agenda_id"
                                    class="mt-1 block h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 px-3 text-sm focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                >
                                    @foreach ($daftarAgenda as $agendaItem)
                                        <option value="{{ $agendaItem->id }}" @selected((int) old('agenda_id') === $agendaItem->id)>
                                            {{ $agendaItem->judul }} ({{ $agendaItem->waktu_mulai?->format('d M Y') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="judul_sesi" class="block text-xs font-semibold text-[var(--ink)]">Nama Sesi Presensi</label>
                                <input
                                    id="judul_sesi"
                                    name="judul_sesi"
                                    type="text"
                                    required
                                    value="{{ old('judul_sesi', 'Sesi Kehadiran Utama') }}"
                                    class="mt-1 block h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 px-3.5 text-sm focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="kode_token" class="block text-xs font-semibold text-[var(--ink)]">Kode Token (Opsional)</label>
                                <input
                                    id="kode_token"
                                    name="kode_token"
                                    type="text"
                                    maxlength="20"
                                    value="{{ old('kode_token') }}"
                                    placeholder="Kosongkan jika 1-klik"
                                    class="font-mono-num mt-1 block h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 px-3.5 text-sm uppercase placeholder:normal-case focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="waktu_buka" class="block text-xs font-semibold text-[var(--ink)]">Waktu Buka</label>
                                <input
                                    id="waktu_buka"
                                    name="waktu_buka"
                                    type="datetime-local"
                                    required
                                    value="{{ old('waktu_buka', now()->format('Y-m-d\TH:i')) }}"
                                    class="font-mono-num mt-1 block h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 px-3.5 text-sm focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                >
                            </div>
                            <div>
                                <label for="waktu_tutup" class="block text-xs font-semibold text-[var(--ink)]">Waktu Tutup</label>
                                <input
                                    id="waktu_tutup"
                                    name="waktu_tutup"
                                    type="datetime-local"
                                    required
                                    value="{{ old('waktu_tutup', now()->addHours(2)->format('Y-m-d\TH:i')) }}"
                                    class="font-mono-num mt-1 block h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 px-3.5 text-sm focus:border-[#0082FF] focus:bg-white focus:outline-none"
                                >
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--ink-muted)]">
                            <input
                                type="checkbox"
                                name="wajib_wifi_kampus"
                                value="1"
                                @checked(old('wajib_wifi_kampus'))
                                class="h-4 w-4 rounded border-[var(--line)] accent-[#0082FF]"
                            >
                            <span>Wajibkan jaringan Wi-Fi kampus khusus pada sesi ini</span>
                        </label>

                        <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                            Buka Sesi Sekarang
                        </button>
                    </form>
                </details>

                <details class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm lg:col-span-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-[var(--ink)]">Validasi Wi-Fi Kampus</h2>
                            <p class="text-xs text-[var(--ink-muted)]">Sakelar global &amp; daftar subnet CIDR kampus.</p>
                        </div>
                        <span class="rounded-lg bg-[#FF6600]/10 px-3 py-1 text-xs font-semibold text-[#C2410C]">Konfigurasi</span>
                    </summary>

                    <form method="POST" action="{{ route('absensi.wifi.update') }}" class="mt-5 space-y-4 border-t border-[var(--line)] pt-5">
                        @csrf
                        @method('PATCH')

                        <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-[var(--ink)]">
                            <input
                                type="checkbox"
                                name="wajib_wifi"
                                value="1"
                                @checked($wifiGlobalAktif)
                                class="h-4 w-4 rounded border-[var(--line)] accent-[#FF6600]"
                            >
                            <span>Aktifkan Wajib Wi-Fi Kampus untuk semua sesi</span>
                        </label>

                        <div>
                            <label for="daftar_cidr" class="block text-xs font-semibold text-[var(--ink)]">
                                Daftar IP / Subnet CIDR Wi-Fi Kampus
                            </label>
                            <textarea
                                id="daftar_cidr"
                                name="daftar_cidr"
                                rows="3"
                                placeholder="Contoh: 103.18.24.0/24, 10.10.0.0/16"
                                class="font-mono-num mt-1.5 block w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 p-3 text-xs focus:border-[#0082FF] focus:bg-white focus:outline-none"
                            >{{ old('daftar_cidr', $daftarCidrWifi) }}</textarea>
                            <p class="mt-1 text-[11px] text-[var(--ink-muted)]">
                                Biarkan sakelar nonaktif selama masa pengembangan lokal.
                            </p>
                        </div>

                        <button type="submit" class="h-10 cursor-pointer rounded-xl bg-[#FF6600] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#E05A00]">
                            Simpan Pengaturan Wi-Fi
                        </button>
                    </form>
                </details>
            </section>
        @endif

        {{-- Riwayat & Daftar Sesi Presensi --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                <div>
                    <h2 class="text-base font-bold text-[var(--ink)]">Daftar Sesi Presensi</h2>
                    <p class="text-xs text-[var(--ink-muted)]">Riwayat sesi kegiatan beserta status kehadiran Anda.</p>
                </div>
            </div>

            @if ($daftarSesi->isEmpty())
                <p class="py-8 text-center text-sm text-[var(--ink-muted)]">
                    Belum ada sesi presensi yang tercatat.
                </p>
            @else
                <div class="mt-4 divide-y divide-[var(--line)]">
                    @foreach ($daftarSesi as $sesi)
                        @php
                            $catatan = $absensiSayaBySesi->get($sesi->id);
                            $terbuka = $sesi->sedangBerlangsung();
                        @endphp
                        <div class="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span @class([
                                        'rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                        'bg-emerald-100 text-emerald-800' => $terbuka,
                                        'bg-slate-100 text-slate-600' => ! $terbuka,
                                    ])>
                                        {{ $terbuka ? 'Dibuka' : 'Ditutup' }}
                                    </span>
                                    <span class="rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-semibold text-[#0060BF]">
                                        {{ $sesi->agenda->divisi ? 'Divisi '.$sesi->agenda->divisi->nama : 'Global' }}
                                    </span>
                                    @if ($sesi->kode_token && $bisaKelola)
                                        <span class="font-mono-num rounded-md bg-[#FF6600]/10 px-2 py-0.5 text-[11px] font-semibold text-[#C2410C]">
                                            Token: {{ $sesi->kode_token }}
                                        </span>
                                    @endif
                                </div>

                                <p class="text-sm font-bold text-[var(--ink)]">
                                    {{ $sesi->agenda->judul }} &mdash; <span class="font-medium text-[var(--ink-muted)]">{{ $sesi->judul_sesi }}</span>
                                </p>
                                <p class="font-mono-num text-xs text-[var(--ink-muted)]">
                                    {{ $sesi->waktu_buka?->format('d M Y, H:i') }} &ndash; {{ $sesi->waktu_tutup?->format('H:i') }} WIB
                                    &middot; {{ $sesi->hadir_count }} hadir
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5">
                                @if ($wajibAbsen)
                                    @if ($catatan)
                                        <span class="rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800">
                                            Status Anda: {{ strtoupper($catatan->status) }}
                                        </span>
                                    @else
                                        <span class="rounded-xl bg-[#FF6600]/10 px-3 py-1.5 text-xs font-semibold text-[#C2410C]">
                                            Belum Presensi
                                        </span>
                                    @endif
                                @endif

                                @if ($bisaLihatRekap)
                                    <a
                                        href="{{ route('absensi.sesi.show', $sesi) }}"
                                        class="inline-flex h-9 items-center rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                                    >
                                        Detail &amp; Rekap
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @if ($bisaKelola)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modeInput = document.getElementById('mode_agenda');
                const panelBaru = document.getElementById('panel-agenda-baru');
                const panelPilih = document.getElementById('panel-agenda-pilih');
                const tabs = document.querySelectorAll('.tab-mode');

                function syncMode(mode) {
                    if (!modeInput) {
                        return;
                    }
                    modeInput.value = mode;
                    panelBaru?.classList.toggle('hidden', mode !== 'baru');
                    panelPilih?.classList.toggle('hidden', mode !== 'pilih');
                    tabs.forEach(function (btn) {
                        const active = btn.getAttribute('data-mode') === mode;
                        btn.className = active
                            ? 'tab-mode cursor-pointer rounded-lg bg-[#0082FF] px-3 py-1.5 text-xs font-semibold text-white'
                            : 'tab-mode cursor-pointer rounded-lg bg-[var(--surface-muted)] px-3 py-1.5 text-xs font-semibold text-[var(--ink-muted)]';
                    });
                }

                tabs.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        syncMode(btn.getAttribute('data-mode') || 'baru');
                    });
                });

                syncMode(modeInput?.value || 'baru');
            });
        </script>
    @endif
@endsection
