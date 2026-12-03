{{-- Header Brand + Identitas Peran --}}
<div class="border-b border-[var(--line)] p-4">
    <div class="flex items-center gap-2">
        <a href="{{ route($authPeran->dashboardRoute()) }}" class="flex min-w-0 items-center gap-3 text-[var(--ink)] no-underline">
            <img
                src="{{ asset('images/logo-biro-ti.jpg') }}"
                alt="Logo Biro TI"
                class="h-11 w-11 shrink-0 rounded-full border border-[var(--line)] bg-white object-cover shadow-xs"
            >
            <div class="min-w-0">
                <p class="truncate text-sm font-bold leading-tight text-[var(--navy)]">Portal Organisasi &amp; Biro</p>
                <p class="truncate text-[11px] text-[var(--ink-muted)]">
                    Periode {{ $authUser->periode_aktif ?? '2026/2027' }}
                </p>
            </div>
        </a>
    </div>

    <div class="mt-3.5 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 py-2.5">
        <div class="flex items-center gap-2">
            <span class="h-2 w-2 shrink-0 rounded-full @yield('sidebar-dot', 'bg-[#0082FF]')"></span>
            <span class="truncate text-xs font-bold text-[var(--navy)]">{{ $authPeran->kategoriSidebar() }}</span>
        </div>
        @if ($authUser->divisi)
            <p class="mt-1 pl-4 text-[11px] font-medium text-[#0060BF]">
                Divisi {{ $authUser->divisi->nama }}
            </p>
        @endif
    </div>
</div>
