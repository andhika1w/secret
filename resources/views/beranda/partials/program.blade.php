<section
    id="program"
    aria-labelledby="judul-program"
    x-data="{ detailProgram: null }"
    @keydown.escape.window="detailProgram = null"
    class="scroll-mt-24"
>
    {{-- Header Rata Kiri ala Referensi --}}
    <div class="pb-7">
        <span class="inline-flex items-center gap-2 rounded-full border border-[#0082FF]/20 bg-[#0082FF]/8 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[var(--accent-text)]">
            <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#0082FF]"></span>
            Kegiatan
        </span>

        <h2 id="judul-program" class="mt-3 text-3xl font-extrabold tracking-tight text-[var(--navy)] sm:text-4xl">
            Program <span class="text-[#0082FF] dark:text-[#389BFF]">unggulan</span>
        </h2>

        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-[var(--ink-muted)] sm:text-base">
            Rangkaian kegiatan tahunan unggulan Biro TI dalam pengembangan keilmuan, kaderisasi, dan inovasi teknologi mahasiswa.
        </p>
    </div>

    @if ($daftarProgram->isEmpty())
        <div class="border-y border-[var(--line)] py-12 text-center text-sm text-[var(--ink-muted)]">
            Belum ada program unggulan yang ditampilkan saat ini.
        </div>
    @else
        <div class="divide-y divide-[var(--line)] border-y border-[var(--line)]">
            @foreach ($daftarProgram as $program)
                @php
                    $nomorUrut = str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT);
                    $gambarDiKanan = $loop->iteration % 2 === 0;
                    $urlGambar = $program->urlGambar();
                    $urlTautan = $program->urlTautanAman();
                    $payloadDetail = [
                        'nomor' => $nomorUrut,
                        'judul' => $program->judul,
                        'kategori' => $program->kategori,
                        'divisi' => $program->divisi?->nama ? 'Divisi '.$program->divisi->nama : 'Lintas Divisi',
                        'periode' => $program->periode,
                        'status' => $program->labelStatus(),
                        'ringkasan' => $program->ringkasan,
                        'gambar' => $urlGambar,
                        'tautan' => $urlTautan,
                    ];
                @endphp

                <article class="grid items-center gap-7 py-10 sm:py-12 lg:grid-cols-12 lg:gap-12">
                    {{-- Bingkai Foto Kegiatan 16:10 (Zig-Zag: Ganjil di Kiri, Genap di Kanan) --}}
                    <div @class([
                        'lg:col-span-7',
                        'lg:order-2' => $gambarDiKanan,
                    ])>
                        <button
                            type="button"
                            @click="detailProgram = {{ \Illuminate\Support\Js::from($payloadDetail) }}"
                            aria-label="Lihat detail {{ $program->judul }}"
                            class="group block aspect-[16/10] w-full cursor-pointer overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--surface)] text-left focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                        >
                            @if ($urlGambar)
                                <img
                                    src="{{ $urlGambar }}"
                                    alt="Dokumentasi {{ $program->judul }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                                >
                            @else
                                <div class="flex h-full w-full flex-col items-center justify-center gap-2.5 bg-[var(--bg)]/80 p-6 text-center dark:bg-[var(--surface-muted)]/35">
                                    <span aria-hidden="true" class="flex h-12 w-12 items-center justify-center rounded-xl border border-dashed border-[var(--line)] bg-white/85 text-[var(--ink-muted)]/55 dark:bg-[var(--surface)]">
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                        </svg>
                                    </span>
                                    <span class="text-xs font-medium text-[var(--ink-muted)]/75">
                                        Dokumentasi belum diunggah
                                    </span>
                                </div>
                            @endif
                        </button>
                    </div>

                    {{-- Kolom Teks: Nomor, Subjudul/Kategori, Judul Kegiatan, Keterangan, & Tautan --}}
                    <div @class([
                        'lg:col-span-5',
                        'lg:order-1' => $gambarDiKanan,
                    ])>
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <span class="font-mono-num tracking-widest text-[var(--ink-muted)]">
                                {{ $nomorUrut }}
                            </span>
                            <span class="font-bold uppercase tracking-[0.14em] text-[var(--accent-text)]">
                                {{ $program->kategori }}
                            </span>
                        </div>

                        <h3 class="mt-2.5 text-2xl font-extrabold tracking-tight uppercase sm:text-3xl">
                            <button
                                type="button"
                                @click="detailProgram = {{ \Illuminate\Support\Js::from($payloadDetail) }}"
                                class="cursor-pointer text-left text-[var(--navy)] transition-colors hover:text-[var(--accent-text)]"
                            >
                                {{ $program->judul }}
                            </button>
                        </h3>

                        <p class="mt-3.5 line-clamp-3 text-sm leading-relaxed text-[var(--ink-muted)] sm:text-[15px]">
                            {{ $program->ringkasan }}
                        </p>

                        <div class="mt-5 flex flex-wrap items-center gap-6 text-xs font-semibold sm:text-sm">
                            @if ($urlTautan)
                                <a
                                    href="{{ $urlTautan }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 text-[var(--accent-text)] no-underline transition-colors hover:text-[var(--accent-hover)]"
                                >
                                    <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <circle cx="12" cy="12" r="9" />
                                        <path stroke-linecap="round" d="M3.6 9h16.8M3.6 15h16.8" />
                                        <path stroke-linecap="round" d="M12 3a14.5 14.5 0 0 1 0 18M12 3a14.5 14.5 0 0 0 0 18" />
                                    </svg>
                                    <span>Official Website</span>
                                </a>
                            @endif

                            <button
                                type="button"
                                @click="detailProgram = {{ \Illuminate\Support\Js::from($payloadDetail) }}"
                                class="inline-flex cursor-pointer items-center gap-1.5 font-semibold text-[var(--ink)] transition-colors hover:text-[var(--accent-text)]"
                            >
                                <span>Detail</span>
                                <span aria-hidden="true" class="text-xs">&#8599;</span>
                            </button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Modal Detail Kegiatan --}}
    <div
        x-show="detailProgram !== null"
        x-cloak
        x-transition.opacity.duration.150ms
        @click.self="detailProgram = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-detail-program-judul"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--surface)] shadow-2xl">
            <template x-if="detailProgram">
                <div>
                    <template x-if="detailProgram.gambar">
                        <div class="aspect-[16/9] w-full overflow-hidden border-b border-[var(--line)] bg-[var(--bg)]">
                            <img :src="detailProgram.gambar" :alt="'Dokumentasi ' + detailProgram.judul" class="h-full w-full object-cover">
                        </div>
                    </template>

                    <div class="max-h-[75dvh] space-y-4 overflow-y-auto p-6 sm:p-7">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                    <span class="font-mono-num tracking-widest text-[var(--ink-muted)]" x-text="detailProgram.nomor"></span>
                                    <span class="font-bold uppercase tracking-[0.14em] text-[var(--accent-text)]" x-text="detailProgram.kategori"></span>
                                </div>
                                <h3 id="modal-detail-program-judul" class="mt-1.5 text-xl font-extrabold tracking-tight text-[var(--navy)] sm:text-2xl" x-text="detailProgram.judul"></h3>
                            </div>
                            <button
                                type="button"
                                @click="detailProgram = null"
                                aria-label="Tutup detail"
                                class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-[var(--line)] text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                            >
                                &times;
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-md bg-[#0082FF]/10 px-2.5 py-1 font-semibold text-[var(--accent-text)]" x-text="detailProgram.divisi"></span>
                            <span class="rounded-md bg-[var(--surface-muted)] px-2.5 py-1 font-semibold text-[var(--ink)]" x-text="detailProgram.status"></span>
                            <span class="font-mono-num rounded-md border border-[var(--line)] px-2.5 py-1 text-[var(--ink-muted)]" x-text="'Periode ' + detailProgram.periode"></span>
                        </div>

                        <p class="whitespace-pre-line text-sm leading-relaxed text-[var(--ink-muted)]" x-text="detailProgram.ringkasan"></p>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] pt-4">
                            <div>
                                <template x-if="detailProgram.tautan">
                                    <a
                                        :href="detailProgram.tautan"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 text-xs font-bold text-[var(--accent-text)] no-underline hover:underline"
                                    >
                                        <span>Buka Official Website &#8599;</span>
                                    </a>
                                </template>
                            </div>
                            <button
                                type="button"
                                @click="detailProgram = null"
                                class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0B1F3A] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#143159]"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</section>
