{{-- Footer Profil & Keluar (shadcn/ui SidebarFooter) --}}
<div class="border-t border-[var(--line)] bg-[var(--bg)]/50 p-3">
    <div class="flex items-center gap-2 rounded-lg border border-[var(--line)] bg-white p-2 shadow-2xs">
        <a
            href="{{ route('profil.edit') }}"
            class="group flex min-w-0 flex-1 items-center gap-2.5 no-underline"
            title="Buka Profil Saya"
        >
            @if ($authUser->urlFotoProfil())
                <img
                    src="{{ $authUser->urlFotoProfil() }}"
                    alt="Foto {{ $authUser->name }}"
                    width="34"
                    height="34"
                    class="h-8.5 w-8.5 shrink-0 rounded-full border border-[var(--line)] object-cover object-top"
                >
            @else
                <span class="flex h-8.5 w-8.5 shrink-0 items-center justify-center rounded-full border border-[var(--line)] bg-[var(--surface-muted)] text-[11px] font-bold text-[var(--navy)]">
                    {{ $inisialUser }}
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="truncate text-xs font-bold text-[var(--ink)] transition-colors group-hover:text-[#0060BF]">
                    {{ $authUser->name }}
                </p>
                <p class="truncate text-[11px] text-[var(--ink-muted)]">
                    {{ $authUser->labelJabatan() }}
                </p>
            </div>
        </a>

        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
            @csrf
            <button
                type="submit"
                title="Keluar dari sesi"
                aria-label="Keluar dari akun"
                class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-md border border-[var(--line)] bg-[var(--bg)] px-2.5 text-[11px] font-semibold text-[var(--ink-muted)] transition-colors hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700"
            >
                <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M3 4.25A2.25 2.25 0 0 1 5.25 2h5.5A2.25 2.25 0 0 1 13 4.25v2a.75.75 0 0 1-1.5 0v-2a.75.75 0 0 0-.75-.75h-5.5a.75.75 0 0 0-.75.75v11.5c0 .414.336.75.75.75h5.5a.75.75 0 0 0 .75-.75v-2a.75.75 0 0 1 1.5 0v2A2.25 2.25 0 0 1 10.75 18h-5.5A2.25 2.25 0 0 1 3 15.75V4.25Z" clip-rule="evenodd" />
                    <path fill-rule="evenodd" d="M19 10a.75.75 0 0 0-.75-.75H8.704l1.048-.943a.75.75 0 1 0-1.004-1.114l-2.5 2.25a.75.75 0 0 0 0 1.114l2.5 2.25a.75.75 0 1 0 1.004-1.114l-1.048-.943h9.546A.75.75 0 0 0 19 10Z" clip-rule="evenodd" />
                </svg>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</div>
