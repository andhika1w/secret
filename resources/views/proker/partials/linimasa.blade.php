@php
    $daftarTahap = $daftarTahap ?? \App\Services\PersetujuanBerjenjangService::TAHAP_PROKER;
    $labelTahapMap = collect($daftarTahap)->pluck('label', 'tahap')->all();
    $ringkasanAlur = implode(' → ', array_column($daftarTahap, 'label'));

    $perPutaran = $persetujuanCollection
        ->toBase()
        ->sortBy('urutan')
        ->groupBy('putaran')
        ->sortKeysDesc();

    $putaranTerbaru = $perPutaran->keys()->first();
    $itemTerbaru = $putaranTerbaru !== null ? $perPutaran->get($putaranTerbaru)->keyBy('tahap') : collect();
    $riwayatLama = $putaranTerbaru !== null ? $perPutaran->except([$putaranTerbaru]) : collect();
@endphp

<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] px-5 py-3.5">
        <div>
            <h2 class="text-sm font-bold text-[var(--ink)]">{{ $judulLinimasa }}</h2>
            <p class="text-xs text-[var(--ink-muted)]">
                Alur berjenjang: {{ $ringkasanAlur }}
            </p>
        </div>
        @if ($putaranTerbaru !== null)
            <span class="font-mono-num inline-flex items-center rounded-full border border-[#0082FF]/25 bg-[#0082FF]/10 px-2.5 py-0.5 text-[11px] font-bold text-[#0082FF]">
                Putaran #{{ $putaranTerbaru }}
            </span>
        @else
            <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                Belum Diajukan
            </span>
        @endif
    </div>

    <div class="p-5">
        <ol @class([
            'grid grid-cols-1 gap-3 md:grid-cols-2',
            'xl:grid-cols-4' => count($daftarTahap) > 2,
        ])>
            @foreach ($daftarTahap as $tahap)
                @php
                    $baris = $itemTerbaru->get($tahap['tahap']);
                    $keputusan = $baris?->keputusan ?? 'belum';
                    $sedangGiliran = $statusSaatIni === $tahap['status_menunggu'];

                    $cardClass = match (true) {
                        $keputusan === 'disetujui' => 'border-emerald-200 bg-emerald-50/70',
                        $keputusan === 'revisi' => 'border-orange-300 bg-orange-50/80',
                        $keputusan === 'ditolak' => 'border-rose-300 bg-rose-50/80',
                        $sedangGiliran => 'border-[#0082FF] bg-[#0082FF]/[0.04] ring-2 ring-[#0082FF]/15',
                        default => 'border-[var(--line)] bg-[var(--surface-muted)]/50',
                    };

                    $badgeClass = match (true) {
                        $keputusan === 'disetujui' => 'bg-emerald-600 text-white',
                        $keputusan === 'revisi' => 'bg-[#FF6600] text-white',
                        $keputusan === 'ditolak' => 'bg-rose-600 text-white',
                        $sedangGiliran => 'bg-[#0082FF] text-white',
                        default => 'bg-slate-200 text-slate-600',
                    };

                    $badgeText = match (true) {
                        $keputusan === 'disetujui' => 'Disetujui',
                        $keputusan === 'revisi' => 'Minta Revisi',
                        $keputusan === 'ditolak' => 'Ditolak',
                        $sedangGiliran => 'Menunggu Keputusan',
                        $keputusan === 'menunggu' => 'Antre',
                        default => 'Belum Dimulai',
                    };
                @endphp

                <li class="flex flex-col justify-between rounded-xl border p-3.5 transition-colors {{ $cardClass }}">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono-num inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-bold {{ $badgeClass }}">
                                {{ $tahap['urutan'] }}
                            </span>
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold {{ $badgeClass }}">
                                {{ $badgeText }}
                            </span>
                        </div>

                        <p class="mt-2.5 text-xs font-bold text-[var(--ink)]">
                            {{ $tahap['label'] }}
                        </p>

                        @if ($baris && $baris->nama_penyetuju_snapshot)
                            <p class="mt-1 text-[11px] font-semibold text-[var(--ink)]">
                                {{ $baris->nama_penyetuju_snapshot }}
                            </p>
                            @if ($baris->jabatan_penyetuju_snapshot)
                                <p class="text-[11px] text-[var(--ink-muted)]">
                                    {{ $baris->jabatan_penyetuju_snapshot }}
                                </p>
                            @endif
                        @elseif ($sedangGiliran)
                            <p class="mt-1 text-[11px] text-[#0082FF]">
                                Sedang dalam antrean peninjauan.
                            </p>
                        @else
                            <p class="mt-1 text-[11px] text-[var(--ink-muted)]">
                                Belum diputuskan.
                            </p>
                        @endif

                        @if ($baris && $baris->catatan)
                            <div class="mt-2.5 rounded-lg border border-black/10 bg-white/90 px-2.5 py-2 text-[11px] leading-relaxed text-[var(--ink)]">
                                <span class="font-semibold text-[var(--ink-muted)]">Catatan:</span>
                                {{ $baris->catatan }}
                            </div>
                        @endif
                    </div>

                    @if ($baris && $baris->diputuskan_pada)
                        <p class="font-mono-num mt-3 border-t border-black/5 pt-2 text-[10px] text-[var(--ink-muted)]">
                            {{ $baris->diputuskan_pada->translatedFormat('d M Y, H:i') }} WIB
                        </p>
                    @endif
                </li>
            @endforeach
        </ol>

        @if ($riwayatLama->isNotEmpty())
            <details class="mt-4 rounded-xl border border-[var(--line)] bg-[var(--surface-muted)]/40">
                <summary class="cursor-pointer select-none px-4 py-2.5 text-xs font-bold text-[var(--ink)] hover:text-[#0082FF]">
                    Riwayat Putaran Sebelumnya ({{ $riwayatLama->count() }} putaran)
                </summary>
                <div class="space-y-3 border-t border-[var(--line)] p-4">
                    @foreach ($riwayatLama as $nomorPutaran => $daftarBaris)
                        <div class="rounded-xl border border-[var(--line)] bg-white p-3.5">
                            <p class="font-mono-num text-xs font-bold text-[var(--ink)]">
                                Putaran #{{ $nomorPutaran }}
                            </p>
                            <div class="mt-2 divide-y divide-[var(--line)]">
                                @foreach ($daftarBaris->sortBy('urutan') as $riwayat)
                                    @if ($riwayat->keputusan !== 'menunggu')
                                        <div class="flex flex-col gap-1 py-2 text-xs sm:flex-row sm:items-start sm:justify-between">
                                            <div>
                                                <span class="font-semibold text-[var(--ink)]">
                                                    {{ $riwayat->urutan }}. {{ $labelTahapMap[$riwayat->tahap] ?? $riwayat->tahap }}
                                                </span>
                                                <span class="text-[var(--ink-muted)]">
                                                    — {{ $riwayat->nama_penyetuju_snapshot ?? '-' }}
                                                    @if ($riwayat->jabatan_penyetuju_snapshot)
                                                        ({{ $riwayat->jabatan_penyetuju_snapshot }})
                                                    @endif
                                                </span>
                                                @if ($riwayat->catatan)
                                                    <p class="mt-0.5 text-[11px] text-[var(--ink-muted)]">
                                                        Catatan: {{ $riwayat->catatan }}
                                                    </p>
                                                @endif
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <span @class([
                                                    'rounded-full px-2 py-0.5 text-[10px] font-bold',
                                                    'bg-emerald-100 text-emerald-700' => $riwayat->keputusan === 'disetujui',
                                                    'bg-orange-100 text-orange-700' => $riwayat->keputusan === 'revisi',
                                                    'bg-rose-100 text-rose-700' => $riwayat->keputusan === 'ditolak',
                                                ])>
                                                    {{ match ($riwayat->keputusan) {
                                                        'disetujui' => 'Disetujui',
                                                        'revisi' => 'Revisi',
                                                        default => 'Ditolak',
                                                    } }}
                                                </span>
                                                @if ($riwayat->diputuskan_pada)
                                                    <span class="font-mono-num text-[10px] text-[var(--ink-muted)]">
                                                        {{ $riwayat->diputuskan_pada->format('d/m/Y H:i') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </div>
</section>
