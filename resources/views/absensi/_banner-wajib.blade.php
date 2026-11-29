@if (($sesiBelumAbsen ?? collect())->isNotEmpty())
    <section class="rounded-2xl border border-[#FF6600]/30 bg-[#FFF7F0] p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FF6600] text-white shadow-sm">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm.75-13a.75.75 0 0 0-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 0 0 0-1.5h-3.25V5Z" clip-rule="evenodd" />
                    </svg>
                </span>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#C2410C]">
                        Presensi Wajib Sedang Dibuka ({{ $sesiBelumAbsen->count() }} Sesi)
                    </p>
                    <p class="mt-0.5 text-sm font-semibold text-[var(--ink)]">
                        @if ($sesiBelumAbsen->first()->agenda !== null)
                            {{ $sesiBelumAbsen->first()->agenda->judul }} &mdash;
                        @endif
                        {{ $sesiBelumAbsen->first()->judul_sesi }}
                    </p>
                    <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                        Batas waktu: {{ $sesiBelumAbsen->first()->waktu_tutup?->format('d M Y, H:i') }} WIB
                    </p>
                </div>
            </div>

            <a
                href="{{ route('absensi.index') }}"
                class="inline-flex h-10 shrink-0 items-center gap-2 rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white no-underline shadow-sm transition-colors hover:bg-[#006AD1]"
            >
                <span>Isi Presensi Sekarang</span>
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                </svg>
            </a>
        </div>
    </section>
@endif
