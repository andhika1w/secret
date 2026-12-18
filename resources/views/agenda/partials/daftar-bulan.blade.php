{{-- Daftar Kronologis Agenda Bulan Ini (Kartu & Data Table) --}}
<section
    x-data="{ tabJadwal: 'semua', modeTampil: 'kartu' }"
    aria-labelledby="judul-daftar-agenda-bulan"
    class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs"
>
    <div class="flex flex-col justify-between gap-3 border-b border-[var(--line)] px-4 py-3.5 sm:px-5 lg:flex-row lg:items-center">
        <div>
            <div class="flex items-center gap-2">
                <h2 id="judul-daftar-agenda-bulan" class="text-base font-bold text-[var(--ink)]">
                    Daftar Agenda {{ $labelBulan }}
                </h2>
                <span class="font-mono-num rounded-md border border-[var(--line)] bg-[var(--bg)] px-2 py-0.5 text-xs font-semibold text-[var(--ink-muted)]">
                    {{ $daftarAgendaBulan->count() }} agenda
                </span>
            </div>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Pilih agenda untuk meninjau ruangan, jam pelaksanaan, kuota pendaftar, dan anggota yang ditunjuk.
            </p>
        </div>

        @if ($daftarAgendaBulan->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2">
                {{-- Filter Tab Status Jadwal --}}
                <div role="tablist" aria-label="Filter status jadwal" class="inline-flex rounded-lg border border-[var(--line)] bg-[var(--bg)] p-0.5 text-xs">
                    <button
                        type="button"
                        @click="tabJadwal = 'semua'"
                        :class="tabJadwal === 'semua' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                        class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                    >
                        Semua
                    </button>
                    <button
                        type="button"
                        @click="tabJadwal = 'mendatang'"
                        :class="tabJadwal === 'mendatang' ? 'bg-white font-semibold text-[#0060BF] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                        class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                    >
                        Akan Datang
                    </button>
                    <button
                        type="button"
                        @click="tabJadwal = 'berlangsung'"
                        :class="tabJadwal === 'berlangsung' ? 'bg-white font-semibold text-emerald-700 shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                        class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                    >
                        Berlangsung
                    </button>
                    <button
                        type="button"
                        @click="tabJadwal = 'selesai'"
                        :class="tabJadwal === 'selesai' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                        class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                    >
                        Selesai
                    </button>
                </div>

                {{-- Sakelar Mode Kartu / Tabel --}}
                <div role="group" aria-label="Mode tampilan daftar agenda" class="inline-flex rounded-lg border border-[var(--line)] bg-[var(--bg)] p-0.5 text-xs">
                    <button
                        type="button"
                        @click="modeTampil = 'kartu'"
                        :class="modeTampil === 'kartu' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                        class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                    >
                        Kartu
                    </button>
                    <button
                        type="button"
                        @click="modeTampil = 'tabel'"
                        :class="modeTampil === 'tabel' ? 'bg-white font-semibold text-[var(--ink)] shadow-2xs' : 'font-medium text-[var(--ink-muted)] hover:text-[var(--ink)]'"
                        class="cursor-pointer rounded-md px-2.5 py-1 transition-colors"
                    >
                        Tabel
                    </button>
                </div>
            </div>
        @endif
    </div>

    @if ($daftarAgendaBulan->isEmpty())
        <div class="px-6 py-12 text-center">
            <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-lg bg-[var(--surface-muted)] text-[var(--ink-muted)]">
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                </svg>
            </span>
            <p class="mt-3 text-sm font-bold text-[var(--ink)]">Belum ada agenda pada {{ $labelBulan }}</p>
            <p class="mt-1 text-xs text-[var(--ink-muted)]">
                {{ $bisaKelolaAgenda ? 'Klik tombol Tambah Agenda atau ikon + pada tanggal di kalender untuk menjadwalkan rapat atau kegiatan.' : 'Belum ada jadwal yang sesuai dengan filter saat ini.' }}
            </p>
        </div>
    @else
        {{-- Tampilan Kartu Terstruktur --}}
        <div x-show="modeTampil === 'kartu'" class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3">
            @foreach ($daftarAgendaBulan as $agenda)
                @php
                    $statusJadwal = $agenda->statusJadwal();
                    $warna = $gayaJenis($agenda->jenis);
                    $sayaDitunjuk = $agenda->anggotaDitunjuk->contains('id', $user->id);
                    $sayaTerdaftar = $agenda->pendaftarAktif->contains('user_id', $user->id);
                    $kuotaPenuh = $agenda->kuota_peserta !== null && ($agenda->pendaftar_aktif_count ?? 0) >= $agenda->kuota_peserta;
                    $bisaEditBaris = $bisaKelolaAgenda && ($bisaLintasDivisi || $agenda->divisi_id === $user->divisi_id);
                @endphp
                <article
                    data-jadwal-status="{{ $statusJadwal }}"
                    x-show="tabJadwal === 'semua' || tabJadwal === $el.dataset.jadwalStatus"
                    class="flex flex-col justify-between overflow-hidden rounded-xl border border-[var(--line)] border-l-4 {{ $warna['accent'] }} bg-white shadow-2xs transition-colors hover:border-[#0082FF]/60"
                >
                    <div class="p-4">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $warna['badge'] }}">
                                    {{ $agenda->labelJenis() }}
                                </span>
                                <span @class([
                                    'rounded-md border px-2 py-0.5 text-[10px] font-semibold',
                                    'border-emerald-200 bg-emerald-50 text-emerald-800' => $statusJadwal === 'berlangsung',
                                    'border-slate-200 bg-slate-100 text-slate-700' => $statusJadwal === 'mendatang',
                                    'border-slate-200 bg-slate-50 text-slate-500' => $statusJadwal === 'selesai',
                                ])>
                                    {{ match ($statusJadwal) {
                                        'berlangsung' => 'Berlangsung',
                                        'mendatang' => 'Akan Datang',
                                        default => 'Selesai',
                                    } }}
                                </span>
                            </div>

                            <span @class([
                                'rounded-md border px-2 py-0.5 text-[10px] font-semibold',
                                'border-[#FF6600]/25 bg-[#FFF1E6] text-[#C2410C]' => $agenda->divisi !== null,
                                'border-[var(--line)] bg-[var(--bg)] text-[var(--ink-muted)]' => $agenda->divisi === null,
                            ])>
                                {{ $agenda->divisi ? 'Divisi '.$agenda->divisi->nama : 'Seluruh Biro' }}
                            </span>
                        </div>

                        <div class="mt-2.5 flex items-start justify-between gap-2">
                            <h3 class="text-sm font-bold leading-snug text-[var(--ink)]">
                                {{ $agenda->judul }}
                            </h3>
                            @if ($sayaDitunjuk)
                                <span class="shrink-0 rounded-md bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold text-white">
                                    Anda Ditunjuk
                                </span>
                            @endif
                        </div>

                        <dl class="mt-3 space-y-1.5 rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-[var(--ink-muted)]">Jadwal</dt>
                                <dd class="font-mono-num text-right font-semibold text-[var(--ink)]">
                                    {{ $agenda->waktu_mulai?->format('d M Y, H:i') }}&ndash;{{ $agenda->waktu_selesai?->format('H:i') }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-[var(--ink-muted)]">Ruangan</dt>
                                <dd class="truncate font-semibold text-[var(--ink)]">{{ $agenda->lokasi }}</dd>
                            </div>
                            @if ($agenda->perlu_pendaftaran)
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-[var(--ink-muted)]">Pendaftar</dt>
                                    <dd class="font-mono-num font-bold text-[#0060BF]">
                                        {{ $agenda->pendaftar_aktif_count ?? 0 }}{{ $agenda->kuota_peserta ? ' / '.$agenda->kuota_peserta : ' orang' }}
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        {{-- Chip Anggota Ditunjuk --}}
                        <div class="mt-3">
                            <p class="text-[11px] font-semibold text-[var(--ink-muted)]">
                                Anggota Ditunjuk ({{ $agenda->anggotaDitunjuk->count() }})
                            </p>
                            @if ($agenda->anggotaDitunjuk->isEmpty())
                                <p class="mt-1 text-[11px] text-[var(--ink-muted)]">Tidak ada penunjukan khusus</p>
                            @else
                                <div class="mt-1.5 flex flex-wrap gap-1">
                                    @foreach ($agenda->anggotaDitunjuk->take(4) as $pesertaTag)
                                        <span @class([
                                            'rounded border px-1.5 py-0.5 text-[11px] font-semibold',
                                            'border-[#FF6600]/30 bg-[#FFF1E6] text-[#C2410C]' => $pesertaTag->id === $user->id,
                                            'border-[#0082FF]/20 bg-[#E6F2FF] text-[#0060BF]' => $pesertaTag->id !== $user->id,
                                        ])>
                                            {{ '@' . $pesertaTag->name }}
                                        </span>
                                    @endforeach
                                    @if ($agenda->anggotaDitunjuk->count() > 4)
                                        <span class="rounded border border-[var(--line)] bg-[var(--bg)] px-1.5 py-0.5 text-[11px] font-semibold text-[var(--ink-muted)]">
                                            +{{ $agenda->anggotaDitunjuk->count() - 4 }} lagi
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 border-t border-[var(--line)] bg-[var(--bg)]/45 px-4 py-2.5">
                        <button
                            type="button"
                            data-modal-target="modal-detail-agenda-{{ $agenda->id }}"
                            class="inline-flex h-8 flex-1 cursor-pointer items-center justify-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                        >
                            Detail
                        </button>

                        @if ($agenda->perlu_pendaftaran && $statusJadwal !== 'selesai')
                            @if ($sayaTerdaftar)
                                <form method="POST" action="{{ route('agenda.batal-daftar', $agenda) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex h-8 cursor-pointer items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 text-xs font-semibold text-emerald-800 transition-colors hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700"
                                    >
                                        Terdaftar (Batal)
                                    </button>
                                </form>
                            @elseif ($kuotaPenuh)
                                <span class="inline-flex h-8 items-center rounded-lg border border-slate-200 bg-slate-100 px-2.5 text-xs font-semibold text-slate-500">
                                    Penuh
                                </span>
                            @else
                                <form method="POST" action="{{ route('agenda.daftar', $agenda) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex h-8 cursor-pointer items-center justify-center rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                                    >
                                        Daftar
                                    </button>
                                </form>
                            @endif
                        @endif

                        @if ($bisaKelolaAbsensi)
                            <a
                                href="{{ route('absensi.index', ['agenda_id' => $agenda->id]) }}"
                                class="inline-flex h-8 items-center justify-center rounded-lg border border-[#0082FF]/25 bg-[#E6F2FF] px-2.5 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:bg-[#0082FF] hover:text-white"
                            >
                                Presensi &rarr;
                            </a>
                        @endif

                        @if ($bisaEditBaris)
                            <button
                                type="button"
                                data-modal-target="modal-edit-agenda-{{ $agenda->id }}"
                                class="inline-flex h-8 cursor-pointer items-center justify-center rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#E6F2FF]"
                            >
                                Ubah
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Tampilan Data Table --}}
        <div x-show="modeTampil === 'tabel'" x-cloak class="overflow-x-auto">
            <table class="w-full min-w-[660px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-[var(--line)] bg-[var(--bg)]/70 text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">
                        <th class="px-5 py-3">Agenda &amp; Cakupan</th>
                        <th class="px-3 py-3">Waktu &amp; Ruangan</th>
                        <th class="px-3 py-3">Status &amp; Tag</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--line)]">
                    @foreach ($daftarAgendaBulan as $agenda)
                        @php
                            $statusJadwal = $agenda->statusJadwal();
                            $warna = $gayaJenis($agenda->jenis);
                            $sayaDitunjuk = $agenda->anggotaDitunjuk->contains('id', $user->id);
                            $bisaEditBaris = $bisaKelolaAgenda && ($bisaLintasDivisi || $agenda->divisi_id === $user->divisi_id);
                        @endphp
                        <tr
                            data-jadwal-status="{{ $statusJadwal }}"
                            x-show="tabJadwal === 'semua' || tabJadwal === $el.dataset.jadwalStatus"
                            class="transition-colors hover:bg-[var(--bg)]/60"
                        >
                            <td class="px-5 py-3.5 align-middle">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $warna['badge'] }}">
                                        {{ $agenda->labelJenis() }}
                                    </span>
                                    <span class="rounded-md border border-[var(--line)] bg-[var(--bg)] px-2 py-0.5 text-[10px] font-semibold text-[var(--ink-muted)]">
                                        {{ $agenda->divisi ? 'Divisi '.$agenda->divisi->nama : 'Seluruh Biro' }}
                                    </span>
                                </div>
                                <p class="mt-1.5 text-sm font-bold text-[var(--ink)]">{{ $agenda->judul }}</p>
                            </td>

                            <td class="px-3 py-3.5 align-middle">
                                <p class="font-mono-num font-semibold text-[var(--ink)]">
                                    {{ $agenda->waktu_mulai?->format('d M Y, H:i') }}&ndash;{{ $agenda->waktu_selesai?->format('H:i') }} WIB
                                </p>
                                <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">{{ $agenda->lokasi }}</p>
                            </td>

                            <td class="px-3 py-3.5 align-middle">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span @class([
                                        'rounded-md border px-2 py-0.5 text-[10px] font-semibold',
                                        'border-emerald-200 bg-emerald-50 text-emerald-800' => $statusJadwal === 'berlangsung',
                                        'border-slate-200 bg-slate-100 text-slate-700' => $statusJadwal === 'mendatang',
                                        'border-slate-200 bg-slate-50 text-slate-500' => $statusJadwal === 'selesai',
                                    ])>
                                        {{ match ($statusJadwal) {
                                            'berlangsung' => 'Berlangsung',
                                            'mendatang' => 'Akan Datang',
                                            default => 'Selesai',
                                        } }}
                                    </span>
                                    @if ($sayaDitunjuk)
                                        <span class="rounded-md bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold text-white">
                                            Anda Ditunjuk
                                        </span>
                                    @endif
                                    @if ($agenda->anggotaDitunjuk->isNotEmpty())
                                        <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                            ({{ $agenda->anggotaDitunjuk->count() }} ditunjuk)
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-3.5 text-right align-middle">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        data-modal-target="modal-detail-agenda-{{ $agenda->id }}"
                                        class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                                    >
                                        Detail
                                    </button>
                                    @if ($bisaEditBaris)
                                        <button
                                            type="button"
                                            data-modal-target="modal-edit-agenda-{{ $agenda->id }}"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#E6F2FF]"
                                        >
                                            Ubah
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
