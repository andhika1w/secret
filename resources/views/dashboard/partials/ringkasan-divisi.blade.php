<section class="flex h-full min-w-0 flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm sm:p-6">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#FF6600]/12 text-[#C2410C]">
                    <svg aria-hidden="true" class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-base font-bold text-[var(--ink)]">Struktur Divisi Aktif</h2>
                    <p class="text-xs text-[var(--ink-muted)]">Klik divisi untuk melihat daftar anggotanya.</p>
                </div>
            </div>

            <a
                href="{{ route('anggota-divisi.index') }}"
                class="shrink-0 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:text-[#0082FF] hover:underline"
            >
                Kelola &rarr;
            </a>
        </div>

        @if (($daftarDivisiRingkas ?? collect())->isEmpty())
            <div class="py-10 text-center">
                <p class="text-sm font-semibold text-[var(--ink)]">Belum ada divisi aktif</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Tambahkan divisi melalui halaman Anggota &amp; Divisi.</p>
            </div>
        @else
            <div class="mt-4 space-y-2.5">
                @foreach ($daftarDivisiRingkas as $divisi)
                    <a
                        href="{{ route('anggota-divisi.index', ['divisi_id' => $divisi->id]) }}"
                        class="group flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[var(--line)] bg-[var(--bg)]/55 px-3.5 py-3 no-underline transition-colors hover:border-[#0082FF] hover:bg-white"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="font-mono-num shrink-0 rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-[11px] font-bold text-[#0060BF]">
                                {{ $divisi->kode }}
                            </span>
                            <span class="truncate text-sm font-bold text-[var(--ink)] transition-colors group-hover:text-[#0060BF]">
                                {{ $divisi->nama }}
                            </span>
                        </div>
                        <span class="font-mono-num shrink-0 text-xs font-semibold text-[var(--ink-muted)]">
                            {{ $divisi->users_count }} personel &rarr;
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
