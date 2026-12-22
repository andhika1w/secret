@php
    $jumlahUnggulanAktif = $daftarProgram->where('unggulan', true)->where('aktif', true)->count();
@endphp

<section
    x-data="{
        tambahTerbuka: {{ $errors->hasAny(['judul', 'kategori', 'ringkasan', 'gambar', 'tautan', 'periode', 'status']) ? 'true' : 'false' }},
        pratinjauTambah: null,
        editData: null,
        pratinjauEdit: null,
        hapusGambarEdit: false,
        pilihGambarTambah(event) {
            const file = event.target.files?.[0];
            if (!file) {
                this.pratinjauTambah = null;
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => { this.pratinjauTambah = e.target?.result ?? null; };
            reader.readAsDataURL(file);
        },
        bukaEdit(payload) {
            this.editData = { ...payload };
            this.pratinjauEdit = null;
            this.hapusGambarEdit = false;
        },
        pilihGambarEdit(event) {
            const file = event.target.files?.[0];
            if (!file) {
                this.pratinjauEdit = null;
                return;
            }
            this.hapusGambarEdit = false;
            const reader = new FileReader();
            reader.onload = (e) => { this.pratinjauEdit = e.target?.result ?? null; };
            reader.readAsDataURL(file);
        }
    }"
    @keydown.escape.window="editData = null"
    class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base font-bold text-[var(--ink)]">Daftar Program &amp; Kegiatan Unggulan</h2>
                <span class="font-mono-num rounded-md bg-[#FF6600]/12 px-2 py-0.5 text-[11px] font-bold text-[#C2410C]">
                    {{ $jumlahUnggulanAktif }} tampil di Beranda
                </span>
            </div>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Kegiatan bertanda <strong>Unggulan</strong> tampil berurutan di Beranda dan dapat ditambah seiring waktu. Gambar bersifat opsional (dibiarkan kosong bila belum ada).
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
            <span x-text="tambahTerbuka ? 'Tutup Formulir' : 'Tambah Kegiatan'">Tambah Kegiatan</span>
        </button>
    </div>

    {{-- Formulir Tambah Program / Kegiatan --}}
    <div x-show="tambahTerbuka" x-cloak class="mt-5 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-4 sm:p-5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-[#0060BF]">Tambah Kegiatan / Program Baru</h3>
        <form method="POST" action="{{ route('konten-publik.program.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-4 lg:grid-cols-12">
            @csrf
            {{-- Pratinjau & Unggah Gambar Kegiatan --}}
            <div class="lg:col-span-5">
                <label for="program_gambar" class="field-label">
                    Gambar Kegiatan <span class="font-normal text-[var(--ink-muted)]">(Opsional, maks. 4 MB)</span>
                </label>
                <div class="mt-1.5 aspect-[16/10] w-full overflow-hidden rounded-xl border border-dashed border-[var(--line)] bg-white">
                    <template x-if="pratinjauTambah">
                        <img :src="pratinjauTambah" alt="Pratinjau gambar kegiatan" class="h-full w-full object-cover">
                    </template>
                    <template x-if="!pratinjauTambah">
                        <div class="flex h-full w-full flex-col items-center justify-center gap-1.5 p-4 text-center text-xs text-[var(--ink-muted)]">
                            <span class="font-semibold text-[var(--ink)]">Kosong (Tanpa Foto)</span>
                            <span class="text-[11px]">Pilih foto JPG, PNG, atau WEBP bila sudah tersedia</span>
                        </div>
                    </template>
                </div>
                <input
                    id="program_gambar"
                    name="gambar"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    @change="pilihGambarTambah($event)"
                    class="field-input mt-2 h-auto py-1.5 text-xs file:mr-2.5 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#0060BF]"
                >
                @error('gambar')
                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Kolom Isian Judul, Kategori, Keterangan --}}
            <div class="grid content-start gap-3.5 sm:grid-cols-2 lg:col-span-7">
                <div class="sm:col-span-2">
                    <label for="program_judul" class="field-label">Judul Kegiatan</label>
                    <input id="program_judul" name="judul" type="text" required maxlength="180" value="{{ old('judul') }}" placeholder="Contoh: SEMNASTI" class="field-input">
                    @error('judul')
                        <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="program_kategori" class="field-label">Subjudul / Kategori</label>
                    <input id="program_kategori" name="kategori" type="text" required maxlength="80" value="{{ old('kategori') }}" placeholder="Contoh: Seminar Nasional Teknik Informatika" class="field-input">
                    @error('kategori')
                        <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="program_divisi" class="field-label">Divisi Penanggung Jawab</label>
                    <select id="program_divisi" name="divisi_id" class="field-input">
                        <option value="">Lintas Divisi / Inti</option>
                        @foreach ($daftarDivisi as $divisi)
                            <option value="{{ $divisi->id }}" @selected((int) old('divisi_id') === $divisi->id)>{{ $divisi->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="program_ringkasan" class="field-label">Keterangan Kegiatan</label>
                    <textarea id="program_ringkasan" name="ringkasan" rows="3" required maxlength="1500" placeholder="Jelaskan gambaran kegiatan, tujuan, dan sasaran peserta..." class="field-textarea">{{ old('ringkasan') }}</textarea>
                    @error('ringkasan')
                        <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="program_tautan" class="field-label">Tautan Resmi / Website <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                    <input id="program_tautan" name="tautan" type="url" maxlength="255" value="{{ old('tautan') }}" placeholder="https://..." class="field-input">
                    @error('tautan')
                        <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label for="program_periode" class="field-label">Periode</label>
                        <input id="program_periode" name="periode" type="text" required maxlength="20" value="{{ old('periode', '2026/2027') }}" class="field-input font-mono-num px-2.5 text-xs">
                    </div>
                    <div>
                        <label for="program_status" class="field-label">Status</label>
                        <select id="program_status" name="status" required class="field-input px-2 text-xs">
                            <option value="berjalan" @selected(old('status', 'berjalan') === 'berjalan')>Berjalan</option>
                            <option value="terjadwal" @selected(old('status') === 'terjadwal')>Terjadwal</option>
                            <option value="selesai" @selected(old('status') === 'selesai')>Selesai</option>
                        </select>
                    </div>
                    <div>
                        <label for="program_urutan" class="field-label">Urutan</label>
                        <input id="program_urutan" name="urutan" type="number" min="0" max="999" value="{{ old('urutan', $jumlahUnggulanAktif + 1) }}" class="field-input font-mono-num px-2.5 text-xs">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 border-t border-[var(--line)] pt-4 lg:col-span-12">
                <div class="flex flex-wrap items-center gap-5">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-[var(--ink)]">
                        <input type="checkbox" name="unggulan" value="1" @checked(old('unggulan', true)) class="h-4 w-4 accent-[#FF6600]">
                        <span>Tampilkan di Program Unggulan Beranda</span>
                    </label>
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                        <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 accent-[#0082FF]">
                        <span>Tampilkan di Publik</span>
                    </label>
                </div>

                <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                    Simpan Kegiatan
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar Program --}}
    @if ($daftarProgram->isEmpty())
        <p class="py-10 text-center text-sm text-[var(--ink-muted)]">Belum ada program publik yang ditambahkan.</p>
    @else
        <div class="mt-5 grid gap-4 md:grid-cols-2">
            @foreach ($daftarProgram as $program)
                @php
                    $urlGambarAdmin = $program->urlGambar();
                    $payloadEdit = [
                        'action' => route('konten-publik.program.update', $program),
                        'judul' => $program->judul,
                        'divisi_id' => $program->divisi_id ? (string) $program->divisi_id : '',
                        'kategori' => $program->kategori,
                        'ringkasan' => $program->ringkasan,
                        'tautan' => $program->tautan ?? '',
                        'gambar_url' => $urlGambarAdmin,
                        'periode' => $program->periode,
                        'status' => $program->status,
                        'urutan' => $program->urutan,
                        'unggulan' => (bool) $program->unggulan,
                        'aktif' => (bool) $program->aktif,
                    ];
                @endphp
                <article class="flex flex-col justify-between overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--bg)]/35">
                    <div>
                        <div class="relative aspect-[16/9] w-full overflow-hidden border-b border-[var(--line)] bg-[var(--bg)]">
                            @if ($urlGambarAdmin)
                                <img src="{{ $urlGambarAdmin }}" alt="Foto {{ $program->judul }}" loading="lazy" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full flex-col items-center justify-center gap-1 text-center text-xs text-[var(--ink-muted)]/75">
                                    <span class="font-medium">Gambar masih kosong</span>
                                    <span class="text-[11px]">Klik Ubah untuk mengunggah dokumentasi</span>
                                </div>
                            @endif

                            <span class="font-mono-num absolute top-2.5 right-2.5 rounded-md bg-[#0B1F3A]/85 px-2 py-0.5 text-[11px] font-bold text-white">
                                #{{ str_pad((string) $program->urutan, 2, '0', STR_PAD_LEFT) }}
                            </span>
                        </div>

                        <div class="p-4">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full bg-[#0082FF]/10 px-2.5 py-0.5 text-[10px] font-bold text-[#0060BF]">
                                    {{ $program->kategori }}
                                </span>
                                @if ($program->unggulan)
                                    <span class="rounded-full bg-[#FF6600]/15 px-2.5 py-0.5 text-[10px] font-bold text-[#C2410C]">
                                        Unggulan Beranda
                                    </span>
                                @endif
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $program->aktif,
                                    'bg-slate-200 text-slate-700' => ! $program->aktif,
                                ])>
                                    {{ $program->aktif ? 'Aktif' : 'Disembunyikan' }}
                                </span>
                            </div>

                            <h3 class="mt-2.5 text-sm font-bold text-[var(--navy)]">{{ $program->judul }}</h3>
                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-[var(--ink-muted)]">{{ $program->ringkasan }}</p>

                            <div class="mt-3 flex flex-wrap items-center gap-3 text-[11px] text-[var(--ink-muted)]">
                                <span>Divisi: <strong class="text-[var(--ink)]">{{ $program->divisi?->nama ?? 'Lintas Divisi' }}</strong></span>
                                <span>&bull;</span>
                                <span>Status: <strong class="text-[var(--ink)]">{{ $program->labelStatus() }}</strong></span>
                                <span>&bull;</span>
                                <span class="font-mono-num">{{ $program->periode }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-[var(--line)] bg-white/70 px-4 py-3">
                        <button
                            type="button"
                            @click="bukaEdit({{ \Illuminate\Support\Js::from($payloadEdit) }})"
                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                        >
                            Ubah Gambar &amp; Isi
                        </button>
                        <form method="POST" action="{{ route('konten-publik.program.destroy', $program) }}" onsubmit="return confirm('Hapus program kegiatan ini secara permanen?')">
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

    {{-- Modal Ubah Program / Kegiatan --}}
    <div
        x-show="editData !== null"
        x-cloak
        @click.self="editData = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-program-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-2xl overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl" x-show="editData">
            <div class="flex items-center justify-between bg-[#0B1F3A] px-6 py-4 text-white">
                <div>
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-sky-300">Program Publik</span>
                    <h3 id="modal-edit-program-title" class="text-sm font-bold">Ubah Gambar, Judul, &amp; Keterangan Kegiatan</h3>
                </div>
                <button type="button" @click="editData = null" aria-label="Tutup modal" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-300 hover:bg-white/10 hover:text-white">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <template x-if="editData">
                <form method="POST" :action="editData.action" enctype="multipart/form-data" class="max-h-[80dvh] space-y-4 overflow-y-auto p-6">
                    @csrf
                    @method('PUT')

                    {{-- Pengaturan Gambar Kegiatan --}}
                    <div class="grid gap-4 rounded-xl border border-[var(--line)] bg-[var(--bg)]/55 p-4 sm:grid-cols-12 sm:items-center">
                        <div class="sm:col-span-5">
                            <div class="aspect-[16/10] w-full overflow-hidden rounded-lg border border-[var(--line)] bg-white">
                                <template x-if="pratinjauEdit">
                                    <img :src="pratinjauEdit" alt="Pratinjau foto baru" class="h-full w-full object-cover">
                                </template>
                                <template x-if="!pratinjauEdit && editData.gambar_url && !hapusGambarEdit">
                                    <img :src="editData.gambar_url" :alt="'Foto ' + editData.judul" class="h-full w-full object-cover">
                                </template>
                                <template x-if="!pratinjauEdit && (!editData.gambar_url || hapusGambarEdit)">
                                    <div class="flex h-full w-full items-center justify-center p-3 text-center text-[11px] font-medium text-[var(--ink-muted)]">
                                        Gambar kosong
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="space-y-2 sm:col-span-7">
                            <label for="edit_program_gambar" class="field-label">Gambar Kegiatan <span class="font-normal text-[var(--ink-muted)]">(JPG, PNG, WEBP maks. 4 MB)</span></label>
                            <input
                                id="edit_program_gambar"
                                name="gambar"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                @change="pilihGambarEdit($event)"
                                class="field-input mt-1 h-auto bg-white py-1.5 text-xs file:mr-2.5 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-[#0060BF]"
                            >
                            <template x-if="editData.gambar_url">
                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-rose-700">
                                    <input type="checkbox" name="hapus_gambar" value="1" x-model="hapusGambarEdit" class="h-3.5 w-3.5 rounded accent-rose-600">
                                    <span>Kosongkan / hapus gambar saat ini</span>
                                </label>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="field-label">Judul Kegiatan</label>
                        <input name="judul" type="text" required maxlength="180" x-model="editData.judul" class="field-input">
                    </div>

                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div>
                            <label class="field-label">Subjudul / Kategori</label>
                            <input name="kategori" type="text" required maxlength="80" x-model="editData.kategori" class="field-input">
                        </div>
                        <div>
                            <label class="field-label">Divisi</label>
                            <select name="divisi_id" x-model="editData.divisi_id" class="field-input">
                                <option value="">Lintas Divisi / Inti</option>
                                @foreach ($daftarDivisi as $divisi)
                                    <option value="{{ $divisi->id }}">{{ $divisi->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="field-label">Keterangan Kegiatan</label>
                        <textarea name="ringkasan" rows="3" required maxlength="1500" x-model="editData.ringkasan" class="field-textarea"></textarea>
                    </div>

                    <div class="grid gap-3.5 sm:grid-cols-3">
                        <div class="sm:col-span-3">
                            <label class="field-label">Tautan Resmi / Website <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                            <input name="tautan" type="url" maxlength="255" x-model="editData.tautan" placeholder="https://..." class="field-input">
                        </div>
                        <div>
                            <label class="field-label">Periode</label>
                            <input name="periode" type="text" required maxlength="20" x-model="editData.periode" class="field-input font-mono-num">
                        </div>
                        <div>
                            <label class="field-label">Status</label>
                            <select name="status" required x-model="editData.status" class="field-input">
                                <option value="berjalan">Sedang Berjalan</option>
                                <option value="terjadwal">Akan Datang</option>
                                <option value="selesai">Terlaksana</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label">Urutan</label>
                            <input name="urutan" type="number" min="0" max="999" x-model="editData.urutan" class="field-input font-mono-num">
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-5 pt-1">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-[var(--ink)]">
                            <input type="checkbox" name="unggulan" value="1" x-model="editData.unggulan" class="h-4 w-4 accent-[#FF6600]">
                            <span>Tampilkan di Program Unggulan Beranda</span>
                        </label>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" x-model="editData.aktif" class="h-4 w-4 accent-[#0082FF]">
                            <span>Tampil Aktif di Publik</span>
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
