<section id="faq" aria-labelledby="judul-faq" class="relative scroll-mt-24 space-y-8">
    {{-- Bintang Dekoratif Halus di Margin Desktop --}}
    <svg aria-hidden="true" class="pointer-events-none absolute top-12 -left-8 hidden h-7 w-7 text-[#0082FF]/45 lg:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
        <path d="M12 2L14.4 9.6L22 12L14.4 14.4L12 22L9.6 14.4L2 12L9.6 9.6L12 2Z" />
    </svg>
    <svg aria-hidden="true" class="pointer-events-none absolute right-0 bottom-8 hidden h-7 w-7 text-[#FF6600]/45 lg:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
        <path d="M12 2L14.4 9.6L22 12L14.4 14.4L12 22L9.6 14.4L2 12L9.6 9.6L12 2Z" />
    </svg>

    <x-section-heading
        badge="Pertanyaan Umum"
        accent-word="Pertanyaan"
        title="yang Sering Diajukan"
        heading-id="judul-faq"
        description="Jawaban ringkas seputar pendaftaran anggota, divisi, program kerja, dan akses portal Biro TI."
    />

    @if ($daftarFaq->isEmpty())
        <div class="mx-auto max-w-3xl rounded-2xl border border-dashed border-[var(--line)] bg-white p-10 text-center text-sm text-[var(--ink-muted)] dark:bg-[var(--surface)]">
            Belum ada daftar pertanyaan umum saat ini.
        </div>
    @else
        {{-- Kartu Akordeon Bernomor Tunggal (khas hmifunsri.com) --}}
        <x-card class="mx-auto max-w-3xl divide-y divide-[var(--line)] hover:shadow-sm">
            @foreach ($daftarFaq as $index => $faq)
                <details @if ($index === 0) open @endif class="faq-item group">
                    <summary class="flex cursor-pointer items-center justify-between gap-4 px-5 py-4 text-left select-none transition-colors hover:bg-[var(--bg)]/60 sm:px-6">
                        <span class="flex min-w-0 items-center gap-3.5">
                            <span class="font-mono-num inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#FF6600] text-xs font-bold text-white">
                                {{ $index + 1 }}
                            </span>
                            <span class="text-sm font-semibold text-[var(--ink)] sm:text-base">
                                {{ $faq->pertanyaan }}
                            </span>
                        </span>

                        <svg aria-hidden="true" class="faq-chevron h-5 w-5 shrink-0 text-[var(--ink-muted)] transition-transform duration-200" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                    </summary>

                    <div class="border-t border-[var(--line)]/60 bg-[var(--bg)]/45 px-5 py-4 pl-16 text-xs leading-relaxed text-[var(--ink-muted)] sm:px-6 sm:pl-[4.25rem] sm:text-sm">
                        {{ $faq->jawaban }}
                    </div>
                </details>
            @endforeach
        </x-card>
    @endif
</section>
