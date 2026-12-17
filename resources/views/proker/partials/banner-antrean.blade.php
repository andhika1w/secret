@php
    $jumlahAntreanProker = (int) ($antreanProker['jumlah'] ?? 0);
    $modeAntreanProker = $antreanProker['mode'] ?? null;
    $daftarAntreanProker = $antreanProker['daftar'] ?? [];
@endphp

@if ($jumlahAntreanProker > 0 && $modeAntreanProker !== null)
    <section class="rounded-2xl border border-[#FF6600]/35 bg-[#FFF7F0] p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-[#FF6600]/20 pb-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#C2410C]">
                    {{ $modeAntreanProker === 'revisi'
                        ? "Perlu Perbaikan Divisi Anda ({$jumlahAntreanProker} Dokumen)"
                        : "Menunggu Keputusan Anda ({$jumlahAntreanProker} Dokumen)" }}
                </p>
                <h2 class="mt-0.5 text-base font-bold text-[var(--ink)]">
                    {{ $modeAntreanProker === 'revisi'
                        ? 'Proker / LPJ Dikembalikan untuk Revisi'
                        : 'Antrean Persetujuan Proker & LPJ' }}
                </h2>
            </div>

            <a
                href="{{ $modeAntreanProker === 'keputusan' ? route('proker.index', ['giliran_saya' => 1]) : route('proker.index') }}"
                class="inline-flex h-9 shrink-0 cursor-pointer items-center rounded-xl bg-[#FF6600] px-4 text-xs font-semibold text-white no-underline shadow-sm transition-colors duration-200 hover:bg-[#EA580C]"
            >
                {{ $modeAntreanProker === 'keputusan' ? 'Lihat Semua Giliran Saya' : 'Buka Proker & LPJ' }} &rarr;
            </a>
        </div>

        @if ($daftarAntreanProker !== [])
            <div class="mt-3 divide-y divide-[#FF6600]/15">
                @foreach ($daftarAntreanProker as $item)
                    @php
                        /** @var \App\Models\Proker $itemProker */
                        $itemProker = $item['proker'];
                    @endphp
                    <div class="flex flex-col justify-between gap-2 py-2.5 sm:flex-row sm:items-center">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span @class([
                                    'inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider',
                                    'bg-[#0082FF]/15 text-[#0060BF]' => $item['jenis'] === 'Proker',
                                    'bg-[#FF6600]/15 text-[#C2410C]' => $item['jenis'] === 'LPJ',
                                ])>
                                    {{ $item['jenis'] }}
                                </span>
                                <a
                                    href="{{ route('proker.show', $itemProker) }}"
                                    class="truncate text-sm font-bold text-[var(--ink)] no-underline hover:text-[#0082FF]"
                                >
                                    {{ $itemProker->judul }}
                                </a>
                            </div>
                            <p class="mt-0.5 truncate text-xs text-[var(--ink-muted)]">
                                {{ $item['keterangan'] }}
                            </p>
                        </div>

                        <a
                            href="{{ route('proker.show', $itemProker) }}"
                            class="inline-flex h-8 shrink-0 items-center rounded-lg border border-[#FF6600]/35 bg-white px-3 text-xs font-bold text-[#C2410C] no-underline transition-colors hover:bg-[#FF6600] hover:text-white"
                        >
                            {{ $modeAntreanProker === 'revisi' ? 'Perbaiki & Ajukan Ulang' : 'Tinjau & Putuskan' }} &rarr;
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endif
