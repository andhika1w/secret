<header class="sticky top-0 z-20 hidden h-14 border-b border-[var(--line)] bg-white/95 px-6 backdrop-blur-xs lg:flex lg:items-center lg:justify-between lg:px-8">
    <div class="flex min-w-0 items-center gap-3">
        <button
            type="button"
            id="sidebar-desktop-toggle"
            aria-label="Sembunyikan atau tampilkan sidebar"
            aria-controls="app-sidebar"
            aria-expanded="true"
            title="Sembunyikan / Tampilkan sidebar"
            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-[var(--line)] bg-white text-[var(--ink-muted)] shadow-2xs transition-colors hover:border-[#0082FF] hover:bg-[var(--bg)] hover:text-[#0060BF]"
        >
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M2 4.75A.75.75 0 0 1 2.75 4h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 4.75Zm0 5A.75.75 0 0 1 2.75 9h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 9.75Zm0 5a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H2.75a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
            </svg>
        </button>

        <span aria-hidden="true" class="h-4 w-px bg-[var(--line)]"></span>

        <div class="flex min-w-0 items-center gap-2 text-xs">
            <span class="font-medium text-[var(--ink-muted)]">Portal Internal</span>
            <span aria-hidden="true" class="text-slate-300">/</span>
            <span class="truncate font-bold text-[var(--ink)]">@yield('title', 'Dashboard')</span>
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-2 text-xs">
        <a
            href="{{ route('beranda') }}"
            class="inline-flex h-7 items-center gap-1 rounded-md border border-[var(--line)] bg-white px-2.5 text-[11px] font-semibold text-[var(--ink-muted)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
        >
            <span>Beranda Publik</span>
            <span aria-hidden="true">&#8599;</span>
        </a>

        <span class="rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2.5 py-1 text-[11px] font-semibold text-[#0060BF]">
            {{ $authUser->labelJabatan() }}
        </span>

        @if ($authUser->divisi)
            <span class="rounded-md border border-[#FF6600]/25 bg-[#FFF1E6] px-2.5 py-1 text-[11px] font-semibold text-[#C2410C]">
                {{ $authUser->divisi->nama }}
            </span>
        @endif
    </div>
</header>
