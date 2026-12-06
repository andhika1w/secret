@php
    $bukuData = $daftarBukuAngkatan ?? [];
@endphp

@if ($bukuData !== [])
    <div
        id="buku-angkatan"
        x-data="bukuAnggota({{ \Illuminate\Support\Js::from($bukuData) }})"
        class="mt-16 w-full"
    >
        {{-- Grid Rak Buku Seragam (ukuran proporsional agar rapi saat buku bertambah) --}}
        <div class="grid grid-cols-2 gap-6 sm:grid-cols-3 md:grid-cols-4 lg:gap-8">
            @foreach ($bukuData as $buku)
                <button
                    type="button"
                    @click="bukaBuku({{ \Illuminate\Support\Js::from($buku['kunci']) }})"
                    aria-label="Buka buku {{ $buku['label'] }}"
                    class="bti-shelf-book group relative block w-full cursor-pointer overflow-hidden rounded-[3px] text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-[#FF6600] focus-visible:ring-offset-4"
                >
                    <div class="aspect-[764/1024] w-full">
                        <div class="bti-page-surface bti-cover-front">
                            <div class="bti-cover-dots-tr"></div>
                            <div class="bti-cover-dots-bl"></div>

                            <svg class="bti-cover-lines" viewBox="0 0 764 1024" fill="none" preserveAspectRatio="none" aria-hidden="true">
                                <line x1="255" y1="0" x2="0" y2="375" stroke="#C8B48A" stroke-opacity="0.4" stroke-width="1.5" />
                                <line x1="165" y1="0" x2="764" y2="330" stroke="#C8B48A" stroke-opacity="0.35" stroke-width="1.5" />
                                <line x1="540" y1="0" x2="764" y2="515" stroke="#C8B48A" stroke-opacity="0.38" stroke-width="1.5" />
                                <line x1="0" y1="695" x2="215" y2="1024" stroke="#C8B48A" stroke-opacity="0.38" stroke-width="1.5" />
                                <line x1="560" y1="1024" x2="764" y2="755" stroke="#C8B48A" stroke-opacity="0.4" stroke-width="1.5" />
                                <line x1="455" y1="1024" x2="764" y2="850" stroke="#C8B48A" stroke-opacity="0.28" stroke-width="1.5" />
                            </svg>

                            <div class="bti-cover-spine-left"></div>
                            <div class="bti-cover-edge-highlight"></div>

                            <div class="bti-cover-content">
                                <div class="bti-cover-emblem">
                                    <svg viewBox="0 0 100 98" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M17 8H33C38.5228 8 43 12.4772 43 18V28C43 32.9706 47.0294 37 52 37H59C64.5228 37 69 41.4772 69 47V53C69 58.5228 64.5228 63 59 63H52C47.0294 63 43 67.0294 43 72V80C43 85.5228 38.5228 90 33 90H17C11.4772 90 7 85.5228 7 80V71C7 65.4772 11.4772 61 17 61H20C27.1797 61 33 55.6274 33 49C33 42.3726 27.1797 37 20 37H17C11.4772 37 7 32.5228 7 27V18C7 12.4772 11.4772 8 17 8Z" fill="#0D80F2" />
                                        <rect x="70" y="8" width="23" height="31" rx="7.5" fill="#F57718" />
                                        <rect x="57" y="77" width="36" height="13" rx="6.5" fill="#0D80F2" />
                                    </svg>
                                </div>
                                <div class="bti-cover-org">Biro Teknik Informatika</div>
                                <div class="bti-cover-year">{{ $buku['tahun'] }}</div>
                                <div class="bti-cover-sub">{{ $buku['subjudul'] }}</div>
                            </div>
                        </div>
                    </div>
                </button>
            @endforeach
        </div>

        {{-- Lightbox Buku Diperbesar Saat Diklik --}}
        <div
            x-show="modalTerbuka"
            x-cloak
            x-transition.opacity.duration.200ms
            @click.self="tutupBuku()"
            role="dialog"
            aria-modal="true"
            :aria-label="'Buku ' + (bukuAktif?.label ?? '')"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-xs sm:p-6"
        >
            <button
                type="button"
                @click="tutupBuku()"
                aria-label="Tutup buku"
                class="fixed top-4 right-4 z-50 inline-flex h-10 w-10 cursor-pointer items-center justify-center rounded-full border border-[#c8b48a]/35 bg-[#0a1526]/85 text-[#fbf8e9] shadow-lg transition-colors hover:border-[#f57718] hover:bg-[#102037]"
            >
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>

            <div
                x-ref="stage"
                @click.self="tutupBuku()"
                class="bti-reader-stage bti-modal-stage"
            >
                <div
                    :class="{
                        'is-cover-front-closed': isFrontCoverClosed,
                        'is-cover-back-closed': isBackCoverClosed,
                    }"
                    class="bti-stage-viewport"
                >
                    <div x-ref="bookHost"></div>
                </div>
            </div>
        </div>
    </div>
@endif
