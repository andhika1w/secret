@php
    $idCatatanKeputusan = 'catatan_keputusan_'.strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', $labelDokumen));
@endphp

<section
    x-data="{ keputusan: @js(old('keputusan', 'disetujui')) }"
    class="overflow-hidden rounded-2xl border-2 border-[#0082FF]/35 bg-white shadow-sm"
>
    <div class="h-1.5 bg-gradient-to-r from-[#0082FF] to-[#FF6600]"></div>
    <div class="p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#0082FF]">
                    Giliran Keputusan Anda — Tahap {{ $tahapAktif['urutan'] }}
                </p>
                <h2 class="mt-0.5 text-base font-bold text-[var(--ink)]">
                    {{ $tahapAktif['label'] }} ({{ $labelDokumen }})
                </h2>
            </div>
            <span class="inline-flex items-center rounded-full bg-[#FF6600]/10 px-3 py-1 text-xs font-bold text-[#FF6600]">
                Menunggu Tindakan
            </span>
        </div>

        <form method="POST" action="{{ $actionUrl }}" class="mt-4 space-y-4">
            @csrf

            <div>
                <span class="field-label">Pilih Keputusan</span>
                <div class="mt-1.5 grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                    <label
                        class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3 text-xs font-bold transition-colors"
                        :class="keputusan === 'disetujui' ? 'border-emerald-500 bg-emerald-50 text-emerald-800 ring-2 ring-emerald-500/20' : 'border-[var(--line)] bg-white text-[var(--ink)] hover:bg-[var(--surface-muted)]'"
                    >
                        <input
                            type="radio"
                            name="keputusan"
                            value="disetujui"
                            x-model="keputusan"
                            class="h-4 w-4 accent-emerald-600"
                        >
                        <span>Setujui &amp; Lanjutkan</span>
                    </label>

                    <label
                        class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3 text-xs font-bold transition-colors"
                        :class="keputusan === 'revisi' ? 'border-[#FF6600] bg-orange-50 text-orange-900 ring-2 ring-[#FF6600]/20' : 'border-[var(--line)] bg-white text-[var(--ink)] hover:bg-[var(--surface-muted)]'"
                    >
                        <input
                            type="radio"
                            name="keputusan"
                            value="revisi"
                            x-model="keputusan"
                            class="h-4 w-4 accent-[#FF6600]"
                        >
                        <span>Kembalikan untuk Revisi</span>
                    </label>

                    <label
                        class="flex cursor-pointer items-center gap-2.5 rounded-xl border p-3 text-xs font-bold transition-colors"
                        :class="keputusan === 'ditolak' ? 'border-rose-500 bg-rose-50 text-rose-900 ring-2 ring-rose-500/20' : 'border-[var(--line)] bg-white text-[var(--ink)] hover:bg-[var(--surface-muted)]'"
                    >
                        <input
                            type="radio"
                            name="keputusan"
                            value="ditolak"
                            x-model="keputusan"
                            class="h-4 w-4 accent-rose-600"
                        >
                        <span>Tolak {{ $labelDokumen }}</span>
                    </label>
                </div>
            </div>

            <div>
                <label for="{{ $idCatatanKeputusan }}" class="field-label">
                    Catatan / Alasan Keputusan
                    <span
                        x-show="keputusan === 'revisi' || keputusan === 'ditolak'"
                        class="ml-1 font-bold text-orange-700"
                    >
                        (Wajib minimal 10 karakter)
                    </span>
                    <span
                        x-show="keputusan === 'disetujui'"
                        class="ml-1 font-normal text-[var(--ink-muted)]"
                    >
                        (Opsional)
                    </span>
                </label>
                <textarea
                    id="{{ $idCatatanKeputusan }}"
                    name="catatan"
                    rows="3"
                    maxlength="2000"
                    x-bind:required="keputusan === 'revisi' || keputusan === 'ditolak'"
                    placeholder="Tuliskan catatan verifikasi, arahan perbaikan, atau alasan penolakan..."
                    class="field-textarea mt-1"
                >{{ old('catatan') }}</textarea>
                @error('catatan')
                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <button
                    type="submit"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-colors"
                    :class="{
                        'bg-emerald-600 hover:bg-emerald-700': keputusan === 'disetujui',
                        'bg-[#FF6600] hover:bg-orange-600': keputusan === 'revisi',
                        'bg-rose-600 hover:bg-rose-700': keputusan === 'ditolak',
                    }"
                >
                    <span x-text="keputusan === 'disetujui' ? 'Simpan Persetujuan' : (keputusan === 'revisi' ? 'Kirim Permintaan Revisi' : 'Tolak Dokumen')"></span>
                </button>
            </div>
        </form>
    </div>
</section>
