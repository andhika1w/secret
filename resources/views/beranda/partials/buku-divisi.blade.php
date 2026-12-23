@php
    $bukuList = collect($daftarBukuDivisi ?? [])->values();
@endphp

@if ($bukuList->isNotEmpty())
    <section
        id="buku-divisi"
        aria-label="Buku Divisi Biro TI"
        x-data="bukuAnggota({{ \Illuminate\Support\Js::from($bukuList) }}, { maxPageHeight: 620 })"
        class="scroll-mt-24"
    >
        {{-- Rak Buku Berjejer Bisa Di-Slide (Murni Sampul Buku) --}}
        <div class="relative">
            @if ($bukuList->count() > 2)
                <button
                    type="button"
                    @click="$refs.rakBuku.scrollBy({ left: -280, behavior: 'smooth' })"
                    aria-label="Geser rak buku ke kiri"
                    class="absolute top-1/2 -left-3 z-20 hidden h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-[#0B1F3A]/90 text-white shadow-md transition-colors hover:bg-[#0082FF] sm:inline-flex"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" />
                    </svg>
                </button>
                <button
                    type="button"
                    @click="$refs.rakBuku.scrollBy({ left: 280, behavior: 'smooth' })"
                    aria-label="Geser rak buku ke kanan"
                    class="absolute top-1/2 -right-3 z-20 hidden h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full bg-[#0B1F3A]/90 text-white shadow-md transition-colors hover:bg-[#0082FF] sm:inline-flex"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                    </svg>
                </button>
            @endif

            <div
                x-ref="rakBuku"
                role="list"
                aria-label="Daftar buku divisi"
                @class([
                    'scroll-snap-track flex items-center gap-6 overflow-x-auto px-2 py-4',
                    'sm:justify-center' => $bukuList->count() <= 3,
                ])
            >
                @foreach ($bukuList as $bukuItem)
                    @php
                        $tema = $bukuItem['tema_sampul'] ?? 'navy';
                        $temaKelas = in_array($tema, ['navy', 'royal', 'emerald', 'maroon', 'charcoal'], true) ? 'bti-theme-'.$tema : 'bti-theme-navy';
                        $gambarSampul = $bukuItem['gambar_sampul'] ?? null;
                    @endphp
                    <button
                        type="button"
                        role="listitem"
                        @click="bukaBuku({{ \Illuminate\Support\Js::from($bukuItem['kunci']) }})"
                        aria-label="Buka buku {{ $bukuItem['label'] }}"
                        class="scroll-snap-item bti-shelf-book group relative aspect-[764/1024] w-[205px] shrink-0 cursor-pointer overflow-hidden rounded-lg text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0082FF] sm:w-[225px]"
                    >
                        <div class="bti-page-surface bti-cover-front {{ $temaKelas }}">
                            @if ($gambarSampul)
                                <img
                                    src="{{ $gambarSampul }}"
                                    alt="Sampul {{ $bukuItem['label'] }}"
                                    loading="lazy"
                                    class="bti-cover-custom-img transition-transform duration-300 group-hover:scale-[1.02]"
                                >
                                <div class="bti-cover-spine-left"></div>
                                <div class="bti-cover-edge-highlight"></div>
                            @else
                                <div class="bti-cover-dots-tr"></div>
                                <div class="bti-cover-dots-bl"></div>
                                <svg class="bti-cover-lines" viewBox="0 0 764 1024" fill="none" preserveAspectRatio="none" aria-hidden="true">
                                    <line x1="255" y1="0" x2="0" y2="375" stroke="#C8B48A" stroke-opacity="0.4" stroke-width="1.5"></line>
                                    <line x1="165" y1="0" x2="764" y2="330" stroke="#C8B48A" stroke-opacity="0.35" stroke-width="1.5"></line>
                                    <line x1="540" y1="0" x2="764" y2="515" stroke="#C8B48A" stroke-opacity="0.38" stroke-width="1.5"></line>
                                    <line x1="0" y1="695" x2="215" y2="1024" stroke="#C8B48A" stroke-opacity="0.38" stroke-width="1.5"></line>
                                    <line x1="560" y1="1024" x2="764" y2="755" stroke="#C8B48A" stroke-opacity="0.4" stroke-width="1.5"></line>
                                    <line x1="455" y1="1024" x2="764" y2="850" stroke="#C8B48A" stroke-opacity="0.28" stroke-width="1.5"></line>
                                </svg>
                                <div class="bti-cover-spine-left"></div>
                                <div class="bti-cover-edge-highlight"></div>
                                <div class="bti-cover-content">
                                    <div class="bti-cover-emblem">
                                        <svg viewBox="0 0 100 98" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                            <path d="M17 8H33C38.5228 8 43 12.4772 43 18V28C43 32.9706 47.0294 37 52 37H59C64.5228 37 69 41.4772 69 47V53C69 58.5228 64.5228 63 59 63H52C47.0294 63 43 67.0294 43 72V80C43 85.5228 38.5228 90 33 90H17C11.4772 90 7 85.5228 7 80V71C7 65.4772 11.4772 61 17 61H20C27.1797 61 33 55.6274 33 49C33 42.3726 27.1797 37 20 37H17C11.4772 37 7 32.5228 7 27V18C7 12.4772 11.4772 8 17 8Z" fill="#0D80F2"></path>
                                            <rect x="70" y="8" width="23" height="31" rx="7.5" fill="#F57718"></rect>
                                            <rect x="57" y="77" width="36" height="13" rx="6.5" fill="#0D80F2"></rect>
                                        </svg>
                                    </div>
                                    <div class="bti-cover-org">Biro Teknik Informatika</div>
                                    <div class="bti-cover-year">{{ $bukuItem['tahun'] }}</div>
                                    <div class="bti-cover-sub">{{ $bukuItem['subjudul'] }}</div>
                                </div>
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Modal Pembaca Flipbook 2 Halaman (Terbuka Langsung ke Isi + Bingkai Sampul Tetap Ada) --}}
        <div
            x-show="modalTerbuka"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Pembaca Buku Divisi"
            @click.self="tutupBuku()"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-[#071529]/82 p-3 backdrop-blur-xs sm:p-6"
        >
            <div x-ref="shell" class="bti-reader-shell w-full max-w-6xl">
                <div class="bti-reader-topbar">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="truncate text-sm font-bold text-white" x-text="bukuAktif?.label"></span>
                        <span class="font-mono-num hidden rounded-md bg-white/10 px-2 py-0.5 text-[11px] font-semibold text-sky-200 sm:inline-block" x-text="labelHalaman"></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="tocTerbuka = !tocTerbuka"
                            class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-white/15 bg-white/10 px-3 text-xs font-semibold text-white transition-colors hover:bg-white/20"
                        >
                            <span>Daftar Isi</span>
                        </button>
                        <button
                            type="button"
                            @click="tutupBuku()"
                            aria-label="Tutup buku"
                            class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-white/15 bg-white/10 text-white transition-colors hover:bg-rose-500/80"
                        >
                            &times;
                        </button>
                    </div>
                </div>

                <div x-ref="stage" class="bti-reader-stage bti-modal-stage relative mx-auto">
                    <button
                        type="button"
                        @click="halamanSebelumnya()"
                        :disabled="currentPage <= 0"
                        aria-label="Halaman sebelumnya"
                        class="bti-stage-arrow is-prev"
                    >
                        &larr;
                    </button>

                    <div
                        class="bti-stage-viewport"
                        :class="viewportClasses"
                    >
                        <div x-ref="bookHost"></div>
                    </div>

                    <button
                        type="button"
                        @click="halamanBerikutnya()"
                        :disabled="currentPage >= totalLeaves - 1"
                        aria-label="Halaman berikutnya"
                        class="bti-stage-arrow is-next"
                    >
                        &rarr;
                    </button>

                    {{-- Drawer Daftar Isi --}}
                    <div
                        x-show="tocTerbuka"
                        x-cloak
                        class="absolute inset-y-3 right-3 z-30 flex w-72 max-w-[calc(100%-1.5rem)] flex-col overflow-hidden rounded-xl border border-[#C8B48A]/30 bg-[#0B1F3A]/95 p-3 text-white shadow-2xl backdrop-blur-md"
                    >
                        <div class="flex items-center justify-between gap-2 border-b border-white/10 pb-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#E8D8B5]">Daftar Isi</span>
                            <button type="button" @click="tocTerbuka = false" class="cursor-pointer text-xs text-slate-300 hover:text-white">&times;</button>
                        </div>
                        <input
                            type="search"
                            x-model="cariToc"
                            placeholder="Cari nama atau divisi..."
                            class="mt-2 h-8 w-full rounded-lg border border-white/15 bg-white/10 px-2.5 text-xs text-white placeholder:text-slate-300 focus:border-[#0082FF] focus:outline-none"
                        >
                        <div class="mt-2 flex-1 space-y-1 overflow-y-auto pr-1">
                            <template x-for="item in itemTocTersaring" :key="item.leafIndex + '-' + item.kode">
                                <button
                                    type="button"
                                    @click="lompatKe(item.leafIndex); tocTerbuka = false"
                                    :class="itemTocAktif(item.leafIndex) ? 'bg-[#0082FF] text-white' : 'bg-white/5 text-slate-100 hover:bg-white/15'"
                                    class="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs transition-colors"
                                >
                                    <span class="font-mono-num w-6 shrink-0 text-[10px] font-bold opacity-80" x-text="item.kode"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold" x-text="item.judul"></span>
                                        <span class="block truncate text-[10px] opacity-75" x-text="item.subjudul"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="bti-reader-dock">
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="lompatKe(0)" :disabled="currentPage <= 0" class="h-8 cursor-pointer rounded-lg border border-white/15 bg-white/10 px-2.5 text-xs font-semibold hover:bg-white/20 disabled:opacity-35">Sampul</button>
                        <button type="button" @click="halamanSebelumnya()" :disabled="currentPage <= 0" class="h-8 cursor-pointer rounded-lg border border-white/15 bg-white/10 px-2.5 text-xs font-semibold hover:bg-white/20 disabled:opacity-35">&larr;</button>
                    </div>

                    <div class="flex items-center gap-3">
                        <input
                            type="range"
                            min="0"
                            :max="Math.max(0, totalLeaves - 1)"
                            :value="currentPage"
                            @input="lompatKe($event.target.value)"
                            aria-label="Geser halaman buku"
                            class="bti-scrubber"
                        >
                        <span class="font-mono-num text-[11px] text-sky-100" x-text="labelHalaman"></span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="halamanBerikutnya()" :disabled="currentPage >= totalLeaves - 1" class="h-8 cursor-pointer rounded-lg border border-white/15 bg-white/10 px-2.5 text-xs font-semibold hover:bg-white/20 disabled:opacity-35">&rarr;</button>
                        <button type="button" @click="aturZoom(-0.15)" class="bti-hide-xs h-8 cursor-pointer rounded-lg border border-white/15 bg-white/10 px-2.5 text-xs font-semibold hover:bg-white/20">-</button>
                        <button type="button" @click="aturZoom(0.15)" class="bti-hide-xs h-8 cursor-pointer rounded-lg border border-white/15 bg-white/10 px-2.5 text-xs font-semibold hover:bg-white/20">+</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
