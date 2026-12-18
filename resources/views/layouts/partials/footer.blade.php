<footer class="border-t border-[var(--line)] bg-white px-4 py-3.5 sm:px-6 lg:px-8">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 text-xs text-[var(--ink-muted)]">
        <span>Biro Teknologi Informasi &middot; Sistem Informasi Manajemen Organisasi</span>
        <div class="flex items-center gap-2">
            <span class="font-mono-num text-[11px]">{{ $authUser->periode_aktif ?? '2026/2027' }}</span>
            <span class="font-mono-num rounded border border-[var(--line)] bg-[var(--bg)] px-2 py-0.5 text-[10px] font-semibold text-[var(--ink)]">
                {{ $authPeran->value }}
            </span>
        </div>
    </div>
</footer>
