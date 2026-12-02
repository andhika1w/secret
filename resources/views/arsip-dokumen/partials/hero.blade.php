{{-- Executive Navy Hero --}}
<section class="relative overflow-hidden rounded-2xl bg-[#0B1F3A] p-6 text-white shadow-[0_18px_40px_-20px_rgba(11,31,58,0.6)] sm:p-7">
    <div aria-hidden="true" class="pointer-events-none absolute -top-16 -right-12 h-56 w-56 rounded-full bg-[#0082FF]/25 blur-3xl"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/3 h-48 w-48 rounded-full bg-[#FF6600]/20 blur-3xl"></div>

    <div class="relative flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-[#0082FF]/25 px-3 py-1 text-[11px] font-bold tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/25">
                    PUSTAKA ARSIP DIGITAL
                </span>
                <span class="rounded-full bg-white/10 px-2.5 py-1 text-xs font-semibold text-slate-200">
                    {{ $bisaUnggah ? 'Unggah & Kelola Berkas' : 'Akses Baca & Unduh' }}
                </span>
            </div>

            <h1 class="mt-3 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                Arsip Dokumen &amp; Surat Resmi
            </h1>
            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-300">
                Repositori dokumen surat, notulensi, LPJ, dan berkas keuangan yang dilindungi hak akses berbasis peran dan divisi.
            </p>
        </div>

        @if ($bisaUnggah)
            <button
                type="button"
                id="btn-buka-modal-unggah"
                class="inline-flex h-10 shrink-0 cursor-pointer items-center gap-2 rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white shadow-sm transition-colors duration-200 hover:bg-[#006AD1]"
            >
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M9.25 13.25a.75.75 0 0 0 1.5 0V4.636l2.955 3.129a.75.75 0 0 0 1.09-1.03l-4.25-4.5a.75.75 0 0 0-1.09 0l-4.25 4.5a.75.75 0 1 0 1.09 1.03L9.25 4.636v8.614Z" />
                    <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                </svg>
                <span>+ Unggah Dokumen</span>
            </button>
        @endif
    </div>
</section>
