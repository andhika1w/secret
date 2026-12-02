<div class="hidden border-b border-[var(--line)] bg-white px-8 py-3.5 lg:flex lg:items-center lg:justify-between">
    <div class="flex items-center gap-3">
        <button
            type="button"
            id="sidebar-desktop-toggle"
            aria-label="Sembunyikan atau tampilkan sidebar"
            aria-controls="app-sidebar"
            aria-expanded="true"
            title="Sembunyikan / Tampilkan sidebar"
            class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)] text-[var(--ink-muted)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
        >
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M2 4.75A.75.75 0 0 1 2.75 4h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 4.75Zm0 5A.75.75 0 0 1 2.75 9h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 9.75Zm0 5a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H2.75a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
            </svg>
        </button>
        <p class="text-sm font-bold text-[var(--navy)]">@yield('title', 'Dashboard')</p>
    </div>
    <div class="flex items-center gap-2.5 text-xs">
        <span class="rounded-lg bg-[#0082FF]/10 px-2.5 py-1 font-semibold text-[#0060BF]">
            {{ $authUser->labelJabatan() }}
        </span>
        @if ($authUser->divisi)
            <span class="rounded-lg bg-[#FF6600]/10 px-2.5 py-1 font-semibold text-[#C2410C]">
                {{ $authUser->divisi->nama }}
            </span>
        @endif
        <span class="font-mono-num text-[var(--ink-muted)]">
            {{ $authUser->periode_aktif ?? '2026/2027' }}
        </span>
    </div>
</div>
