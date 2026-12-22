@if (($daftarGaleri ?? collect())->isNotEmpty())
    <section
        id="galeri"
        aria-labelledby="judul-galeri"
        x-data="{ aktif: null }"
        @keydown.escape.window="aktif = null"
        class="scroll-mt-24 space-y-8"
    >
        <x-section-heading
            badge="Dokumentasi"
            badge-variant="oranye"
            accent-word="Galeri"
            title="Kegiatan"
            heading-id="judul-galeri"
            description="Potret momen pelatihan, rapat, dan kegiatan kolaborasi Biro TI bersama mahasiswa."
        />

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($daftarGaleri as $foto)
                @php
                    $payload = [
                        'url' => $foto->urlFoto(),
                        'judul' => $foto->judul,
                        'kategori' => $foto->kategori ?? '',
                        'keterangan' => $foto->keterangan ?? '',
                        'tanggal' => $foto->tanggal_kegiatan?->format('d M Y') ?? '',
                    ];
                @endphp
                <button
                    type="button"
                    @click="aktif = {{ \Illuminate\Support\Js::from($payload) }}"
                    class="group relative block cursor-pointer overflow-hidden rounded-2xl border border-[var(--line)] bg-[#0B1F3A] text-left shadow-sm transition-shadow hover:shadow-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
                >
                    <div class="aspect-[4/3] w-full overflow-hidden">
                        <img
                            src="{{ $foto->urlFoto() }}"
                            alt="{{ $foto->judul }}"
                            loading="lazy"
                            decoding="async"
                            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                        >
                    </div>
                    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-[#071529]/95 via-[#071529]/45 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-4 text-white">
                        @if ($foto->kategori || $foto->tanggal_kegiatan)
                            <div class="flex flex-wrap items-center gap-2 text-[10px] font-semibold">
                                @if ($foto->kategori)
                                    <span class="rounded bg-[#FF6600] px-2 py-0.5 text-white">{{ $foto->kategori }}</span>
                                @endif
                                @if ($foto->tanggal_kegiatan)
                                    <span class="font-mono-num text-sky-200">{{ $foto->tanggal_kegiatan->format('d M Y') }}</span>
                                @endif
                            </div>
                        @endif
                        <p class="mt-1.5 truncate text-sm font-bold leading-snug">{{ $foto->judul }}</p>
                    </div>
                </button>
            @endforeach
        </div>

        {{-- Lightbox Foto --}}
        <div
            x-show="aktif !== null"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="aktif = null"
            role="dialog"
            aria-modal="true"
            aria-label="Pratinjau foto kegiatan"
            class="fixed inset-0 z-[70] flex items-center justify-center bg-[#071529]/85 p-4 backdrop-blur-xs"
        >
            <template x-if="aktif">
                <div class="relative w-full max-w-3xl overflow-hidden rounded-2xl border border-white/15 bg-[#0B1F3A] text-white shadow-2xl">
                    <button
                        type="button"
                        @click="aktif = null"
                        aria-label="Tutup pratinjau"
                        class="absolute top-3 right-3 z-10 inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full bg-[#071529]/75 text-lg text-white hover:bg-[#071529]"
                    >
                        &times;
                    </button>
                    <img :src="aktif.url" :alt="aktif.judul" class="max-h-[70dvh] w-full bg-[#071529] object-contain">
                    <div class="space-y-1 p-5">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span x-show="aktif.kategori" class="rounded bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold" x-text="aktif.kategori"></span>
                            <span x-show="aktif.tanggal" class="font-mono-num text-sky-200" x-text="aktif.tanggal"></span>
                        </div>
                        <h3 class="text-base font-bold" x-text="aktif.judul"></h3>
                        <p x-show="aktif.keterangan" class="text-xs leading-relaxed text-slate-300" x-text="aktif.keterangan"></p>
                    </div>
                </div>
            </template>
        </div>
    </section>
@endif
