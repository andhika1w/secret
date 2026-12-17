{{-- Top Bar Seluler --}}
<header class="sticky top-0 z-20 border-b border-[var(--line)] bg-white/95 backdrop-blur lg:hidden">
    <div class="flex h-14 items-center justify-between gap-3 px-4">
        <div class="flex min-w-0 items-center gap-2.5">
            <button
                type="button"
                id="sidebar-open"
                aria-label="Buka menu navigasi"
                aria-controls="app-sidebar"
                aria-expanded="false"
                class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-[var(--line)] bg-white text-[var(--ink)] hover:border-[#0082FF] hover:text-[#0060BF]"
            >
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M2 4.75A.75.75 0 0 1 2.75 4h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 4.75Zm0 5A.75.75 0 0 1 2.75 9h14.5a.75.75 0 0 1 0 1.5H2.75A.75.75 0 0 1 2 9.75Zm0 5a.75.75 0 0 1 .75-.75h14.5a.75.75 0 0 1 0 1.5H2.75a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
                </svg>
            </button>

            <a href="{{ route($authPeran->dashboardRoute()) }}" class="flex min-w-0 items-center gap-2 text-[var(--ink)] no-underline">
                <img
                    src="{{ asset('images/logo-biro-ti.png') }}"
                    alt="Logo Biro TI"
                    width="32"
                    height="32"
                    class="h-8 w-8 shrink-0 object-contain"
                >
                <span class="truncate text-sm font-bold text-[var(--navy)]">Portal Biro TI</span>
            </a>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <a
                href="{{ route('absensi.index') }}"
                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[var(--line)] bg-[var(--bg)] px-2.5 text-xs font-semibold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]"
            >
                <span>Presensi</span>
                @if (($navBelumAbsenCount ?? 0) > 0)
                    <span class="font-mono-num inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#FF6600] px-1 text-[10px] font-bold text-white">
                        {{ $navBelumAbsenCount }}
                    </span>
                @endif
            </a>

            <span class="hidden rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-[11px] font-semibold text-[#0060BF] sm:inline-block">
                {{ $authUser->labelJabatan() }}
            </span>
        </div>
    </div>
</header>

{{-- Backdrop Overlay Mobile --}}
<div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-xs lg:hidden"></div>
