<div
    x-data="{
        daftarBerkas: [],
        peringatan: '',
        tambahBerkas(event) {
            this.peringatan = '';
            const dipilih = Array.from(event.target.files || []);
            if (!dipilih.length) return;

            for (const file of dipilih) {
                if (this.daftarBerkas.length >= 3) {
                    this.peringatan = 'Maksimal 3 berkas proposal yang dapat dipilih.';
                    break;
                }
                const sudahAda = this.daftarBerkas.some((f) => f.name === file.name && f.size === file.size);
                if (!sudahAda) {
                    this.daftarBerkas.push(file);
                }
            }

            event.target.value = '';
            this.sinkronInput();
        },
        hapusBerkas(idx) {
            this.peringatan = '';
            this.daftarBerkas.splice(idx, 1);
            this.sinkronInput();
        },
        sinkronInput() {
            const dt = new DataTransfer();
            this.daftarBerkas.forEach((f) => dt.items.add(f));
            this.$refs.inputUtama.files = dt.files;
        },
        formatUkuran(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(2) + ' MB';
        }
    }"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="field-label" for="{{ $idInput }}">
            {{ $judulLabel }}
            <span class="font-normal text-[var(--ink-muted)]">{{ $keteranganLabel }}</span>
        </label>
        <span class="font-mono-num rounded-full border border-[var(--line)] bg-[var(--surface-muted)] px-2.5 py-0.5 text-[11px] font-bold text-[var(--ink-muted)]">
            <span x-text="daftarBerkas.length">0</span> / 3 berkas
        </span>
    </div>

    {{-- Input sesungguhnya yang dikirim bersama form --}}
    <input
        type="file"
        name="berkas_proposal[]"
        multiple
        accept=".pdf,.doc,.docx,.xls,.xlsx"
        x-ref="inputUtama"
        class="sr-only"
        tabindex="-1"
    >

    {{-- Input pemilih bertahap (agar bisa pilih sekaligus atau tambah satu per satu hingga 3 file) --}}
    <input
        id="{{ $idInput }}"
        type="file"
        multiple
        accept=".pdf,.doc,.docx,.xls,.xlsx"
        x-ref="pickerBaru"
        @change="tambahBerkas($event)"
        class="sr-only"
    >

    <div class="mt-1.5 rounded-xl border border-dashed border-[#0082FF]/40 bg-[#0082FF]/[0.03] p-3.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-[var(--ink-muted)]">
                Format: <strong>PDF, DOC, DOCX, XLS, XLSX</strong> (maks 10 MB/berkas, maks 3 berkas).
            </p>
            <button
                type="button"
                x-show="daftarBerkas.length < 3"
                @click="$refs.pickerBaru.click()"
                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-xl border border-[#0082FF]/30 bg-white px-3.5 text-xs font-bold text-[var(--accent-text)] shadow-2xs transition-colors hover:bg-[#0082FF] hover:text-white"
            >
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                </svg>
                <span x-text="daftarBerkas.length === 0 ? 'Pilih Berkas Proposal' : 'Tambah Berkas Lagi'"></span>
            </button>
        </div>

        <template x-if="daftarBerkas.length > 0">
            <ul class="mt-3 space-y-2">
                <template x-for="(berkas, idx) in daftarBerkas" :key="berkas.name + '-' + berkas.size + '-' + idx">
                    <li class="flex items-center justify-between gap-3 rounded-xl border border-[var(--line)] bg-white px-3 py-2 text-xs">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="font-mono-num inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[#0082FF]/12 text-[11px] font-bold text-[var(--accent-text)]"
                                x-text="idx + 1"
                            ></span>
                            <span class="truncate font-semibold text-[var(--ink)]" x-text="berkas.name"></span>
                            <span class="font-mono-num shrink-0 text-[11px] text-[var(--ink-muted)]" x-text="formatUkuran(berkas.size)"></span>
                        </div>
                        <button
                            type="button"
                            @click="hapusBerkas(idx)"
                            class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg text-rose-600 transition-colors hover:bg-rose-50"
                            title="Hapus berkas ini"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </li>
                </template>
            </ul>
        </template>

        <p x-show="peringatan !== ''" x-cloak class="mt-2 text-xs font-semibold text-orange-700" x-text="peringatan"></p>
    </div>

    @error('berkas_proposal')
        <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
    @enderror
    @foreach ($errors->get('berkas_proposal.*') as $daftarPesan)
        @foreach ($daftarPesan as $pesan)
            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $pesan }}</p>
        @endforeach
    @endforeach
</div>
