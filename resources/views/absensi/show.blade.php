@extends('layouts.app')

@section('title', 'Rekap Presensi — '.$sesi->judul_sesi)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('absensi.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0060BF] no-underline hover:underline">
                &larr; Kembali ke Pusat Presensi
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('absensi.sesi.ekspor', ['sesi' => $sesi, 'divisi_id' => $filterDivisiId]) }}"
                    class="inline-flex h-9 items-center rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                >
                    Ekspor Excel
                </a>
                <a
                    href="{{ route('absensi.sesi.cetak', ['sesi' => $sesi, 'divisi_id' => $filterDivisiId]) }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex h-9 items-center rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    Cetak / PDF
                </a>

                @if ($bisaKelola)
                    <form method="POST" action="{{ route('absensi.sesi.toggle', $sesi) }}">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            @class([
                                'h-9 cursor-pointer rounded-xl px-3.5 text-xs font-semibold text-white transition-colors',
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

        {{-- Header Sesi --}}
        <section class="relative overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_14px_36px_-18px_rgba(0,130,255,0.2)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-4 p-6 sm:flex-row sm:items-center sm:p-7">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-bold',
                            'bg-emerald-100 text-emerald-800' => $sesi->sedangBerlangsung(),
                            'bg-slate-100 text-slate-700' => ! $sesi->sedangBerlangsung(),
                        ])>
                            {{ $sesi->sedangBerlangsung() ? 'Sesi Sedang Berlangsung' : 'Sesi Tidak Aktif / Selesai' }}
                        </span>
                        <span class="rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-semibold text-[#0060BF]">
                            {{ $sesi->divisiEfektif() ? 'Divisi '.$sesi->divisiEfektif()->nama : 'Seluruh Organisasi' }}
                        </span>
                        @if ($sesi->agenda !== null)
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                                Terkait Agenda
                            </span>
                        @endif
                        @if ($wifiWajibAktif)
                            <span class="rounded-full bg-[#FF6600]/10 px-3 py-1 text-xs font-semibold text-[#C2410C]">
                                Wajib Wi-Fi Kampus
                            </span>
                        @endif
                    </div>

                    <h1 class="mt-2 text-2xl font-bold tracking-tight text-[var(--ink)] sm:text-3xl">
                        {{ $sesi->judulTampil() }}
                    </h1>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">
                        {{ $sesi->judul_sesi }}
                        @if ($sesi->lokasiTampil())
                            &middot; Lokasi: {{ $sesi->lokasiTampil() }}
                        @endif
                        &middot; <span class="font-mono-num">{{ $sesi->waktu_buka?->format('d M Y H:i') }} &ndash; {{ $sesi->waktu_tutup?->format('H:i') }} WIB</span>
                    </p>
                </div>

                @if ($sesi->kode_token && $bisaKelola)
                    <div class="rounded-xl border border-[#FF6600]/30 bg-[#FFF7F0] px-4 py-2.5 text-left sm:text-right">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-[#C2410C]">Kode Token Sesi</p>
                        <p class="font-mono-num text-lg font-bold text-[var(--ink)]">{{ $sesi->kode_token }}</p>
                    </div>
                @endif
            </div>
        </section>

        {{-- Bar Presensi Diri Sendiri bagi Pengurus (Ketua, BHP, Ketua Divisi) yang belum absen --}}
        @if ($wajibAbsen && ! $absensiSaya && $sesi->sedangBerlangsung())
            <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#FF6600]/30 bg-[#FFF7F0] p-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#C2410C]">Presensi Pribadi Anda</p>
                    <p class="mt-0.5 text-sm font-semibold text-[var(--ink)]">
                        Sebagai {{ $user->labelJabatan() }}, Anda juga wajib mengisi presensi pada sesi ini.
                    </p>
                </div>
                <form method="POST" action="{{ route('absensi.hadir', $sesi) }}" class="flex items-center gap-2">
                    @csrf
                    @if ($sesi->kode_token)
                        <input
                            type="text"
                            name="kode_token"
                            required
                            placeholder="Token"
                            aria-label="Kode token"
                            class="font-mono-num h-10 w-28 rounded-xl border border-[var(--line)] bg-white px-3 text-xs uppercase"
                        >
                    @endif
                    <button type="submit" class="h-10 cursor-pointer rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white hover:bg-[#006AD1]">
                        Hadir Sekarang
                    </button>
                </form>
            </section>
        @endif

        {{-- Kartu Ringkasan Rekap --}}
        <section class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Wajib Presensi</p>
                <p class="mt-2 font-mono-num text-3xl font-bold text-[var(--ink)]">{{ $ringkasan['wajib'] }}</p>
                <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">Tanpa Superadmin</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Hadir</p>
                <p class="mt-2 font-mono-num text-3xl font-bold text-emerald-700">{{ $ringkasan['hadir'] }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#0060BF]">Izin / Sakit</p>
                <p class="mt-2 font-mono-num text-3xl font-bold text-[#0060BF]">{{ $ringkasan['izin_sakit'] }}</p>
            </div>
            <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#C2410C]">Belum / Alfa</p>
                <p class="mt-2 font-mono-num text-3xl font-bold text-[#C2410C]">{{ $ringkasan['belum'] + $ringkasan['alfa'] }}</p>
            </div>
        </section>

        {{-- Tabel Rekap Peserta Wajib Presensi --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div>
                    <h2 class="text-base font-bold text-[var(--ink)]">
                        Daftar Kehadiran Peserta
                        @if ($user->peran === \App\Enums\Peran::KetuaDivisi)
                            (Khusus Divisi {{ $user->divisi?->nama }})
                        @endif
                    </h2>
                     </div>

                @if ($bisaFilterDivisi)
                    <form method="GET" action="{{ route('absensi.sesi.show', $sesi) }}" class="flex items-center gap-2">
                        <label for="filter_divisi" class="sr-only">Filter Divisi</label>
                        <select
                            id="filter_divisi"
                            name="divisi_id"
                            onchange="this.form.submit()"
                            class="h-9 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium"
                        >
                            <option value="">Semua Anggota</option>
                            @foreach ($daftarDivisi as $divisi)
                                <option value="{{ $divisi->id }}" @selected($filterDivisiId === $divisi->id)>
                                    Divisi {{ $divisi->nama }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[600px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-[var(--line)] text-xs font-semibold uppercase tracking-wider text-[var(--ink-muted)]">
                            <th class="py-3 pr-4">Nama &amp; NIM</th>
                            <th class="px-3 py-3">Jabatan / Divisi</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">Waktu &amp; Metode</th>
                            @if ($bisaKelola)
                                <th class="py-3 pl-3 text-right">Koreksi Manual</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        @foreach ($daftarPesertaWajib as $peserta)
                            @php
                                $catatan = $absensiByUser->get($peserta->id);
                            @endphp
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="font-semibold text-[var(--ink)]">{{ $peserta->name }}</p>
                                    <p class="font-mono-num text-xs text-[var(--ink-muted)]">{{ $peserta->nim ?? $peserta->email }}</p>
                                </td>
                                <td class="px-3 py-3 text-xs text-[var(--ink-muted)]">
                                    <span class="font-semibold text-[var(--ink)]">{{ $peserta->labelJabatan() }}</span>
                                    @if ($peserta->divisi)
                                        <span class="block">{{ $peserta->divisi->nama }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    @if (! $catatan)
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Belum Absen</span>
                                    @elseif ($catatan->status === 'hadir')
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">Hadir</span>
                                    @elseif (in_array($catatan->status, ['izin', 'sakit'], true))
                                        <span class="rounded-full bg-[#0082FF]/12 px-2.5 py-1 text-xs font-semibold text-[#0060BF]">{{ ucfirst($catatan->status) }}</span>
                                    @else
                                        <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-800">Alfa</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-xs text-[var(--ink-muted)]">
                                    @if ($catatan)
                                        <span class="font-mono-num block">{{ $catatan->waktu_absen?->format('H:i:s') }} WIB</span>
                                        <span>{{ $catatan->metode === 'mandiri' ? 'Mandiri' : 'Manual BHP' }}</span>
                                    @else
                                        <span>&mdash;</span>
                                    @endif
                                </td>
                                @if ($bisaKelola)
                                    <td class="py-3 pl-3 text-right">
                                        <form method="POST" action="{{ route('absensi.manual', $sesi) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            <input type="hidden" name="user_id" value="{{ $peserta->id }}">
                                            <select
                                                name="status"
                                                aria-label="Status manual untuk {{ $peserta->name }}"
                                                class="h-8 rounded-lg border border-[var(--line)] bg-[var(--bg)] px-2 text-xs"
                                            >
                                                @foreach (['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alfa' => 'Alfa'] as $val => $lbl)
                                                    <option value="{{ $val }}" @selected($catatan?->status === $val)>{{ $lbl }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="h-8 cursor-pointer rounded-lg bg-[#0082FF] px-2.5 text-xs font-semibold text-white hover:bg-[#006AD1]">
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
