<section class="flex h-full min-w-0 flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm sm:p-6">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#0082FF]/10 text-[#0060BF]">
                    <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M13.92 3.845a1.936 1.936 0 0 1 3.46 1.19v9.93a1.936 1.936 0 0 1-3.46 1.19L10.95 12.5H7.25A3.25 3.25 0 0 1 4 9.25v-.5A3.25 3.25 0 0 1 7.25 5.5h3.7l2.97-1.655ZM6 14v1.75a1.75 1.75 0 1 0 3.5 0V14H6Z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-[var(--ink)]">Pengumuman Terbaru</h2>
                    <p class="text-xs text-[var(--ink-muted)]">Informasi resmi yang relevan dengan peran Anda.</p>
                </div>
            </div>

            <a
                href="{{ route('pengumuman.index') }}"
                class="shrink-0 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:text-[#0082FF] hover:underline"
            >
                Lihat Semua &rarr;
            </a>
        </div>

        @if (($pengumumanTerbaru ?? collect())->isEmpty())
            <div class="py-10 text-center">
                <p class="text-sm font-semibold text-[var(--ink)]">Belum ada pengumuman terbit</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Pengumuman resmi akan tampil otomatis di sini.</p>
            </div>
        @else
            <div class="mt-3 divide-y divide-[var(--line)]">
                @foreach ($pengumumanTerbaru as $item)
                    <a
                        href="{{ route('pengumuman.show', $item) }}"
                        class="group block min-w-0 cursor-pointer rounded-xl px-2.5 py-3 no-underline transition-colors hover:bg-[var(--bg)]"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($item->disematkan)
                                    <span class="rounded-md bg-[#FF6600]/12 px-2 py-0.5 text-[10px] font-bold text-[#C2410C]">
                                        Disematkan
                                    </span>
                                @endif
                                <span class="rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[10px] font-semibold text-[#0060BF]">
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
                            {{ \Illuminate\Support\Str::limit(strip_tags((string) $item->isi), 90) }}
                        </p>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
