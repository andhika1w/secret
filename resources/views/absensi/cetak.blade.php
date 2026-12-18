<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Berita Acara Presensi — {{ $sesi->judulTampil() }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-biro-ti.png') }}">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
            }
            @page {
                size: A4 portrait;
                margin: 14mm;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    {{-- Bar Aksi Layar (Disembunyikan saat Cetak) --}}
    <div class="no-print sticky top-0 z-10 border-b border-slate-200 bg-white/95 px-6 py-3 backdrop-blur">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('absensi.sesi.show', ['sesi' => $sesi, 'divisi_id' => $filterDivisiId]) }}"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-800 no-underline hover:bg-slate-50"
            >
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Rekap Presensi</span>
            </a>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('absensi.sesi.ekspor', ['sesi' => $sesi, 'divisi_id' => $filterDivisiId]) }}"
                    class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-800 no-underline hover:border-emerald-500/40 hover:bg-emerald-50/40"
                >
                    Unduh Excel
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0B1F3A] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#0082FF]"
                >
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>
    </div>

    <main class="mx-auto my-6 max-w-4xl rounded-xl border border-slate-200 bg-white p-8 shadow-xs print:my-0 print:max-w-none print:rounded-none print:border-0 print:p-0 print:shadow-none">
        {{-- Kop Resmi Organisasi --}}
        <header class="flex items-center justify-between gap-4 border-b-4 border-double border-[#0B1F3A] pb-4">
            <div class="flex items-center gap-3.5">
                <img
                    src="{{ asset('images/logo-biro-ti.png') }}"
                    alt="Logo Biro TI"
                    width="48"
                    height="48"
                    class="h-12 w-12 shrink-0 object-contain"
                >
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#0060BF]">
                        Berita Acara &amp; Daftar Hadir Resmi
                    </p>
                    <h1 class="mt-0.5 text-xl font-extrabold tracking-tight text-slate-900">
                        {{ $sesi->judulTampil() }}
                    </h1>
                    <p class="mt-0.5 text-xs text-slate-600">
                        Biro Teknologi Informasi &middot; Sesi: {{ $sesi->judul_sesi }}
                    </p>
                </div>
            </div>

            <div class="text-right text-xs">
                <span class="font-mono-num inline-block rounded border border-slate-300 bg-slate-50 px-2.5 py-1 font-bold text-slate-800">
                    ID Sesi #{{ $sesi->id }}
                </span>
            </div>
        </header>

        {{-- Metadata Sesi --}}
        <section class="mt-4 grid grid-cols-2 gap-3 rounded-lg border border-slate-300 bg-slate-50/70 p-3.5 text-xs sm:grid-cols-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Waktu Pelaksanaan</p>
                <p class="font-mono-num mt-0.5 font-semibold text-slate-900">
                    {{ $sesi->waktu_buka?->format('d M Y') }}<br>
                    {{ $sesi->waktu_buka?->format('H:i') }} &ndash; {{ $sesi->waktu_tutup?->format('H:i') }} WIB
                </p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Lokasi &amp; Cakupan</p>
                <p class="mt-0.5 font-semibold text-slate-900">{{ $sesi->lokasiTampil() ?: 'Sekretariat Biro TI' }}</p>
                <p class="text-[11px] text-slate-600">{{ $labelFilterDivisi }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Dicetak Oleh</p>
                <p class="mt-0.5 font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="text-[11px] text-slate-600">{{ $user->labelJabatan() }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Tanggal Cetak</p>
                <p class="font-mono-num mt-0.5 font-semibold text-slate-900">{{ $dicetakPada->format('d M Y, H:i') }} WIB</p>
                <p class="font-mono-num text-[11px] font-bold text-emerald-700">Hadir: {{ $ringkasan['hadir'] }} / {{ $ringkasan['wajib'] }} orang</p>
            </div>
        </section>

        {{-- Ringkasan Angka --}}
        <section class="mt-3.5 grid grid-cols-4 gap-2.5 text-center text-xs">
            <div class="rounded-lg border border-slate-300 p-2.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Wajib Hadir</p>
                <p class="font-mono-num mt-0.5 text-lg font-extrabold text-slate-900">{{ $ringkasan['wajib'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-300 p-2.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Hadir</p>
                <p class="font-mono-num mt-0.5 text-lg font-extrabold text-emerald-800">{{ $ringkasan['hadir'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-300 p-2.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#0060BF]">Izin / Sakit</p>
                <p class="font-mono-num mt-0.5 text-lg font-extrabold text-[#0060BF]">{{ $ringkasan['izin_sakit'] }}</p>
            </div>
            <div class="rounded-lg border border-slate-300 p-2.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#C2410C]">Belum / Alfa</p>
                <p class="font-mono-num mt-0.5 text-lg font-extrabold text-[#C2410C]">{{ $ringkasan['belum'] + $ringkasan['alfa'] }}</p>
            </div>
        </section>

        {{-- Tabel Daftar Hadir Bergaris Nat Resmi --}}
        <table class="mt-4 w-full border-collapse border border-slate-300 text-left text-xs">
            <thead>
                <tr class="bg-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-800">
                    <th class="w-10 border border-slate-300 px-2.5 py-2 text-center">No</th>
                    <th class="border border-slate-300 px-2.5 py-2">Nama Lengkap</th>
                    <th class="border border-slate-300 px-2.5 py-2">NIM</th>
                    <th class="border border-slate-300 px-2.5 py-2">Jabatan &amp; Divisi</th>
                    <th class="w-24 border border-slate-300 px-2.5 py-2 text-center">Status</th>
                    <th class="border border-slate-300 px-2.5 py-2">Waktu / Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarPesertaWajib as $index => $peserta)
                    @php
                        $catatan = $absensiByUser->get($peserta->id);
                    @endphp
                    <tr class="odd:bg-white even:bg-slate-50/50">
                        <td class="font-mono-num border border-slate-300 px-2.5 py-1.5 text-center text-slate-700">{{ $index + 1 }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 font-semibold text-slate-900">{{ $peserta->name }}</td>
                        <td class="font-mono-num border border-slate-300 px-2.5 py-1.5 text-slate-700">{{ $peserta->nim ?? '-' }}</td>
                        <td class="border border-slate-300 px-2.5 py-1.5 text-slate-700">
                            {{ $peserta->labelJabatan() }}{{ $peserta->divisi ? ' · '.$peserta->divisi->nama : '' }}
                        </td>
                        <td class="border border-slate-300 px-2.5 py-1.5 text-center font-bold uppercase text-slate-900">
                            {{ $catatan ? strtoupper($catatan->status) : 'BELUM' }}
                        </td>
                        <td class="font-mono-num border border-slate-300 px-2.5 py-1.5 text-slate-700">
                            @if ($catatan)
                                {{ $catatan->waktu_absen?->format('H:i:s') ?? '-' }}
                                @if ($catatan->keterangan)
                                    ({{ $catatan->keterangan }})
                                @endif
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="border border-slate-300 px-3 py-6 text-center text-slate-500">
                            Tidak ada peserta pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        {{-- Blok Pengesahan Cetak --}}
        <footer class="mt-8 flex justify-end text-xs">
            <div class="w-60 text-center">
                <p class="text-slate-600">Dicetak pada {{ $dicetakPada->format('d M Y') }}</p>
                <p class="mt-0.5 font-semibold text-slate-900">{{ $user->labelJabatan() }}</p>
                <div class="h-16"></div>
                <p class="border-b border-slate-400 pb-0.5 font-bold text-slate-900">{{ $user->name }}</p>
                @if ($user->nim)
                    <p class="font-mono-num mt-0.5 text-[11px] text-slate-600">NIM. {{ $user->nim }}</p>
                @endif
            </div>
        </footer>
    </main>
</body>
</html>
