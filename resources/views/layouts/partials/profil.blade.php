{{-- Footer Profil & Keluar --}}
<div class="border-t border-[var(--line)] bg-[var(--bg)]/50 p-3.5">
    <a
        href="{{ route('profil.edit') }}"
        class="group -m-1.5 flex items-center gap-2.5 rounded-xl p-1.5 no-underline transition-colors hover:bg-white"
        title="Buka Profil Saya"
    >
        @if ($authUser->urlFotoProfil())
            <img
                src="{{ $authUser->urlFotoProfil() }}"
                alt="Foto {{ $authUser->name }}"
                width="36"
                height="36"
                class="h-9 w-9 shrink-0 rounded-full border border-[var(--line)] object-cover object-top"
            >
        @else
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#0082FF]/12 text-xs font-bold text-[#0060BF]">
                {{ $inisialUser }}
            </span>
        @endif
        <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-bold text-[var(--navy)] group-hover:text-[#0060BF]">{{ $authUser->name }}</p>
            <p class="truncate text-[11px] text-[var(--ink-muted)]">{{ $authUser->labelJabatan() }}</p>
        </div>
    </a>

    <div class="mt-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="inline-flex h-8 w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#FF6600] hover:text-[#C2410C]"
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
