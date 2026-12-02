{{-- Header Brand + Identitas Peran --}}
<div class="border-b border-[var(--line)] p-4">
    <div class="flex items-center justify-between gap-2">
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

        <button
            type="button"
            id="sidebar-close"
            aria-label="Sembunyikan menu navigasi"
            title="Sembunyikan sidebar"
            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
        >
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
            </svg>
        </button>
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
