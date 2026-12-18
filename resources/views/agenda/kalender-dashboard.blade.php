@php
    $ruteDashboard = request()->route()?->getName() ?: 'dashboard';
    $hariHeaderDash = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    $gayaJenisDash = static function (?string $jenis): array {
        return match ($jenis ?? 'rapat') {
            'rapat' => [
                'chip' => 'border-[#0082FF]/25 bg-[#E6F2FF] text-[#0060BF] hover:border-[#0082FF]',
                'badge' => 'border border-[#0082FF]/20 bg-[#E6F2FF] text-[#0060BF]',
                'dot' => 'bg-[#0082FF]',
            ],
            'kegiatan' => [
                'chip' => 'border-[#FF6600]/25 bg-[#FFF1E6] text-[#C2410C] hover:border-[#FF6600]',
                'badge' => 'border border-[#FF6600]/25 bg-[#FFF1E6] text-[#C2410C]',
                'dot' => 'bg-[#FF6600]',
            ],
            'pelatihan' => [
                'chip' => 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:border-emerald-400',
                'badge' => 'border border-emerald-200 bg-emerald-50 text-emerald-800',
                'dot' => 'bg-emerald-600',
            ],
            'evaluasi' => [
                'chip' => 'border-indigo-200 bg-indigo-50 text-indigo-800 hover:border-indigo-400',
                'badge' => 'border border-indigo-200 bg-indigo-50 text-indigo-800',
                'dot' => 'bg-indigo-600',
            ],
            default => [
                'chip' => 'border-slate-200 bg-slate-100 text-slate-700 hover:border-slate-400',
                'badge' => 'border border-slate-200 bg-slate-100 text-slate-700',
                'dot' => 'bg-slate-500',
            ],
        };
    };

    $kumpulanAgendaDashModal = collect($kalenderAgendaByTanggal ?? [])
        ->flatten(1)
        ->merge($kalenderAgendaTerdekat ?? collect())
        ->unique('id')
        ->values();
@endphp

