{{-- Header Brand + Identitas Ruang Kerja --}}
<div class="border-b border-[var(--line)] p-3.5">
    <a
        href="{{ route($authPeran->dashboardRoute()) }}"
        class="group flex min-w-0 items-center gap-2.5 rounded-lg p-1 text-[var(--ink)] no-underline transition-colors hover:bg-[var(--bg)]"
    >
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-[var(--line)] bg-[var(--bg)] p-1.5">
            <img
                src="{{ asset('images/logo-biro-ti.png') }}"
                alt="Logo Biro TI"
                width="28"
                height="28"
                class="h-full w-full object-contain"
            >
        </span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-bold tracking-tight text-[var(--navy)]">Portal Biro TI</p>
            <p class="font-mono-num truncate text-[11px] text-[var(--ink-muted)]">
                Periode {{ $authUser->periode_aktif ?? '2026/2027' }}
            </p>
        </div>
    </a>

    <div class="mt-2.5 flex items-center justify-between gap-2 rounded-lg border border-[var(--line)] bg-[var(--bg)]/80 px-2.5 py-2">
        <div class="flex min-w-0 items-center gap-2">
            <span class="h-2 w-2 shrink-0 rounded-full @yield('sidebar-dot', 'bg-[#0082FF]')"></span>
            <span class="truncate text-[11px] font-bold text-[var(--navy)]">{{ $authPeran->kategoriSidebar() }}</span>
        </div>
        @if ($authUser->divisi)
            <span class="shrink-0 rounded border border-[#0082FF]/20 bg-[#E6F2FF] px-1.5 py-0.5 text-[10px] font-semibold text-[#0060BF]">
                {{ $authUser->divisi->kode }}
            </span>
        @endif
    </div>
</div>
