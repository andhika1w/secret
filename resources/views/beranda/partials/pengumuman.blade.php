<section id="pengumuman" aria-labelledby="judul-pengumuman" class="scroll-mt-24 space-y-8">
    <x-section-heading
        badge="Rilis Publik"
        badge-variant="oranye"
        accent-word="Pengumuman"
        title="Terbaru"
        heading-id="judul-pengumuman"
        description="Informasi terbaru berstatus Umum yang diterbitkan langsung dari portal organisasi."
    />

    @if ($pengumumanTerbaru->isEmpty())
        <div class="rounded-2xl border border-dashed border-[var(--line)] bg-white p-10 text-center text-sm text-[var(--ink-muted)] dark:bg-[var(--surface)]">
            Belum ada pengumuman umum yang diterbitkan saat ini.
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($pengumumanTerbaru as $item)
                <x-card tag="article" class="flex flex-col justify-between p-5">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($item->disematkan)
                                <x-badge variant="oranye" class="font-bold">Disematkan</x-badge>
                            @endif
                            <x-badge variant="biru">Umum</x-badge>
                            <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                {{ $item->dipublikasikan_pada?->format('d M Y, H:i') }} WIB
                            </span>
                        </div>

                        <h3 class="mt-2.5 text-base font-bold text-[var(--ink)]">
                            {{ $item->judul }}
                        </h3>

                        <p class="mt-1.5 line-clamp-3 text-xs leading-relaxed text-[var(--ink-muted)]">
                            {{ $item->isi }}
                        </p>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-[var(--line)] pt-3">
                        @if ($item->path_lampiran)
                            <a href="{{ route('pengumuman.publik.lampiran', $item) }}" class="text-xs font-semibold text-[var(--orange-text)] no-underline hover:underline">
                                Unduh Lampiran
                            </a>
                        @else
                            <span class="text-[11px] text-[var(--ink-muted)]">Tanpa lampiran</span>
                        @endif

                        <a href="{{ route('pengumuman.publik.show', $item) }}" class="text-xs font-semibold text-[var(--accent-text)] no-underline hover:underline">
                            Baca Selengkapnya &rarr;
                        </a>
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="flex justify-center">
            <x-btn-primary :href="route('pengumuman.publik.index')" variant="secondary" class="h-11 px-6">
                Buka Semua Pengumuman Publik &rarr;
            </x-btn-primary>
        </div>
    @endif
</section>
