<section
    x-data="{
        tambahTerbuka: {{ $errors->hasAny(['pertanyaan', 'jawaban']) ? 'true' : 'false' }},
        editData: null
    }"
    @keydown.escape.window="editData = null"
    class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
        <div>
            <h2 class="text-base font-bold text-[var(--ink)]">Daftar Pertanyaan Umum (FAQ)</h2>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Ditampilkan sebagai akordeon pertanyaan yang sering diajukan pada bagian bawah halaman Beranda.
            </p>
        </div>

        <button
            type="button"
            @click="tambahTerbuka = ! tambahTerbuka"
            class="btn-primary inline-flex h-10 cursor-pointer items-center gap-1.5 px-4 text-xs font-semibold"
        >
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            <span x-text="tambahTerbuka ? 'Tutup Formulir' : 'Tambah FAQ'">Tambah FAQ</span>
        </button>
    </div>

    {{-- Formulir Tambah FAQ --}}
    <div x-show="tambahTerbuka" x-cloak class="mt-5 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-4 sm:p-5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-[#0060BF]">Tambah Pertanyaan Umum Baru</h3>
        <form method="POST" action="{{ route('konten-publik.faq.store') }}" class="mt-4 grid gap-3.5 sm:grid-cols-2">
            @csrf
            <div class="sm:col-span-2">
                <label for="faq_pertanyaan" class="field-label">Pertanyaan</label>
                <input id="faq_pertanyaan" name="pertanyaan" type="text" required maxlength="255" value="{{ old('pertanyaan') }}" placeholder="Contoh: Bagaimana cara bergabung menjadi anggota Biro TI?" class="field-input">
            </div>

            <div class="sm:col-span-2">
                <label for="faq_jawaban" class="field-label">Jawaban</label>
                <textarea id="faq_jawaban" name="jawaban" rows="3" required maxlength="2000" placeholder="Tuliskan jawaban yang jelas dan informatif..." class="field-textarea">{{ old('jawaban') }}</textarea>
            </div>

            <div>
                <label for="faq_kategori" class="field-label">Kategori (Opsional)</label>
                <input id="faq_kategori" name="kategori" type="text" maxlength="80" value="{{ old('kategori') }}" placeholder="Contoh: Keanggotaan" class="field-input">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="faq_urutan" class="field-label">Urutan</label>
                    <input id="faq_urutan" name="urutan" type="number" min="0" max="999" value="{{ old('urutan', 0) }}" class="field-input font-mono-num">
                </div>
                <div class="flex items-end pb-2.5">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                        <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 accent-[#0082FF]">
                        <span>Aktif</span>
                    </label>
                </div>
            </div>

            <div class="flex justify-end sm:col-span-2">
                <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                    Simpan FAQ
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar FAQ --}}
    @if ($daftarFaq->isEmpty())
        <p class="py-10 text-center text-sm text-[var(--ink-muted)]">Belum ada pertanyaan umum (FAQ) yang ditambahkan.</p>
    @else
        <div class="mt-5 space-y-3">
            @foreach ($daftarFaq as $faq)
                @php
                    $payloadEdit = [
                        'action' => route('konten-publik.faq.update', $faq),
                        'pertanyaan' => $faq->pertanyaan,
                        'jawaban' => $faq->jawaban,
                        'kategori' => $faq->kategori ?? '',
                        'urutan' => $faq->urutan,
                        'aktif' => (bool) $faq->aktif,
                    ];
                @endphp
                <article class="rounded-2xl border border-[var(--line)] bg-[var(--bg)]/35 p-4">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono-num text-[11px] font-bold text-[#0060BF]">#{{ $faq->urutan }}</span>
                                @if ($faq->kategori)
                                    <span class="rounded-full bg-[#FF6600]/12 px-2.5 py-0.5 text-[10px] font-bold text-[#C2410C]">
                                        {{ $faq->kategori }}
                                    </span>
                                @endif
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $faq->aktif,
                                    'bg-slate-200 text-slate-700' => ! $faq->aktif,
                                ])>
                                    {{ $faq->aktif ? 'Aktif' : 'Disembunyikan' }}
                                </span>
                            </div>

                            <h3 class="mt-2 text-sm font-bold text-[var(--navy)]">{{ $faq->pertanyaan }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)]">{{ $faq->jawaban }}</p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <button
                                type="button"
                                @click="editData = {{ \Illuminate\Support\Js::from($payloadEdit) }}"
                                class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                            >
                                Ubah
                            </button>
                            <form method="POST" action="{{ route('konten-publik.faq.destroy', $faq) }}" onsubmit="return confirm('Hapus pertanyaan umum ini secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                                >
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Modal Ubah FAQ --}}
    <div
        x-show="editData !== null"
        x-cloak
        @click.self="editData = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-faq-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl" x-show="editData">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex items-center justify-between border-b border-[var(--line)] px-6 py-4">
                <h3 id="modal-edit-faq-title" class="text-sm font-bold text-[var(--ink)]">Ubah Pertanyaan Umum (FAQ)</h3>
                <button type="button" @click="editData = null" aria-label="Tutup modal" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <template x-if="editData">
                <form method="POST" :action="editData.action" class="space-y-3.5 p-6">
                @csrf
                @method('PUT')
                <div>
                    <label class="field-label">Pertanyaan</label>
                    <input name="pertanyaan" type="text" required maxlength="255" x-model="editData.pertanyaan" class="field-input">
                </div>

                <div>
                    <label class="field-label">Jawaban</label>
                    <textarea name="jawaban" rows="4" required maxlength="2000" x-model="editData.jawaban" class="field-textarea"></textarea>
                </div>

                <div class="grid gap-3.5 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="field-label">Kategori (Opsional)</label>
                        <input name="kategori" type="text" maxlength="80" x-model="editData.kategori" class="field-input">
                    </div>
                    <div>
                        <label class="field-label">Urutan</label>
                        <input name="urutan" type="number" min="0" max="999" x-model="editData.urutan" class="field-input font-mono-num">
                    </div>
                </div>

                <div>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                        <input type="checkbox" name="aktif" value="1" x-model="editData.aktif" class="h-4 w-4 accent-[#0082FF]">
                        <span>Tampilkan di Beranda</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                    <button type="button" @click="editData = null" class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                        Batal
                    </button>
                    <button type="submit" class="btn-primary h-9 cursor-pointer px-4 text-xs font-semibold">
                        Simpan Perubahan
                    </button>
                </div>
                </form>
            </template>
        </div>
    </div>
</section>
