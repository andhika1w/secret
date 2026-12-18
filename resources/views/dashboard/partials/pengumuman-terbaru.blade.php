<section
    aria-labelledby="judul-pengumuman-terbaru"
    class="flex h-full min-w-0 flex-col justify-between overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs"
>
    <div class="min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] px-4 py-3.5 sm:px-5">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#E6F2FF] text-[#0060BF]">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M13.92 3.845a1.936 1.936 0 0 1 3.46 1.19v9.93a1.936 1.936 0 0 1-3.46 1.19L10.95 12.5H7.25A3.25 3.25 0 0 1 4 9.25v-.5A3.25 3.25 0 0 1 7.25 5.5h3.7l2.97-1.655ZM6 14v1.75a1.75 1.75 0 1 0 3.5 0V14H6Z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 id="judul-pengumuman-terbaru" class="text-sm font-bold text-[var(--ink)] sm:text-base">
                        Pengumuman Terbaru
                    </h2>
                    <p class="text-xs text-[var(--ink-muted)]">Informasi resmi sesuai cakupan peran Anda.</p>
                </div>
            </div>

            <a
                href="{{ route('pengumuman.index') }}"
                class="inline-flex h-8 shrink-0 items-center gap-1 rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <span>Semua</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        @if (($pengumumanTerbaru ?? collect())->isEmpty())
            <div class="px-4 py-12 text-center">
                <span class="mx-auto flex h-9 w-9 items-center justify-center rounded-lg bg-[var(--surface-muted)] text-[var(--ink-muted)]">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M13.92 3.845a1.936 1.936 0 0 1 3.46 1.19v9.93a1.936 1.936 0 0 1-3.46 1.19L10.95 12.5H7.25A3.25 3.25 0 0 1 4 9.25v-.5A3.25 3.25 0 0 1 7.25 5.5h3.7l2.97-1.655ZM6 14v1.75a1.75 1.75 0 1 0 3.5 0V14H6Z" />
                    </svg>
                </span>
                <p class="mt-2.5 text-sm font-semibold text-[var(--ink)]">Belum ada pengumuman terbit</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Publikasi resmi akan otomatis ditampilkan di sini.</p>
            </div>
        @else
            <div class="divide-y divide-[var(--line)]">
                @foreach ($pengumumanTerbaru as $item)
                    <a
                        href="{{ route('pengumuman.show', $item) }}"
                        @class([
                            'group block min-w-0 px-4 py-3.5 no-underline transition-colors hover:bg-[var(--bg)]/70 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#0082FF] sm:px-5',
                            'border-l-2 border-l-[#FF6600] bg-[#FFF7F0]/35' => $item->disematkan,
                        ])
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($item->disematkan)
                                    <span class="inline-flex items-center gap-1 rounded-md border border-[#FF6600]/25 bg-[#FFF1E6] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#C2410C]">
                                        Disematkan
                                    </span>
                                @endif
                                <span class="rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2 py-0.5 text-[10px] font-semibold text-[#0060BF]">
                                    {{ $item->labelCakupan() }}
                                </span>
                            </div>
                            <span class="font-mono-num text-[11px] font-medium text-[var(--ink-muted)]">
                                {{ $item->dipublikasikan_pada?->diffForHumans() ?? '-' }}
                            </span>
                        </div>

                        <p class="mt-1.5 break-words text-sm font-bold text-[var(--ink)] transition-colors group-hover:text-[#0060BF] sm:truncate">
                            {{ $item->judul }}
                        </p>
                        <p class="mt-0.5 line-clamp-2 break-words text-xs leading-relaxed text-[var(--ink-muted)]">
                            {{ \Illuminate\Support\Str::limit(strip_tags((string) $item->isi), 96) }}
                        </p>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