<section class="grid gap-5 sm:gap-6 xl:grid-cols-12">
    {{-- Kalender Bulanan Responsif (shadcn/ui Calendar Widget) --}}
    <div class="min-w-0 overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs xl:col-span-8">
        <div class="flex flex-col gap-3 border-b border-[var(--line)] px-4 py-3.5 sm:px-5 md:flex-row md:items-center md:justify-between">
            <div class="min-w-0">
                <h2 class="text-sm font-bold text-[var(--ink)] sm:text-base">Kalender Kegiatan</h2>
                <p class="text-xs text-[var(--ink-muted)]">
                    Pilih agenda atau tanggal bertitik untuk melihat ruangan, jam, dan anggota yang ditunjuk.
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 sm:justify-start">
                <div class="inline-flex items-center rounded-lg border border-[var(--line)] bg-[var(--bg)] p-0.5">
                    <a
                        href="{{ route($ruteDashboard, ['bulan' => $kalenderBulanSebelumnya]) }}"
                        aria-label="Bulan sebelumnya"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-xs font-bold text-[var(--ink)] no-underline transition-colors hover:bg-white hover:text-[#0060BF]"
                    >
                        &larr;
                    </a>
                    <span class="min-w-[116px] px-2 text-center text-xs font-bold text-[var(--ink)] sm:min-w-[128px]">
                        {{ $kalenderLabelBulan }}
                    </span>
                    <a
                        href="{{ route($ruteDashboard, ['bulan' => $kalenderBulanBerikutnya]) }}"
                        aria-label="Bulan berikutnya"
                        class="inline-flex h-7 w-7 items-center justify-center rounded-md text-xs font-bold text-[var(--ink)] no-underline transition-colors hover:bg-white hover:text-[#0060BF]"
                    >
                        &rarr;
                    </a>
                </div>

                <a
                    href="{{ route('agenda.index', ['bulan' => $kalenderBulanAktif]) }}"
                    class="inline-flex h-8 items-center gap-1 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    <span>{{ $kalenderBisaKelolaAgenda ? 'Kelola Agenda' : 'Kalender Penuh' }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </div>

        <div class="p-4 sm:p-5">
            {{-- Grid Kalender 7 Kolom Penuh Tanpa Overflow --}}
            <div class="overflow-hidden rounded-lg border border-[var(--line)]">
                <div class="grid grid-cols-7 border-b border-[var(--line)] bg-[var(--bg)]/80">
                    @foreach ($hariHeaderDash as $namaHari)
                        <div class="px-1 py-2 text-center text-[10px] font-bold uppercase tracking-wider text-[var(--ink-muted)] sm:px-1.5">
                            {{ $namaHari }}
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 divide-x divide-y divide-[var(--line)] bg-white">
                    @foreach ($kalenderHari as $sel)
                        @php
                            $agendaSel = $kalenderAgendaByTanggal[$sel['kunci']] ?? [];
                            $adaAgendaSel = count($agendaSel) > 0;
                        @endphp
                        <div @class([
                            'min-w-0 flex min-h-[56px] flex-col gap-1 p-1 sm:min-h-[84px] sm:p-1.5',
                            'bg-slate-50/75 text-slate-400' => ! $sel['dalamBulan'],
                            'bg-[#E6F2FF]/35' => $sel['hariIni'],
                        ])>
                            @if ($adaAgendaSel)
                                <button
                                    type="button"
                                    data-dash-day-target="dash-day-items-{{ $sel['kunci'] }}"
                                    data-dash-day-label="{{ $sel['tanggal']->format('d M Y') }}"
                                    class="flex w-full cursor-pointer flex-col items-center gap-1 rounded-md p-0.5 text-center transition-colors hover:bg-[#E6F2FF] sm:hidden"
                                    aria-label="Lihat agenda {{ $sel['tanggal']->format('d M Y') }}"
                                >
                                    <span @class([
                                        'font-mono-num inline-flex h-5 min-w-5 items-center justify-center rounded px-1 text-[11px] font-bold',
                                        'bg-[#0082FF] text-white' => $sel['hariIni'],
                                        'text-[var(--ink)]' => ! $sel['hariIni'] && $sel['dalamBulan'],
                                        'text-slate-400' => ! $sel['hariIni'] && ! $sel['dalamBulan'],
                                    ])>
                                        {{ $sel['tanggal']->day }}
                                    </span>
                                    <span class="flex flex-wrap items-center justify-center gap-0.5">
                                        @foreach (array_slice($agendaSel, 0, 3) as $dotAgenda)
                                            @php
                                                $warnaDot = $gayaJenisDash($dotAgenda->jenis);
                                                $dotDitunjuk = $dotAgenda->anggotaDitunjuk->contains('id', $user->id);
                                            @endphp
                                            <span class="h-1.5 w-1.5 rounded-full {{ $dotDitunjuk ? 'bg-[#FF6600]' : $warnaDot['dot'] }}"></span>
                                        @endforeach
                                    </span>
                                </button>
                            @else
                                <div class="flex flex-col items-center sm:hidden">
                                    <span @class([
                                        'font-mono-num inline-flex h-5 min-w-5 items-center justify-center rounded px-1 text-[11px] font-bold',
                                        'bg-[#0082FF] text-white' => $sel['hariIni'],
                                        'text-[var(--ink)]' => ! $sel['hariIni'] && $sel['dalamBulan'],
                                        'text-slate-400' => ! $sel['hariIni'] && ! $sel['dalamBulan'],
                                    ])>
                                        {{ $sel['tanggal']->day }}
                                    </span>
                                </div>
                            @endif

                            {{-- Tampilan Tanggal + Chip Agenda untuk layar sm+ --}}
                            <span @class([
                                'font-mono-num hidden h-5 w-fit min-w-5 items-center justify-center rounded px-1 text-[11px] font-bold sm:inline-flex',
                                'bg-[#0082FF] text-white' => $sel['hariIni'],
                                'text-[var(--ink)]' => ! $sel['hariIni'] && $sel['dalamBulan'],
                                'text-slate-400' => ! $sel['hariIni'] && ! $sel['dalamBulan'],
                            ])>
                                {{ $sel['tanggal']->day }}
                            </span>

                            <div class="hidden space-y-1 sm:block">
                                @foreach (array_slice($agendaSel, 0, 2) as $itemDash)
                                    @php
                                        $warnaDash = $gayaJenisDash($itemDash->jenis);
                                        $sayaDitunjukDash = $itemDash->anggotaDitunjuk->contains('id', $user->id);
                                    @endphp
                                    <button
                                        type="button"
                                        data-dash-modal-target="modal-dash-agenda-{{ $itemDash->id }}"
                                        class="flex w-full cursor-pointer items-center gap-1 rounded border px-1 py-0.5 text-left text-[10px] font-semibold transition-colors {{ $warnaDash['chip'] }}"
                                        title="{{ $itemDash->judul }} ({{ $itemDash->waktu_mulai?->format('H:i') }} · {{ $itemDash->lokasi }})"
                                    >
                                        @if ($sayaDitunjukDash)
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#FF6600]"></span>
                                        @endif
                                        <span class="font-mono-num shrink-0 opacity-85">{{ $itemDash->waktu_mulai?->format('H:i') }}</span>
                                        <span class="min-w-0 flex-1 truncate">{{ $itemDash->judul }}</span>
                                    </button>
                                @endforeach

                                @if (count($agendaSel) > 2)
                                    <p class="px-1 text-[10px] font-semibold text-[var(--ink-muted)]">
                                        +{{ count($agendaSel) - 2 }} lagi
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Panel Pilihan Tanggal Mobile (< sm) --}}
            <div class="mt-3 sm:hidden">
                @if (collect($kalenderAgendaByTanggal ?? [])->isNotEmpty())
                    <div id="dash-mobile-agenda-panel" class="hidden rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 p-3">
                        <div class="flex items-center justify-between gap-2 border-b border-[var(--line)] pb-2">
                            <p class="text-xs font-bold text-[var(--ink)]">
                                Agenda <span id="dash-mobile-agenda-date" class="text-[#0060BF]"></span>
                            </p>
                            <button
                                type="button"
                                id="dash-mobile-agenda-close"
                                class="cursor-pointer text-[11px] font-semibold text-[var(--ink-muted)] hover:text-[var(--ink)]"
                            >
                                Tutup
                            </button>
                        </div>

                        <div class="mt-2.5">
                            @foreach ($kalenderAgendaByTanggal as $kunciTanggal => $itemsTanggal)
                                <div id="dash-day-items-{{ $kunciTanggal }}" class="dash-day-items hidden space-y-2">
                                    @foreach ($itemsTanggal as $itemMobile)
                                        @php
                                            $warnaMobile = $gayaJenisDash($itemMobile->jenis);
                                        @endphp
                                        <button
                                            type="button"
                                            data-dash-modal-target="modal-dash-agenda-{{ $itemMobile->id }}"
                                            class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg border bg-white px-3 py-2 text-left text-xs transition-colors hover:border-[#0082FF] {{ $warnaMobile['chip'] }}"
                                        >
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate font-bold text-[var(--ink)]">{{ $itemMobile->judul }}</span>
                                                <span class="font-mono-num block text-[11px] text-[var(--ink-muted)]">
                                                    {{ $itemMobile->waktu_mulai?->format('H:i') }}&ndash;{{ $itemMobile->waktu_selesai?->format('H:i') }} &middot; {{ $itemMobile->lokasi }}
                                                </span>
                                            </span>
                                            <span class="shrink-0 text-[11px] font-semibold text-[#0060BF]">Detail &rarr;</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <p id="dash-mobile-agenda-hint" class="mt-2 text-center text-[11px] text-[var(--ink-muted)]">
                        Ketuk tanggal bertitik warna untuk melihat daftar agenda pada hari tersebut.
                    </p>
                @endif
            </div>
        </div>
    </div>

    {{-- Panel Agenda Terdekat --}}
    <div class="flex min-w-0 flex-col justify-between overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs xl:col-span-4">
        <div>
            <div class="flex items-center justify-between gap-2 border-b border-[var(--line)] px-4 py-3.5 sm:px-5">
                <div class="min-w-0">
                    <h2 class="text-sm font-bold text-[var(--ink)] sm:text-base">Agenda Terdekat</h2>
                    <p class="text-xs text-[var(--ink-muted)]">Jadwal kegiatan &amp; rapat yang akan datang.</p>
                </div>
                <span class="font-mono-num shrink-0 rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2 py-0.5 text-xs font-bold text-[#0060BF]">
                    {{ $kalenderAgendaTerdekat->count() }}
                </span>
            </div>

            @if ($kalenderAgendaTerdekat->isEmpty())
                <div class="px-4 py-12 text-center">
                    <p class="text-sm font-semibold text-[var(--ink)]">Belum ada agenda mendatang</p>
                    <p class="mt-1 text-xs text-[var(--ink-muted)]">
                        {{ $kalenderBisaKelolaAgenda ? 'Tambahkan rapat atau kegiatan melalui halaman Kalender Agenda.' : 'Jadwal rapat dan kegiatan akan tampil otomatis di sini.' }}
                    </p>
                </div>
            @else
                <div class="divide-y divide-[var(--line)]">
                    @foreach ($kalenderAgendaTerdekat as $agendaDekat)
                        @php
                            $warnaDekat = $gayaJenisDash($agendaDekat->jenis);
                            $sayaDitunjukDekat = $agendaDekat->anggotaDitunjuk->contains('id', $user->id);
                        @endphp
                        <button
                            type="button"
                            data-dash-modal-target="modal-dash-agenda-{{ $agendaDekat->id }}"
                            class="group block w-full cursor-pointer px-4 py-3.5 text-left transition-colors hover:bg-[var(--bg)]/70 sm:px-5"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $warnaDekat['badge'] }}">
                                    {{ $agendaDekat->labelJenis() }}
                                </span>
                                @if ($sayaDitunjukDekat)
                                    <span class="rounded-md bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold text-white">
                                        Anda Ditunjuk
                                    </span>
                                @endif
                            </div>

                            <p class="mt-1.5 truncate text-sm font-bold text-[var(--ink)] transition-colors group-hover:text-[#0060BF]">
                                {{ $agendaDekat->judul }}
                            </p>
                            <p class="font-mono-num mt-0.5 text-[11px] text-[var(--ink-muted)]">
                                {{ $agendaDekat->waktu_mulai?->format('d M Y, H:i') }}&ndash;{{ $agendaDekat->waktu_selesai?->format('H:i') }} WIB
                            </p>
                            <p class="mt-0.5 truncate text-[11px] text-[var(--ink-muted)]">
                                Ruangan: <span class="font-semibold text-[var(--ink)]">{{ $agendaDekat->lokasi }}</span>
                            </p>

                            @if ($agendaDekat->anggotaDitunjuk->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @foreach ($agendaDekat->anggotaDitunjuk->take(2) as $tagDekat)
                                        <span class="rounded border border-[#0082FF]/20 bg-[#E6F2FF] px-1.5 py-0.5 text-[10px] font-semibold text-[#0060BF]">
                                            {{ '@' . $tagDekat->name }}
                                        </span>
                                    @endforeach
                                    @if ($agendaDekat->anggotaDitunjuk->count() > 2)
                                        <span class="rounded border border-[var(--line)] bg-[var(--bg)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--ink-muted)]">
                                            +{{ $agendaDekat->anggotaDitunjuk->count() - 2 }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="border-t border-[var(--line)] bg-[var(--bg)]/45 p-3.5">
            <a
                href="{{ route('agenda.index', ['bulan' => $kalenderBulanAktif]) }}"
                class="inline-flex h-9 w-full items-center justify-center rounded-lg border border-[var(--line)] bg-white px-3 text-center text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
            >
                {{ $kalenderBisaKelolaAgenda ? '+ Tambah / Kelola di Halaman Agenda' : 'Lihat Semua di Halaman Agenda' }} &rarr;
            </a>
        </div>
    </div>
</section>

{{-- Modal Detail Agenda Dashboard --}}
@foreach ($kumpulanAgendaDashModal as $agendaModal)
    @php
        $warnaModal = $gayaJenisDash($agendaModal->jenis);
        $sayaDitunjukModal = $agendaModal->anggotaDitunjuk->contains('id', $user->id);
    @endphp
    <div
        id="modal-dash-agenda-{{ $agendaModal->id }}"
        class="dash-agenda-modal fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/55 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="dash-modal-judul-{{ $agendaModal->id }}"
    >
        <div class="max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-xl border border-[var(--line)] bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] px-5 py-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $warnaModal['badge'] }}">
                            {{ $agendaModal->labelJenis() }}
                        </span>
                        <span class="rounded-md border border-[var(--line)] bg-[var(--bg)] px-2 py-0.5 text-[10px] font-semibold text-[var(--ink-muted)]">
                            {{ $agendaModal->divisi ? 'Divisi '.$agendaModal->divisi->nama : 'Seluruh Biro' }}
                        </span>
                        @if ($sayaDitunjukModal)
                            <span class="rounded-md bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold text-white">
                                Anda Ditunjuk
                            </span>
                        @endif
                    </div>
                    <h3 id="dash-modal-judul-{{ $agendaModal->id }}" class="mt-2 break-words text-base font-bold text-[var(--ink)] sm:text-lg">
                        {{ $agendaModal->judul }}
                    </h3>
                </div>

                <button
                    type="button"
                    data-dash-modal-close
                    aria-label="Tutup dialog agenda"
                    class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4 p-5">
                <dl class="divide-y divide-[var(--line)] rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                        <dt class="text-[var(--ink-muted)]">Tanggal &amp; Jam</dt>
                        <dd class="font-mono-num font-bold text-[var(--ink)]">
                            {{ $agendaModal->waktu_mulai?->format('d M Y, H:i') }} &ndash; {{ $agendaModal->waktu_selesai?->format('H:i') }} WIB
                        </dd>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                        <dt class="text-[var(--ink-muted)]">Ruangan / Lokasi</dt>
                        <dd class="break-words font-semibold text-[var(--ink)]">{{ $agendaModal->lokasi }}</dd>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                        <dt class="text-[var(--ink-muted)]">Dibuat Oleh</dt>
                        <dd class="font-medium text-[var(--ink)]">{{ $agendaModal->nama_pembuat_snapshot ?? $agendaModal->pembuat?->name ?? '-' }}</dd>
                    </div>
                </dl>

                @if ($agendaModal->deskripsi)
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Catatan</p>
                        <p class="mt-1 whitespace-pre-line break-words text-xs leading-relaxed text-[var(--ink)]">{{ $agendaModal->deskripsi }}</p>
                    </div>
                @endif

                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                        Anggota yang Ditunjuk ({{ $agendaModal->anggotaDitunjuk->count() }})
                    </p>
                    @if ($agendaModal->anggotaDitunjuk->isEmpty())
                        <p class="mt-1.5 text-xs text-[var(--ink-muted)]">Belum ada anggota ditunjuk secara khusus.</p>
                    @else
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($agendaModal->anggotaDitunjuk as $pesertaModal)
                                <span @class([
                                    'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold',
                                    'border-[#FF6600]/30 bg-[#FFF1E6] text-[#C2410C]' => $pesertaModal->id === $user->id,
                                    'border-[#0082FF]/20 bg-[#E6F2FF] text-[#0060BF]' => $pesertaModal->id !== $user->id,
                                ])>
                                    {{ '@' . $pesertaModal->name }}
                                    @if ($pesertaModal->divisi)
                                        <span class="opacity-75">({{ $pesertaModal->divisi->kode }})</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/45 px-5 py-3.5">
                <button
                    type="button"
                    data-dash-modal-close
                    class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]"
                >
                    Tutup
                </button>
                <a
                    href="{{ route('agenda.index', ['bulan' => $agendaModal->waktu_mulai?->format('Y-m') ?? $kalenderBulanAktif]) }}"
                    class="inline-flex h-9 items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white no-underline shadow-2xs transition-colors hover:bg-[#006AD1]"
                >
                    {{ $kalenderBisaKelolaAgenda ? 'Kelola di Halaman Agenda' : 'Buka Halaman Agenda' }} &rarr;
                </a>
            </div>
        </div>
    </div>
@endforeach

<script>
    document.addEventListener('DOMContentLoaded', function () {
        function closeDashModal(modal) {
            if (!modal) {
                return;
            }
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.querySelectorAll('[data-dash-modal-target]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                const modal = document.getElementById(trigger.getAttribute('data-dash-modal-target'));
                if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }
            });
        });

        document.querySelectorAll('[data-dash-modal-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                closeDashModal(btn.closest('.dash-agenda-modal'));
            });
        });

        document.querySelectorAll('.dash-agenda-modal').forEach(function (modal) {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeDashModal(modal);
                }
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('.dash-agenda-modal.flex').forEach(function (modal) {
                    closeDashModal(modal);
                });
            }
        });

        const mobilePanel = document.getElementById('dash-mobile-agenda-panel');
        const mobileDateLabel = document.getElementById('dash-mobile-agenda-date');
        const mobileHint = document.getElementById('dash-mobile-agenda-hint');
        const mobileClose = document.getElementById('dash-mobile-agenda-close');
        const dayContainers = document.querySelectorAll('.dash-day-items');

        document.querySelectorAll('[data-dash-day-target]').forEach(function (dayBtn) {
            dayBtn.addEventListener('click', function () {
                if (!mobilePanel) {
                    return;
                }
                const targetId = dayBtn.getAttribute('data-dash-day-target');
                const label = dayBtn.getAttribute('data-dash-day-label') || '';

                dayContainers.forEach(function (box) {
                    box.classList.toggle('hidden', box.id !== targetId);
                });

                if (mobileDateLabel) {
                    mobileDateLabel.textContent = label;
                }
                mobilePanel.classList.remove('hidden');
                mobileHint?.classList.add('hidden');
            });
        });

        if (mobileClose && mobilePanel) {
            mobileClose.addEventListener('click', function () {
                mobilePanel.classList.add('hidden');
                mobileHint?.classList.remove('hidden');
            });
        }
    });
</script>
