@if (($sesiBelumAbsen ?? collect())->isNotEmpty())
    @php
        $sesiUtama = $sesiBelumAbsen->first();
    @endphp
    <section
        aria-label="Pemberitahuan presensi aktif"
        class="overflow-hidden rounded-xl border border-[#FF6600]/35 border-l-4 border-l-[#FF6600] bg-white p-4 shadow-2xs sm:p-5"
    >
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div class="flex min-w-0 items-start gap-3.5">
                <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#FFF1E6] text-[#C2410C] ring-1 ring-inset ring-[#FF6600]/25">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                    </svg>
                </span>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-md bg-[#FFF1E6] px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#FF6600]"></span>
                            Sesi Terbuka ({{ $sesiBelumAbsen->count() }})
                        </span>
                        <span class="font-mono-num text-xs font-medium text-[var(--ink-muted)]">
                            Tutup {{ $sesiUtama->waktu_tutup?->format('d M Y, H:i') }} WIB
                        </span>
                    </div>

                    <p class="mt-1 truncate text-sm font-bold text-[var(--ink)]">
                        @if ($sesiUtama->agenda !== null)
                            {{ $sesiUtama->agenda->judul }} &mdash;
                        @endif
                        {{ $sesiUtama->judul_sesi }}
                    </p>
                </div>
            </div>

            <a
                href="{{ route('absensi.index') }}"
                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-[#0B1F3A] px-4 text-xs font-semibold text-white no-underline shadow-2xs transition-colors hover:bg-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <span>Isi Presensi Sekarang</span>
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                </svg>
            </a>
        </div>
    </section>
@endif
