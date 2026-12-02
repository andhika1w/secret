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
