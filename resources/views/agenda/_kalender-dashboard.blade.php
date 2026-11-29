@php
    $ruteDashboard = request()->route()?->getName() ?: 'dashboard';
    $hariHeaderDash = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    $gayaJenisDash = static function (?string $jenis): array {
        return match ($jenis ?? 'rapat') {
            'rapat' => [
                'chip' => 'border-[#0082FF]/25 bg-[#0082FF]/10 text-[#0060BF] hover:bg-[#0082FF]/18',
                'badge' => 'bg-[#0082FF]/12 text-[#0060BF]',
            ],
            'kegiatan' => [
                'chip' => 'border-[#FF6600]/25 bg-[#FF6600]/10 text-[#C2410C] hover:bg-[#FF6600]/18',
                'badge' => 'bg-[#FF6600]/12 text-[#C2410C]',
            ],
            'pelatihan' => [
                'chip' => 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100',
                'badge' => 'bg-emerald-100 text-emerald-800',
            ],
            'evaluasi' => [
                'chip' => 'border-indigo-200 bg-indigo-50 text-indigo-800 hover:bg-indigo-100',
                'badge' => 'bg-indigo-100 text-indigo-800',
            ],
            default => [
                'chip' => 'border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200',
                'badge' => 'bg-slate-100 text-slate-700',
            ],
        };
    };

    $kumpulanAgendaDashModal = collect($kalenderAgendaByTanggal ?? [])
        ->flatten(1)
        ->merge($kalenderAgendaTerdekat ?? collect())
        ->unique('id')
        ->values();
@endphp

