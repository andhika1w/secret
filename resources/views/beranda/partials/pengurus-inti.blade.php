@php
    $pengurusList = collect($daftarPengurusInti ?? [])->values();
@endphp

@if ($pengurusList->isNotEmpty())
    <section
        id="pengurus-inti"
        aria-labelledby="judul-pengurus-inti"
        x-data="{
            daftar: {{ \Illuminate\Support\Js::from($pengurusList) }},
            aktif: 0,
            timer: null,
            jeda: false,
            init() {
                if (this.daftar.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    this.mulaiAuto();
                }
            },
            mulaiAuto() {
                this.hentiAuto();
                this.timer = setInterval(() => {
                    if (!this.jeda) {
                        this.berikutnya();
                    }
                }, 4200);
            },
            hentiAuto() {
                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            },
            sebelumnya() {
                this.aktif = (this.aktif - 1 + this.daftar.length) % this.daftar.length;
            },
            berikutnya() {
                this.aktif = (this.aktif + 1) % this.daftar.length;
            },
            jarak(index) {
                const n = this.daftar.length;
                let diff = index - this.aktif;
                if (diff > n / 2) diff -= n;
                if (diff < -n / 2) diff += n;
                return diff;
            },
            gayaKartu(index) {
                const d = this.jarak(index);
                const abs = Math.abs(d);
                if (abs > 2) {
                    return 'opacity: 0; pointer-events: none; transform: translateX(' + (d * 210) + 'px) scale(0.75); z-index: 0;';
                }
                const tx = d * 215;
                const scale = abs === 0 ? 1 : (abs === 1 ? 0.89 : 0.79);
                const rot = d === 0 ? 0 : (d > 0 ? -4 : 4);
                const z = 30 - abs * 10;
                const opacity = abs === 0 ? 1 : (abs === 1 ? 0.92 : 0.72);
                return 'transform: translateX(' + tx + 'px) scale(' + scale + ') rotateY(' + rot + 'deg); z-index: ' + z + '; opacity: ' + opacity + ';';
            }
        }"
        @mouseenter="jeda = true"
        @mouseleave="jeda = false"
        @keydown.left.prevent="sebelumnya()"
        @keydown.right.prevent="berikutnya()"
        class="scroll-mt-24 space-y-8"
    >
        {{-- Header Rata Kiri ala Referensi --}}
        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-[#0082FF]/20 bg-[#0082FF]/8 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-[var(--accent-text)]">
                <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-[#0082FF]"></span>
                Pengurus Inti
            </span>

            <h2 id="judul-pengurus-inti" class="mt-3 text-3xl font-extrabold tracking-tight text-[var(--navy)] sm:text-4xl">
                Di balik <span class="text-[#0082FF] dark:text-[#389BFF]">layar</span>
            </h2>

            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-[var(--ink-muted)] sm:text-base">
                Jajaran pengurus inti Biro TI periode 2026/2027.
            </p>
        </div>

        {{-- Coverflow Carousel Pengurus Inti --}}
        <div class="relative overflow-hidden py-4" style="perspective: 1200px;">
            <div class="relative mx-auto flex h-[390px] w-full items-center justify-center sm:h-[420px]">
                <template x-for="(orang, idx) in daftar" :key="idx">
                    <article
                        :style="gayaKartu(idx)"
                        :aria-hidden="jarak(idx) !== 0 ? 'true' : 'false'"
                        :class="jarak(idx) === 0
                            ? 'border-[#0082FF]/45 bg-white shadow-[0_18px_40px_-18px_rgba(11,31,58,0.22)] dark:bg-[var(--surface)]'
                            : 'border-[var(--line)] bg-[#F1F5F9] dark:bg-[var(--surface-muted)]'"
                        class="absolute flex w-[235px] flex-col overflow-hidden rounded-2xl border transition-all duration-500 ease-out sm:w-[255px]"
                    >
                        {{-- Area Foto Potret 3:4 (Kosong bila belum diunggah dari panel Konten Publik) --}}
                        <div class="aspect-[3/4] w-full overflow-hidden border-b border-[var(--line)] bg-gradient-to-b from-[#F8FAFC] to-[#EEF2F7] dark:from-[var(--surface)] dark:to-[var(--surface-muted)]">
                            <template x-if="orang.foto">
                                <img :src="orang.foto" :alt="'Foto ' + orang.nama" loading="lazy" class="h-full w-full object-cover object-top">
                            </template>
                            <template x-if="!orang.foto">
                                <div class="flex h-full w-full flex-col items-center justify-center gap-2 p-6 text-center">
                                    <span aria-hidden="true" class="flex h-16 w-16 items-center justify-center rounded-full border border-dashed border-[var(--line)] bg-white/80 text-[var(--ink-muted)]/40 dark:bg-[var(--surface)]">
                                        <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                        </svg>
                                    </span>
                                </div>
                            </template>
                        </div>

                        {{-- Bagian Bawah: Garis Aksen, Nama, & Jabatan --}}
                        <div class="px-4 py-4 text-center">
                            <span aria-hidden="true" class="mx-auto block h-0.5 w-6 rounded-full bg-[#0082FF]"></span>
                            <h3 class="mt-2.5 truncate text-sm font-extrabold tracking-tight text-[var(--navy)] sm:text-[15px]" x-text="orang.nama"></h3>
                            <p class="mt-1 truncate text-[10px] font-bold uppercase tracking-[0.14em] text-[var(--accent-text)]" x-text="orang.jabatan"></p>
                        </div>
                    </article>
                </template>
            </div>
        </div>

        {{-- Tombol Navigasi Bulat di Bawah Carousel --}}
        <div x-show="daftar.length > 1" class="flex items-center justify-center gap-3">
            <button
                type="button"
                @click="sebelumnya()"
                aria-label="Sebelumnya"
                class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-[#0B1F3A] text-white shadow-xs transition-colors hover:bg-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" />
                </svg>
            </button>

            <button
                type="button"
                @click="berikutnya()"
                aria-label="Berikutnya"
                class="inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-[#0B1F3A] text-white shadow-xs transition-colors hover:bg-[#0082FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                </svg>
            </button>
        </div>
    </section>
@endif
