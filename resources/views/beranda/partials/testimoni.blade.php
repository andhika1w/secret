{{-- Wave Masuk ke Section Testimoni Full-Bleed Deep Navy --}}
<div aria-hidden="true" class="overflow-hidden leading-none">
    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" class="block h-12 w-full sm:h-16">
        <path fill="#FF6600" fill-opacity="0.16" d="M0,48 C280,8 560,72 860,36 C1120,6 1300,58 1440,32 L1440,80 L0,80 Z" />
        <path fill="#0B1F3A" d="M0,34 C340,78 700,6 1060,48 C1240,68 1360,44 1440,34 L1440,80 L0,80 Z" />
    </svg>
</div>

<section id="testimoni" aria-labelledby="judul-testimoni" class="relative scroll-mt-20 overflow-hidden bg-[#0B1F3A] py-14 text-white sm:py-16">
    <div aria-hidden="true" class="pointer-events-none absolute top-10 left-10 h-56 w-56 rounded-full bg-[#0082FF]/15 blur-3xl"></div>
    <div aria-hidden="true" class="pointer-events-none absolute right-10 bottom-10 h-56 w-56 rounded-full bg-[#FF6600]/15 blur-3xl"></div>

    <div class="container relative mx-auto max-w-5xl px-4 sm:px-6">
        <x-section-heading
            badge="Testimoni"
            accent-word="Apa Kata"
            title="Mereka"
            heading-id="judul-testimoni"
            :on-dark="true"
            description="Cerita singkat pengurus aktif dan alumni tentang pengalaman bertumbuh bersama Biro TI."
        />

        @if ($daftarTestimoni->isEmpty())
            <div class="mt-8 rounded-2xl border border-dashed border-white/20 bg-white/5 p-10 text-center text-sm text-sky-100/80">
                Belum ada testimoni yang tersedia saat ini.
            </div>
        @else
            <div
                role="region"
                aria-label="Carousel testimoni anggota dan alumni"
                tabindex="0"
                class="scroll-snap-track -mx-4 mt-10 flex gap-5 overflow-x-auto px-4 pb-4 sm:mx-0 sm:px-0"
            >
                @foreach ($daftarTestimoni as $testimoni)
                    <article class="scroll-snap-item relative flex w-[86%] shrink-0 flex-col justify-between overflow-hidden rounded-2xl border border-white/15 bg-white/8 backdrop-blur-xs transition-colors hover:border-[#FF6600]/50 sm:w-[340px]">
                        {{-- Garis Aksen Atas + Tab Kutipan Sudut Kanan Atas (khas hmifunsri.com) --}}
                        <div aria-hidden="true" class="h-1.5 w-full bg-[#FF6600]"></div>
                        <span
                            aria-hidden="true"
                            class="font-editorial-italic absolute top-1.5 right-0 flex h-11 w-11 items-center justify-center rounded-bl-2xl bg-[#FF6600] text-2xl font-bold text-white"
                        >
                            &rdquo;
                        </span>

                        <div class="p-6 pt-5">
                            <span aria-hidden="true" class="font-editorial-italic text-3xl leading-none text-[#FF7A1F]">&ldquo;</span>
                            <p class="mt-2 line-clamp-3 pr-6 text-sm leading-relaxed text-sky-50/90">
                                {{ $testimoni->isi }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3 border-t border-white/12 bg-white/4 px-6 py-4">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border-2 border-[#FF6600] bg-[#071529] text-xs font-bold text-white">
                                {{ strtoupper(mb_substr($testimoni->nama, 0, 2)) }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-white">{{ $testimoni->nama }}</p>
                                <p class="truncate text-xs font-medium text-[#FF9B4D]">
                                    {{ $testimoni->jabatan }}@if ($testimoni->angkatan) &middot; {{ $testimoni->angkatan }} @endif
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- Wave Keluar dari Section Testimoni kembali ke Permukaan Utama --}}
<div aria-hidden="true" class="overflow-hidden bg-[#0B1F3A] leading-none">
    <svg viewBox="0 0 1440 80" preserveAspectRatio="none" class="block h-12 w-full sm:h-16">
        <path fill="var(--bg)" fill-opacity="0.22" d="M0,32 C320,76 640,8 960,44 C1200,70 1340,42 1440,28 L1440,80 L0,80 Z" />
        <path fill="var(--bg)" d="M0,48 C360,8 720,82 1080,40 C1260,18 1360,44 1440,52 L1440,80 L0,80 Z" />
    </svg>
</div>
