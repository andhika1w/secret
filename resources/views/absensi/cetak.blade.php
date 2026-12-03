<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Rekap Presensi — {{ $sesi->judulTampil() }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
    <div class="no-print border-b border-slate-200 bg-white px-6 py-3">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3">
            <a href="{{ route('absensi.sesi.show', ['sesi' => $sesi, 'divisi_id' => $filterDivisiId]) }}" class="text-xs font-semibold text-[#0060BF] no-underline hover:underline">
                &larr; Kembali ke Rekap Presensi
            </a>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('absensi.sesi.ekspor', ['sesi' => $sesi, 'divisi_id' => $filterDivisiId]) }}"
                    class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-xs font-semibold text-slate-800 no-underline hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    Unduh Excel
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white hover:bg-[#006AD1]"
                >
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>
    </div>

    <main class="mx-auto my-6 max-w-4xl rounded-2xl border border-slate-200 bg-white p-8 shadow-sm print:my-0 print:border-0 print:p-4 print:shadow-none">
        <header class="border-b-2 border-[#0B1F3A] pb-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">Laporan Resmi Presensi Kegiatan Biro TI</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $sesi->judulTampil() }}</h1>
            <p class="mt-1 text-xs text-slate-600">
                Sesi: {{ $sesi->judul_sesi }}
                @if ($sesi->lokasiTampil())
                    &middot; Lokasi: {{ $sesi->lokasiTampil() }}
                @endif
                &middot; Waktu: {{ $sesi->waktu_buka?->format('d M Y, H:i') }} &ndash; {{ $sesi->waktu_tutup?->format('H:i') }} WIB
            </p>
        </header>

        <section class="mt-4 grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs sm:grid-cols-4">
            <div>
                <p class="text-slate-500">Tanggal Cetak</p>
                <p class="font-mono-num mt-0.5 font-semibold text-slate-900">{{ $dicetakPada->format('d M Y, H:i') }} WIB</p>
            </div>
            <div>
                <p class="text-slate-500">Dicetak Oleh</p>
                <p class="mt-0.5 font-semibold text-slate-900">{{ $user->name }} ({{ $user->labelJabatan() }})</p>
            </div>
            <div>
                <p class="text-slate-500">Cakupan Filter</p>
                <p class="mt-0.5 font-semibold text-slate-900">{{ $labelFilterDivisi }}</p>
            </div>
            <div>
                <p class="text-slate-500">Ringkasan Hadir</p>
                <p class="font-mono-num mt-0.5 font-bold text-emerald-700">{{ $ringkasan['hadir'] }} / {{ $ringkasan['wajib'] }} orang</p>
            </div>
        </section>

        <section class="mt-4 grid grid-cols-4 gap-3 text-center">
            <div class="rounded-lg border border-slate-200 p-3">
                <p class="text-[10px] font-bold uppercase text-slate-500">Wajib Hadir</p>
                <p class="font-mono-num mt-1 text-xl font-bold text-slate-900">{{ $ringkasan['wajib'] }}</p>
            </div>
            <div class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-3">
                <p class="text-[10px] font-bold uppercase text-emerald-700">Hadir</p>
                <p class="font-mono-num mt-1 text-xl font-bold text-emerald-700">{{ $ringkasan['hadir'] }}</p>
            </div>
            <div class="rounded-lg border border-sky-200 bg-sky-50/50 p-3">
                <p class="text-[10px] font-bold uppercase text-[#0060BF]">Izin / Sakit</p>
                <p class="font-mono-num mt-1 text-xl font-bold text-[#0060BF]">{{ $ringkasan['izin_sakit'] }}</p>
            </div>
            <div class="rounded-lg border border-orange-200 bg-orange-50/50 p-3">
                <p class="text-[10px] font-bold uppercase text-[#C2410C]">Belum / Alfa</p>
                <p class="font-mono-num mt-1 text-xl font-bold text-[#C2410C]">{{ $ringkasan['belum'] + $ringkasan['alfa'] }}</p>
            </div>
        </section>

        <table class="mt-5 w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-y border-slate-300 bg-slate-100 text-[11px] font-bold uppercase text-slate-700">
                    <th class="px-2.5 py-2">No</th>
                    <th class="px-2.5 py-2">Nama</th>
                    <th class="px-2.5 py-2">NIM</th>
                    <th class="px-2.5 py-2">Jabatan &amp; Divisi</th>
                    <th class="px-2.5 py-2">Status</th>
                    <th class="px-2.5 py-2">Waktu / Ket.</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($daftarPesertaWajib as $index => $peserta)
                    @php
                        $catatan = $absensiByUser->get($peserta->id);
                    @endphp
                    <tr>
                        <td class="font-mono-num px-2.5 py-2 text-slate-600">{{ $index + 1 }}</td>
                        <td class="px-2.5 py-2 font-semibold text-slate-900">{{ $peserta->name }}</td>
                        <td class="font-mono-num px-2.5 py-2 text-slate-700">{{ $peserta->nim ?? '-' }}</td>
                        <td class="px-2.5 py-2 text-slate-700">
                            {{ $peserta->labelJabatan() }}{{ $peserta->divisi ? ' · '.$peserta->divisi->nama : '' }}
                        </td>
                        <td class="px-2.5 py-2 font-bold uppercase text-slate-800">
                            {{ $catatan ? strtoupper($catatan->status) : 'BELUM' }}
                        </td>
                        <td class="font-mono-num px-2.5 py-2 text-slate-600">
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
                        <td colspan="6" class="px-3 py-6 text-center text-slate-500">Tidak ada peserta pada filter ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </main>
</body>
</html>
