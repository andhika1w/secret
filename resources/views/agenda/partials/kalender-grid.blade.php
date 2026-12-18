@php
    $adaFilterAktif = ($rawDivisi !== '' && $rawDivisi !== null)
        || ($filterJenis !== '' && $filterJenis !== null)
        || ($cari !== '' && $cari !== null)
        || $hanyaDitunjuk;
@endphp

{{-- Kalender Bulanan & Filter Toolbar --}}
<section aria-labelledby="judul-bulan-kalender" class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs">
    {{-- Toolbar Navigasi Bulan & Legenda --}}
    <div class="flex flex-col justify-between gap-3 border-b border-[var(--line)] px-4 py-3.5 sm:px-5 lg:flex-row lg:items-center">
        <div class="flex flex-wrap items-center gap-2">
            <div class="inline-flex items-center rounded-lg border border-[var(--line)] bg-[var(--bg)] p-0.5">
                <a
                    href="{{ route('agenda.index', ['bulan' => $bulanSebelumnya, 'divisi_id' => $rawDivisi ?: null, 'jenis' => $filterJenis ?: null, 'hanya_ditunjuk' => $hanyaDitunjuk ? '1' : null, 'cari' => $cari ?: null]) }}"
                    aria-label="Bulan sebelumnya"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md text-xs font-bold text-[var(--ink)] no-underline transition-colors hover:bg-white hover:text-[#0060BF]"
                >
                    &larr;
                </a>
                <h2 id="judul-bulan-kalender" class="min-w-[148px] px-2 text-center text-sm font-bold text-[var(--ink)] sm:min-w-[164px]">
                    {{ $labelBulan }}
                </h2>
                <a
                    href="{{ route('agenda.index', ['bulan' => $bulanBerikutnya, 'divisi_id' => $rawDivisi ?: null, 'jenis' => $filterJenis ?: null, 'hanya_ditunjuk' => $hanyaDitunjuk ? '1' : null, 'cari' => $cari ?: null]) }}"
                    aria-label="Bulan berikutnya"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-md text-xs font-bold text-[var(--ink)] no-underline transition-colors hover:bg-white hover:text-[#0060BF]"
                >
                    &rarr;
                </a>
            </div>

            <a
                href="{{ route('agenda.index', ['bulan' => now()->format('Y-m')]) }}"
                class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
            >
                Hari Ini
            </a>
        </div>

        {{-- Legenda Jenis Agenda --}}
        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
            @foreach (\App\Models\Agenda::JENIS_OPTIONS as $kodeJenis => $namaJenis)
                @php
                    $styleJenis = $gayaJenis($kodeJenis);
                @endphp
                <span class="inline-flex items-center rounded-md px-2 py-0.5 {{ $styleJenis['badge'] }}">
                    {{ $namaJenis }}
                </span>
            @endforeach
            <span class="inline-flex items-center gap-1 rounded-md border border-[#FF6600]/25 bg-[#FFF1E6] px-2 py-0.5 text-[#C2410C]">
                <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                Ditunjuk
            </span>
        </div>
    </div>

    {{-- Form Filter Terpadu --}}
    <form method="GET" action="{{ route('agenda.index') }}" class="grid gap-2 border-b border-[var(--line)] bg-[var(--bg)]/55 px-4 py-3 sm:grid-cols-12 sm:px-5">
        <input type="hidden" name="bulan" value="{{ $bulanAktif }}">

        <select
            name="divisi_id"
            aria-label="Filter cakupan divisi"
            class="h-9 w-full rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-medium text-[var(--ink)] focus:border-[#0082FF] focus:outline-none focus:ring-2 focus:ring-[#0082FF]/20 sm:col-span-3"
        >
            <option value="">Semua Cakupan</option>
            <option value="global" @selected($rawDivisi === 'global')>Seluruh Biro (Global)</option>
            @foreach ($daftarDivisi as $divisi)
                <option value="{{ $divisi->id }}" @selected($rawDivisi === (string) $divisi->id)>
                    Divisi {{ $divisi->nama }}
                </option>
            @endforeach
        </select>

        <select
            name="jenis"
            aria-label="Filter jenis agenda"
            class="h-9 w-full rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-medium text-[var(--ink)] focus:border-[#0082FF] focus:outline-none focus:ring-2 focus:ring-[#0082FF]/20 sm:col-span-2"
        >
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
            class="h-9 w-full rounded-lg border border-[var(--line)] bg-white px-3 text-xs text-[var(--ink)] placeholder:text-[var(--ink-muted)] focus:border-[#0082FF] focus:outline-none focus:ring-2 focus:ring-[#0082FF]/20 sm:col-span-3"
        >

        <label class="flex h-9 cursor-pointer items-center gap-2 rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-medium text-[var(--ink)] sm:col-span-2">
            <input type="checkbox" name="hanya_ditunjuk" value="1" @checked($hanyaDitunjuk) class="h-3.5 w-3.5 rounded accent-[#FF6600]">
            <span class="truncate">Ditunjuk ke saya</span>
        </label>

        <div class="flex items-center gap-1.5 sm:col-span-2">
            <button
                type="submit"
                class="h-9 flex-1 cursor-pointer rounded-lg bg-[#0B1F3A] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#0082FF]"
            >
                Filter
            </button>
            @if ($adaFilterAktif)
                <a
                    href="{{ route('agenda.index', ['bulan' => $bulanAktif]) }}"
                    title="Hapus semua filter"
                    class="inline-flex h-9 items-center justify-center rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-semibold text-[var(--ink-muted)] no-underline hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                >
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Grid Kalender 7 Kolom --}}
    <div class="overflow-x-auto">
        <div class="min-w-[680px]">
            <div class="grid grid-cols-7 border-b border-[var(--line)] bg-[var(--bg)]/80">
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
                        'group relative flex min-h-[114px] flex-col gap-1.5 p-2 transition-colors',
                        'bg-slate-50/75 text-slate-400' => ! $sel['dalamBulan'],
                        'bg-[#E6F2FF]/35' => $sel['hariIni'],
                    ])>
                        <div class="flex items-center justify-between gap-1">
                            <span @class([
                                'font-mono-num inline-flex h-6 min-w-6 items-center justify-center rounded-md px-1.5 text-xs font-bold',
                                'bg-[#0082FF] text-white' => $sel['hariIni'],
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
                                    class="inline-flex h-6 w-6 cursor-pointer items-center justify-center rounded-md border border-transparent text-xs font-bold text-[#0060BF] opacity-75 transition-opacity hover:border-[#0082FF]/30 hover:bg-[#E6F2FF] hover:opacity-100 sm:opacity-0 sm:group-hover:opacity-100 focus-visible:opacity-100"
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
                                    class="flex w-full cursor-pointer items-center gap-1 rounded-md border px-1.5 py-1 text-left text-[11px] font-semibold transition-colors {{ $warna['chip'] }}"
                                    title="{{ $itemAgenda->judul }} ({{ $itemAgenda->waktu_mulai?->format('H:i') }} • {{ $itemAgenda->lokasi }})"
                                >
                                    @if ($sayaDitunjuk)
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#FF6600]" title="Anda ditunjuk"></span>
                                    @endif
                                    <span class="font-mono-num shrink-0 text-[10px] opacity-85">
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
