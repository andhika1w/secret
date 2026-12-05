<section
    x-data="{
        tambahTerbuka: {{ $errors->hasAny(['nama', 'jabatan', 'angkatan', 'isi']) ? 'true' : 'false' }},
        editData: null
    }"
    @keydown.escape.window="editData = null"
    class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
        <div>
            <h2 class="text-base font-bold text-[var(--ink)]">Daftar Testimoni Publik</h2>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Ditampilkan pada bagian carousel Testimoni Anggota &amp; Alumni di halaman Beranda.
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
            <span x-text="tambahTerbuka ? 'Tutup Formulir' : 'Tambah Testimoni'">Tambah Testimoni</span>
        </button>
    </div>

    {{-- Formulir Tambah Testimoni --}}
    <div x-show="tambahTerbuka" x-cloak class="mt-5 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-4 sm:p-5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-[#0060BF]">Tambah Testimoni Baru</h3>
        <form method="POST" action="{{ route('konten-publik.testimoni.store') }}" class="mt-4 grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <div>
                <label for="testimoni_nama" class="field-label">Nama Lengkap</label>
                <input id="testimoni_nama" name="nama" type="text" required maxlength="120" value="{{ old('nama') }}" placeholder="Contoh: Raka Pratama" class="field-input">
            </div>

            <div>
                <label for="testimoni_jabatan" class="field-label">Jabatan / Peran</label>
                <input id="testimoni_jabatan" name="jabatan" type="text" required maxlength="120" value="{{ old('jabatan') }}" placeholder="Contoh: Alumni & Ketua Periode 2024" class="field-input">
            </div>

            <div>
                <label for="testimoni_angkatan" class="field-label">Angkatan (Opsional)</label>
                <input id="testimoni_angkatan" name="angkatan" type="text" maxlength="10" value="{{ old('angkatan') }}" placeholder="Contoh: 2023" class="field-input font-mono-num">
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="testimoni_isi" class="field-label">Kutipan Testimoni</label>
                <textarea id="testimoni_isi" name="isi" rows="3" required maxlength="1000" placeholder="Tuliskan pengalaman atau kesan selama bergabung di Biro TI..." class="field-textarea">{{ old('isi') }}</textarea>
            </div>

            <div>
                <label for="testimoni_urutan" class="field-label">Urutan Tampil</label>
                <input id="testimoni_urutan" name="urutan" type="number" min="0" max="999" value="{{ old('urutan', 0) }}" class="field-input font-mono-num">
            </div>

            <div class="flex items-end pb-2.5">
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                    <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 accent-[#0082FF]">
                    <span>Tampilkan di Beranda</span>
                </label>
            </div>

            <div class="flex items-end justify-end">
                <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                    Simpan Testimoni
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar Testimoni --}}
    @if ($daftarTestimoni->isEmpty())
        <p class="py-10 text-center text-sm text-[var(--ink-muted)]">Belum ada testimoni yang ditambahkan.</p>
    @else
        <div class="mt-5 grid gap-4 md:grid-cols-2">
            @foreach ($daftarTestimoni as $testimoni)
                @php
                    $payloadEdit = [
                        'action' => route('konten-publik.testimoni.update', $testimoni),
                        'nama' => $testimoni->nama,
                        'jabatan' => $testimoni->jabatan,
                        'angkatan' => $testimoni->angkatan ?? '',
                        'isi' => $testimoni->isi,
                        'urutan' => $testimoni->urutan,
                        'aktif' => (bool) $testimoni->aktif,
                    ];
                @endphp
                <article class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-[var(--bg)]/35 p-4">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-[var(--navy)]">{{ $testimoni->nama }}</h3>
                                <p class="text-xs text-[var(--ink-muted)]">
                                    {{ $testimoni->jabatan }}
                                    @if ($testimoni->angkatan)
                                        &middot; <span class="font-mono-num">Angkatan {{ $testimoni->angkatan }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $testimoni->aktif,
                                    'bg-slate-200 text-slate-700' => ! $testimoni->aktif,
                                ])>
                                    {{ $testimoni->aktif ? 'Aktif' : 'Disembunyikan' }}
                                </span>
                                <span class="font-mono-num text-[11px] font-semibold text-[var(--ink-muted)]">#{{ $testimoni->urutan }}</span>
                            </div>
                        </div>

                        <p class="mt-3 text-xs leading-relaxed text-[var(--ink)] italic">
                            &ldquo;{{ $testimoni->isi }}&rdquo;
                        </p>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-2 border-t border-[var(--line)] pt-3">
                        <button
                            type="button"
                            @click="editData = {{ \Illuminate\Support\Js::from($payloadEdit) }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                        >
                            Ubah
                        </button>
                        <form method="POST" action="{{ route('konten-publik.testimoni.destroy', $testimoni) }}" onsubmit="return confirm('Hapus testimoni ini secara permanen?')">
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
                </article>
            @endforeach
        </div>
    @endif

    {{-- Modal Ubah Testimoni --}}
    <div
        x-show="editData !== null"
        x-cloak
        @click.self="editData = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-testimoni-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl" x-show="editData">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex items-center justify-between border-b border-[var(--line)] px-6 py-4">
                <h3 id="modal-edit-testimoni-title" class="text-sm font-bold text-[var(--ink)]">Ubah Testimoni</h3>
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
                    <label class="field-label">Nama Lengkap</label>
                    <input name="nama" type="text" required maxlength="120" x-model="editData.nama" class="field-input">
                </div>

                <div class="grid gap-3.5 sm:grid-cols-2">
                    <div>
                        <label class="field-label">Jabatan / Peran</label>
                        <input name="jabatan" type="text" required maxlength="120" x-model="editData.jabatan" class="field-input">
                    </div>
                    <div>
                        <label class="field-label">Angkatan (Opsional)</label>
                        <input name="angkatan" type="text" maxlength="10" x-model="editData.angkatan" class="field-input font-mono-num">
                    </div>
                </div>

                <div>
                    <label class="field-label">Kutipan Testimoni</label>
                    <textarea name="isi" rows="4" required maxlength="1000" x-model="editData.isi" class="field-textarea"></textarea>
                </div>

                <div class="grid gap-3.5 sm:grid-cols-2">
                    <div>
                        <label class="field-label">Urutan</label>
                        <input name="urutan" type="number" min="0" max="999" x-model="editData.urutan" class="field-input font-mono-num">
                    </div>
                    <div class="flex items-end pb-2.5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" x-model="editData.aktif" class="h-4 w-4 accent-[#0082FF]">
                            <span>Tampil Aktif</span>
                        </label>
                    </div>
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
