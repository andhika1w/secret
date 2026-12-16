@extends('layouts.app')

@section('title', 'Presensi')

@section('content')
    <div class="space-y-5 sm:space-y-6">
        {{-- Header Ringkas Pusat Presensi --}}
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_12px_32px_-20px_rgba(0,130,255,0.22)]">
            <div class="h-1 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>

            <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">
                            Pusat Presensi
                        </span>
                        <span class="text-[var(--line)]">&bull;</span>
                        @if ($wajibAbsen)
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#C2410C]">
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#FF6600]"></span>
                                Wajib Absen ({{ $user->labelJabatan() }})
                            </span>
                        @else
                            <span class="text-xs font-semibold text-[var(--ink-muted)]">
                                Mode Superadmin (Bebas Absen)
                            </span>
                        @endif
                    </div>

                    <h1 class="mt-1 text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Presensi &amp; Sesi Kehadiran
                    </h1>
                    <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        Diisi oleh seluruh pengurus dan anggota aktif kecuali Superadmin. Pengelolaan jadwal kegiatan kini tersedia di halaman
                        <a href="{{ route('agenda.index') }}" class="font-semibold text-[#0060BF] no-underline hover:underline">Agenda</a>.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a
                        href="{{ route('agenda.index') }}"
                        class="inline-flex h-9 items-center rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                    >
                        Buka Agenda &rarr;
                    </a>

                    <span @class([
                        'inline-flex items-center gap-1.5 whitespace-nowrap rounded-xl border px-3 py-1.5 text-xs font-semibold',
                        'border-[#FF6600]/30 bg-[#FFF7F0] text-[#C2410C]' => $wifiGlobalAktif,
                        'border-[var(--line)] bg-[var(--bg)] text-[var(--ink-muted)]' => ! $wifiGlobalAktif,
                    ])>
                        <span @class([
                            'h-2 w-2 shrink-0 rounded-full',
                            'bg-[#FF6600]' => $wifiGlobalAktif,
                            'bg-slate-400' => ! $wifiGlobalAktif,
                        ])></span>
                        Wi-Fi Kampus: {{ $wifiGlobalAktif ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
            </div>
        </section>

        {{-- Sesi Aktif untuk Pengisian Mandiri (Semua peran kecuali Superadmin) --}}
        @if ($wajibAbsen)
            <section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
                <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] pb-4">
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-[var(--ink)]">Sesi Sedang Dibuka</h2>
                        <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                            Isi kehadiran sebelum batas waktu sesi berakhir.
                        </p>
                    </div>
                    <span @class([
                        'font-mono-num shrink-0 whitespace-nowrap rounded-lg px-2.5 py-1 text-xs font-bold',
                        'bg-[#FF6600]/12 text-[#C2410C]' => $sesiSedangDibuka->isNotEmpty(),
                        'bg-[#0082FF]/10 text-[#0060BF]' => $sesiSedangDibuka->isEmpty(),
                    ])>
                        {{ $sesiSedangDibuka->count() }} aktif
                    </span>
                </div>

                @if ($sesiSedangDibuka->isEmpty())
                    <div class="flex flex-col items-center justify-center py-8 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#0082FF]/8 text-[#0082FF]">
                            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                        <p class="mt-3 text-sm font-semibold text-[var(--ink)]">Belum ada sesi dibuka saat ini</p>
                        <p class="mt-1 max-w-sm text-xs text-[var(--ink-muted)]">
                            {{ $bisaKelola ? 'Buka sesi baru melalui panel pengelolaan di bawah untuk memulai presensi.' : 'Sesi presensi akan muncul otomatis saat Ketua atau Sekretaris membukanya.' }}
                        </p>
                    </div>
                @else
                    <div class="mt-4 grid gap-4 md:grid-cols-2">
                        @foreach ($sesiSedangDibuka as $sesiAktif)
                            @php
                                $catatanSaya = $absensiSayaBySesi->get($sesiAktif->id);
                                $divisiAktif = $sesiAktif->divisiEfektif();
                                $lokasiAktif = $sesiAktif->lokasiTampil();
                            @endphp
                            <article class="flex flex-col justify-between gap-4 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-4 sm:p-5">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                                            <span class="truncate rounded-md bg-[#0082FF]/10 px-2.5 py-0.5 text-[11px] font-bold text-[#0060BF]">
                                                {{ $divisiAktif ? 'Divisi '.$divisiAktif->nama : 'Seluruh Anggota' }}
                                            </span>
                                            @if ($sesiAktif->agenda !== null)
                                                <span class="rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-[var(--ink-muted)]">
                                                    Agenda Terkait
                                                </span>
                                            @endif
                                        </div>
                                        <span class="font-mono-num shrink-0 whitespace-nowrap text-xs font-medium text-[var(--ink-muted)]">
                                            {{ $sesiAktif->waktu_buka?->format('H:i') }}&ndash;{{ $sesiAktif->waktu_tutup?->format('H:i') }} WIB
                                        </span>
                                    </div>
                                    <h3 class="text-base font-bold leading-snug text-[var(--ink)]">{{ $sesiAktif->judulTampil() }}</h3>
                                    <p class="text-xs text-[var(--ink-muted)]">
                                        {{ $sesiAktif->judul_sesi }}
                                        @if ($lokasiAktif)
                                            &middot; {{ $lokasiAktif }}
                                        @endif
                                    </p>
                                </div>

                                @if ($catatanSaya)
                                    <div class="flex items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-800">
                                        <span class="inline-flex items-center gap-1.5">
                                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                            </svg>
                                            Tercatat: {{ strtoupper($catatanSaya->status) }}
                                        </span>
                                        <span class="font-mono-num shrink-0">{{ $catatanSaya->waktu_absen?->format('H:i:s') }}</span>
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
                                                placeholder="Masukkan kode token"
                                                aria-label="Kode token sesi"
                                                class="field-input font-mono-num mt-0 flex-1 bg-white uppercase placeholder:normal-case"
                                            >
                                        @endif
                                        <button
                                            type="submit"
                                            class="btn-primary inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 px-5 text-sm font-semibold shadow-sm sm:w-auto"
                                        >
                                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                            </svg>
                                            <span>Hadir Sekarang</span>
                                        </button>
                                    </form>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Panel Pengelolaan Sesi & Wi-Fi Kampus (Khusus Ketua & Sekretaris BHP) --}}
        @if ($bisaKelola)
            @php
                $adaPrefillAgenda = $prefillAgendaId !== null && $daftarAgenda->contains('id', $prefillAgendaId);
                $modeSesiAwal = old('mode_sesi', $adaPrefillAgenda ? 'agenda' : 'mandiri');
                $panelSesiTerbuka = $adaPrefillAgenda || $errors->hasAny(['agenda_id', 'judul_sesi', 'lokasi', 'waktu_buka', 'waktu_tutup']);
            @endphp
            <section class="grid gap-5 lg:grid-cols-12">
                <details
                    class="group rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6 lg:col-span-7"
                    @if ($panelSesiTerbuka) open @endif
                >
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0082FF] text-white shadow-sm">
                                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-bold text-[var(--ink)] sm:text-base">Buka Sesi Presensi Baru</h2>
                                <p class="truncate text-xs text-[var(--ink-muted)]">Buka sesi presensi mandiri atau kaitkan ke agenda terdaftar</p>
                            </div>
                        </div>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--surface-muted)] text-[var(--ink-muted)] transition-transform group-open:rotate-180">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </summary>

                    <form method="POST" action="{{ route('absensi.sesi.store') }}" class="mt-5 space-y-4 border-t border-[var(--line)] pt-5">
                        @csrf
                        <input type="hidden" name="mode_sesi" id="mode_sesi" value="{{ $modeSesiAwal }}">

                        <div class="inline-flex rounded-xl bg-[var(--surface-muted)] p-1">
                            <button type="button" data-mode="mandiri" class="tab-mode cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold">
                                Sesi Mandiri
                            </button>
                            @if ($daftarAgenda->isNotEmpty())
                                <button type="button" data-mode="agenda" class="tab-mode cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold">
                                    Kaitkan ke Agenda (Opsional)
                                </button>
                            @endif
                        </div>

                        <div id="panel-sesi-mandiri" class="grid gap-4 sm:grid-cols-2">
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
                            <div id="panel-sesi-agenda" class="hidden space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="agenda_id" class="field-label mb-0">Pilih Agenda Terdaftar</label>
                                    <a href="{{ route('agenda.index') }}" class="text-xs font-semibold text-[#0060BF] no-underline hover:underline">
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

                        <label class="flex cursor-pointer items-center gap-2.5 text-xs text-[var(--ink-muted)]">
                            <input
                                type="checkbox"
                                name="wajib_wifi_kampus"
                                value="1"
                                @checked(old('wajib_wifi_kampus'))
                                class="h-4 w-4 rounded border-[var(--line)] accent-[#0082FF]"
                            >
                            <span>Wajibkan jaringan Wi-Fi kampus khusus pada sesi ini</span>
                        </label>

                        <button type="submit" class="btn-primary h-11 w-full cursor-pointer px-5 text-sm font-semibold sm:w-auto">
                            Buka Sesi Sekarang
                        </button>
                    </form>
                </details>

                <details
                    class="group rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6 lg:col-span-5"
                    @if ($errors->hasAny(['wajib_wifi', 'daftar_cidr'])) open @endif
                >
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FF6600] text-white shadow-sm">
                                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M.676 6.941A12.964 12.964 0 0 1 10 3c3.657 0 6.963 1.511 9.324 3.941a.75.75 0 0 1-.008 1.052l-.355.355a.75.75 0 0 1-1.064-.007A10.97 10.97 0 0 0 10 5a10.97 10.97 0 0 0-7.897 3.341.75.75 0 0 1-1.064.007l-.355-.355a.75.75 0 0 1-.008-1.052Zm3.168 3.168A8.969 8.969 0 0 1 10 7.5c2.478 0 4.723 1.002 6.356 2.609a.75.75 0 0 1-.011 1.057l-.357.357a.75.75 0 0 1-1.06-.004A6.978 6.978 0 0 0 10 9.5a6.978 6.978 0 0 0-4.928 2.019.75.75 0 0 1-1.06.004l-.357-.357a.75.75 0 0 1-.011-1.057Zm3.184 3.184A4.98 4.98 0 0 1 10 12c1.193 0 2.288.419 3.146 1.118a.75.75 0 0 1-.043 1.112l-.362.362a.75.75 0 0 1-1.045.019A2.988 2.988 0 0 0 10 14c-.638 0-1.229.2-1.714.54a.75.75 0 0 1-1.033-.025l-.36-.36a.75.75 0 0 1-.044-1.112l.179-.15ZM10 17.5a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm font-bold text-[var(--ink)] sm:text-base">Validasi Wi-Fi Kampus</h2>
                                <p class="truncate text-xs text-[var(--ink-muted)]">Sakelar global &amp; rentang IP/CIDR</p>
                            </div>
                        </div>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[var(--surface-muted)] text-[var(--ink-muted)] transition-transform group-open:rotate-180">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                            </svg>
                        </span>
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
                            <span>Wajib Wi-Fi Kampus untuk semua sesi</span>
                        </label>

                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="daftar_cidr" class="field-label mb-0">Daftar IP / Subnet CIDR Wi-Fi Kampus</label>
                                @if ($cidrSaatIni !== null)
                                    <button
                                        type="button"
                                        id="btn-tambah-ip-saat-ini"
                                        data-cidr="{{ $cidrSaatIni }}"
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-[#FF6600]/30 bg-[#FFF7F0] px-2.5 py-1 text-[11px] font-semibold text-[#C2410C] transition-colors hover:bg-[#FF6600] hover:text-white"
                                    >
                                        + Masukkan IP Saat Ini ({{ $ipSaatIni }})
                                    </button>
                                @endif
                            </div>
                            <textarea
                                id="daftar_cidr"
                                name="daftar_cidr"
                                rows="3"
                                placeholder="Contoh: 103.18.24.0/24, 10.10.0.0/16"
                                class="field-textarea font-mono-num mt-1.5"
                            >{{ old('daftar_cidr', $daftarCidrWifi) }}</textarea>
                            @error('daftar_cidr')
                                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-[11px] text-[var(--ink-muted)]">
                                IP koneksi Anda saat ini: <span class="font-mono-num font-semibold text-[var(--ink)]">{{ $ipSaatIni ?? '-' }}</span>. Biarkan sakelar nonaktif selama masa pengembangan lokal kecuali Anda memasukkan IP lokal untuk uji coba.
                            </p>
                        </div>

                        <button type="submit" class="h-11 w-full cursor-pointer rounded-xl bg-[#FF6600] px-4 text-sm font-semibold text-white transition-colors hover:bg-[#E05A00] sm:w-auto">
                            Simpan Pengaturan Wi-Fi
                        </button>
                    </form>
                </details>
            </section>
        @endif

        {{-- Riwayat & Daftar Sesi Presensi --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-[var(--ink)]">Daftar Sesi Presensi</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Riwayat sesi presensi beserta status kehadiran.</p>
                </div>
                <span class="font-mono-num shrink-0 whitespace-nowrap rounded-lg bg-[var(--surface-muted)] px-2.5 py-1 text-xs font-semibold text-[var(--ink-muted)]">
                    {{ $daftarSesi->count() }} sesi
                </span>
            </div>

            @if ($daftarSesi->isEmpty())
                <p class="py-8 text-center text-sm text-[var(--ink-muted)]">
                    Belum ada sesi presensi yang tercatat.
                </p>
            @else
                <div class="mt-2 divide-y divide-[var(--line)]">
                    @foreach ($daftarSesi as $sesi)
                        @php
                            $catatan = $absensiSayaBySesi->get($sesi->id);
                            $terbuka = $sesi->sedangBerlangsung();
                            $divisiSesi = $sesi->divisiEfektif();
                            $lokasiSesi = $sesi->lokasiTampil();
                        @endphp
                        <div class="flex flex-col justify-between gap-3 py-4 sm:flex-row sm:items-center">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span @class([
                                        'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold',
                                        'bg-emerald-100 text-emerald-800' => $terbuka,
                                        'bg-slate-100 text-slate-600' => ! $terbuka,
                                    ])>
                                        <span @class([
                                            'h-1.5 w-1.5 rounded-full',
                                            'bg-emerald-600' => $terbuka,
                                            'bg-slate-400' => ! $terbuka,
                                        ])></span>
                                        {{ $terbuka ? 'Dibuka' : 'Ditutup' }}
                                    </span>
                                    <span class="rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-semibold text-[#0060BF]">
                                        {{ $divisiSesi ? 'Divisi '.$divisiSesi->nama : 'Global' }}
                                    </span>
                                    @if ($sesi->agenda !== null)
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                            Terkait Agenda
                                        </span>
                                    @endif
                                    @if ($sesi->kode_token && $bisaKelola)
                                        <span class="font-mono-num rounded-md bg-[#FF6600]/10 px-2 py-0.5 text-[11px] font-semibold text-[#C2410C]">
                                            Token: {{ $sesi->kode_token }}
                                        </span>
                                    @endif
                                </div>

                                <p class="text-sm font-bold text-[var(--ink)]">
                                    {{ $sesi->judulTampil() }}
                                    @if ($sesi->agenda !== null)
                                        <span class="font-normal text-[var(--ink-muted)]">&mdash; {{ $sesi->judul_sesi }}</span>
                                    @endif
                                </p>
                                <p class="font-mono-num text-xs text-[var(--ink-muted)]">
                                    {{ $sesi->waktu_buka?->format('d M Y, H:i') }}&ndash;{{ $sesi->waktu_tutup?->format('H:i') }} WIB
                                    @if ($lokasiSesi)
                                        &middot; {{ $lokasiSesi }}
                                    @endif
                                    &middot; {{ $sesi->hadir_count }} hadir
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if ($wajibAbsen)
                                    @if ($catatan)
                                        <span class="whitespace-nowrap rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800">
                                            {{ strtoupper($catatan->status) }}
                                        </span>
                                    @else
                                        <span class="whitespace-nowrap rounded-xl bg-[#FF6600]/10 px-3 py-1.5 text-xs font-semibold text-[#C2410C]">
                                            Belum Absen
                                        </span>
                                    @endif
                                @endif

                                @if ($bisaLihatRekap)
                                    <a
                                        href="{{ route('absensi.sesi.show', $sesi) }}"
                                        class="inline-flex h-9 items-center whitespace-nowrap rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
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
                const modeInput = document.getElementById('mode_sesi');
                const panelMandiri = document.getElementById('panel-sesi-mandiri');
                const panelAgenda = document.getElementById('panel-sesi-agenda');
                const tabs = document.querySelectorAll('.tab-mode');

                function syncMode(mode) {
                    if (!modeInput) {
                        return;
                    }
                    modeInput.value = mode;
                    panelMandiri?.classList.toggle('hidden', mode !== 'mandiri');
                    panelAgenda?.classList.toggle('hidden', mode !== 'agenda');
                    tabs.forEach(function (btn) {
                        const active = btn.getAttribute('data-mode') === mode;
                        btn.className = active
                            ? 'tab-mode cursor-pointer rounded-lg bg-[#0082FF] px-3 py-1.5 text-xs font-semibold text-white shadow-xs'
                            : 'tab-mode cursor-pointer rounded-lg px-3 py-1.5 text-xs font-semibold text-[var(--ink-muted)] hover:text-[var(--ink)]';
                    });
                }

                tabs.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        syncMode(btn.getAttribute('data-mode') || 'mandiri');
                    });
                });

                syncMode(modeInput?.value || 'mandiri');

                const btnTambahIp = document.getElementById('btn-tambah-ip-saat-ini');
                const textareaCidr = document.getElementById('daftar_cidr');

                btnTambahIp?.addEventListener('click', function () {
                    const cidr = (btnTambahIp.getAttribute('data-cidr') || '').trim();
                    if (!cidr || !textareaCidr) {
                        return;
                    }

                    const entriAda = textareaCidr.value
                        .split(/[\s,;]+/)
                        .map(function (item) { return item.trim(); })
                        .filter(Boolean);

                    if (!entriAda.includes(cidr)) {
                        entriAda.push(cidr);
                    }

                    textareaCidr.value = entriAda.join(', ');
                    textareaCidr.focus();
                });
            });
        </script>
    @endif
@endsection