<section class="grid gap-6 lg:grid-cols-12">
    {{-- Kalender Bulanan Mini --}}
    <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6 lg:col-span-8">
        <div class="flex flex-col justify-between gap-3 border-b border-[var(--line)] pb-4 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-base font-bold text-[var(--ink)]">Kalender Kegiatan</h2>
                <p class="text-xs text-[var(--ink-muted)]">
                    Klik item agenda pada tanggal untuk melihat jam, ruangan, dan anggota yang ditunjuk.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route($ruteDashboard, ['bulan' => $kalenderBulanSebelumnya]) }}"
                    aria-label="Bulan sebelumnya"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--line)] bg-[var(--bg)] text-xs font-bold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    &larr;
                </a>
                <span class="min-w-[125px] text-center text-xs font-bold text-[var(--ink)] sm:text-sm">
                    {{ $kalenderLabelBulan }}
                </span>
                <a
                    href="{{ route($ruteDashboard, ['bulan' => $kalenderBulanBerikutnya]) }}"
                    aria-label="Bulan berikutnya"
                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-[var(--line)] bg-[var(--bg)] text-xs font-bold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    &rarr;
                </a>
                <a
                    href="{{ route('agenda.index', ['bulan' => $kalenderBulanAktif]) }}"
                    class="inline-flex h-8 items-center rounded-lg bg-[#0082FF]/10 px-3 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:bg-[#0082FF] hover:text-white"
                >
                    {{ $kalenderBisaKelolaAgenda ? 'Kelola Agenda' : 'Kalender Penuh' }} &rarr;
                </a>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <div class="min-w-[560px] overflow-hidden rounded-xl border border-[var(--line)]">
                <div class="grid grid-cols-7 border-b border-[var(--line)] bg-[var(--bg)]">
                    @foreach ($hariHeaderDash as $namaHari)
                        <div class="px-1.5 py-2 text-center text-[10px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                            {{ $namaHari }}
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 divide-x divide-y divide-[var(--line)] bg-white">
                    @foreach ($kalenderHari as $sel)
                        @php
                            $agendaSel = $kalenderAgendaByTanggal[$sel['kunci']] ?? [];
                        @endphp
                        <div @class([
                            'flex min-h-[84px] flex-col gap-1 p-1.5',
                            'bg-slate-50/70 text-slate-400' => ! $sel['dalamBulan'],
                            'bg-[#0082FF]/[0.04]' => $sel['hariIni'],
                        ])>
                            <span @class([
                                'font-mono-num inline-flex h-5 w-fit min-w-5 items-center justify-center rounded-md px-1 text-[11px] font-bold',
                                'bg-[#0082FF] text-white' => $sel['hariIni'],
                                'text-[var(--ink)]' => ! $sel['hariIni'] && $sel['dalamBulan'],
                                'text-slate-400' => ! $sel['hariIni'] && ! $sel['dalamBulan'],
                            ])>
                                {{ $sel['tanggal']->day }}
                            </span>

                            <div class="space-y-1">
                                @foreach (array_slice($agendaSel, 0, 2) as $itemDash)
                                    @php
                                        $warnaDash = $gayaJenisDash($itemDash->jenis);
                                        $sayaDitunjukDash = $itemDash->anggotaDitunjuk->contains('id', $user->id);
                                    @endphp
                                    <button
                                        type="button"
                                        data-dash-modal-target="modal-dash-agenda-{{ $itemDash->id }}"
                                        class="flex w-full cursor-pointer items-center gap-1 rounded-md border px-1 py-0.5 text-left text-[10px] font-semibold transition-colors {{ $warnaDash['chip'] }}"
                                        title="{{ $itemDash->judul }} ({{ $itemDash->waktu_mulai?->format('H:i') }} · {{ $itemDash->lokasi }})"
                                    >
                                        @if ($sayaDitunjukDash)
                                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-[#FF6600]"></span>
                                        @endif
                                        <span class="font-mono-num shrink-0 opacity-80">{{ $itemDash->waktu_mulai?->format('H:i') }}</span>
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
        </div>
    </div>

    {{-- Agenda Terdekat --}}
    <div class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6 lg:col-span-4">
        <div>
            <div class="flex items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                <div>
                    <h2 class="text-base font-bold text-[var(--ink)]">Agenda Terdekat</h2>
                    <p class="text-xs text-[var(--ink-muted)]">Jadwal kegiatan &amp; rapat yang akan datang.</p>
                </div>
                <span class="font-mono-num rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-xs font-bold text-[#0060BF]">
                    {{ $kalenderAgendaTerdekat->count() }}
                </span>
            </div>

            @if ($kalenderAgendaTerdekat->isEmpty())
                <div class="py-10 text-center">
                    <p class="text-sm font-semibold text-[var(--ink)]">Belum ada agenda mendatang</p>
                    <p class="mt-1 text-xs text-[var(--ink-muted)]">
                        {{ $kalenderBisaKelolaAgenda ? 'Tambahkan rapat atau kegiatan melalui halaman Kalender Agenda.' : 'Jadwal rapat dan kegiatan akan tampil otomatis di sini.' }}
                    </p>
                </div>
            @else
                <div class="mt-4 space-y-3">
                    @foreach ($kalenderAgendaTerdekat as $agendaDekat)
                        @php
                            $warnaDekat = $gayaJenisDash($agendaDekat->jenis);
                            $sayaDitunjukDekat = $agendaDekat->anggotaDitunjuk->contains('id', $user->id);
                        @endphp
                        <button
                            type="button"
                            data-dash-modal-target="modal-dash-agenda-{{ $agendaDekat->id }}"
                            class="block w-full cursor-pointer rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 p-3.5 text-left transition-colors hover:border-[#0082FF] hover:bg-white"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $warnaDekat['badge'] }}">
                                    {{ $agendaDekat->labelJenis() }}
                                </span>
                                @if ($sayaDitunjukDekat)
                                    <span class="rounded-full bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold text-white">
                                        Anda Ditunjuk
                                    </span>
                                @endif
                            </div>

                            <p class="mt-2 truncate text-sm font-bold text-[var(--ink)]">{{ $agendaDekat->judul }}</p>
                            <p class="font-mono-num mt-1 text-[11px] text-[var(--ink-muted)]">
                                {{ $agendaDekat->waktu_mulai?->format('d M Y, H:i') }}&ndash;{{ $agendaDekat->waktu_selesai?->format('H:i') }} WIB
                            </p>
                            <p class="mt-0.5 truncate text-[11px] text-[var(--ink-muted)]">
                                Ruangan: <span class="font-semibold text-[var(--ink)]">{{ $agendaDekat->lokasi }}</span>
                            </p>

                            @if ($agendaDekat->anggotaDitunjuk->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @foreach ($agendaDekat->anggotaDitunjuk->take(2) as $tagDekat)
                                        <span class="rounded bg-[#0082FF]/10 px-1.5 py-0.5 text-[10px] font-semibold text-[#0060BF]">
                                            {{ '@' . $tagDekat->name }}
                                        </span>
                                    @endforeach
                                    @if ($agendaDekat->anggotaDitunjuk->count() > 2)
                                        <span class="rounded bg-[var(--surface-muted)] px-1.5 py-0.5 text-[10px] font-semibold text-[var(--ink-muted)]">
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

        <div class="mt-4 border-t border-[var(--line)] pt-3">
            <a
                href="{{ route('agenda.index', ['bulan' => $kalenderBulanAktif]) }}"
                class="inline-flex h-9 w-full items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)] text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:border-[#0082FF] hover:bg-white"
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
        class="dash-agenda-modal fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="dash-modal-judul-{{ $agendaModal->id }}"
    >
        <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-[var(--line)] bg-white p-6 shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $warnaModal['badge'] }}">
                            {{ $agendaModal->labelJenis() }}
                        </span>
                        <span class="rounded-full bg-[var(--surface-muted)] px-2.5 py-0.5 text-[10px] font-semibold text-[var(--ink-muted)]">
                            {{ $agendaModal->divisi ? 'Divisi '.$agendaModal->divisi->nama : 'Seluruh Biro' }}
                        </span>
                        @if ($sayaDitunjukModal)
                            <span class="rounded-full bg-[#FF6600] px-2.5 py-0.5 text-[10px] font-bold text-white">
                                Anda Ditunjuk
                            </span>
                        @endif
                    </div>
                    <h3 id="dash-modal-judul-{{ $agendaModal->id }}" class="mt-2 text-lg font-bold text-[var(--ink)]">
                        {{ $agendaModal->judul }}
                    </h3>
                </div>

                <button
                    type="button"
                    data-dash-modal-close
                    aria-label="Tutup popup agenda"
                    class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <dl class="mt-4 space-y-2 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-4 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[var(--ink-muted)]">Tanggal &amp; Jam</dt>
                    <dd class="font-mono-num font-bold text-[var(--ink)]">
                        {{ $agendaModal->waktu_mulai?->format('d M Y, H:i') }} &ndash; {{ $agendaModal->waktu_selesai?->format('H:i') }} WIB
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[var(--ink-muted)]">Ruangan / Lokasi</dt>
                    <dd class="font-semibold text-[var(--ink)]">{{ $agendaModal->lokasi }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[var(--ink-muted)]">Dibuat Oleh</dt>
                    <dd class="font-medium text-[var(--ink)]">{{ $agendaModal->nama_pembuat_snapshot ?? $agendaModal->pembuat?->name ?? '-' }}</dd>
                </div>
            </dl>

            @if ($agendaModal->deskripsi)
                <div class="mt-4">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Catatan</p>
                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-[var(--ink)]">{{ $agendaModal->deskripsi }}</p>
                </div>
            @endif

            <div class="mt-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                    Anggota yang Ditunjuk ({{ $agendaModal->anggotaDitunjuk->count() }})
                </p>
                @if ($agendaModal->anggotaDitunjuk->isEmpty())
                    <p class="mt-1.5 text-xs text-[var(--ink-muted)]">Belum ada anggota ditunjuk secara khusus.</p>
                @else
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($agendaModal->anggotaDitunjuk as $pesertaModal)
                            <span @class([
                                'inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold',
                                'bg-[#FF6600]/15 text-[#C2410C]' => $pesertaModal->id === $user->id,
                                'bg-[#0082FF]/10 text-[#0060BF]' => $pesertaModal->id !== $user->id,
                            ])>
                                {{ '@' . $pesertaModal->name }}
                                @if ($pesertaModal->divisi)
                                    <span class="opacity-70">({{ $pesertaModal->divisi->kode }})</span>
                                @endif
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-5 flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                <button type="button" data-dash-modal-close class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                    Tutup
                </button>
                <a
                    href="{{ route('agenda.index', ['bulan' => $agendaModal->waktu_mulai?->format('Y-m') ?? $kalenderBulanAktif]) }}"
                    class="btn-primary inline-flex h-9 items-center px-4 text-xs font-semibold no-underline"
                >
                    {{ $kalenderBisaKelolaAgenda ? 'Kelola di Halaman Agenda' : 'Buka Halaman Agenda' }} &rarr;
                </a>
            </div>
        </div>
    </div>
@endforeach

<script>
    document.addEventListener('DOMContentLoaded', function () {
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
                const modal = btn.closest('.dash-agenda-modal');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        });

        document.querySelectorAll('.dash-agenda-modal').forEach(function (modal) {
            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        });
    });
</script>
