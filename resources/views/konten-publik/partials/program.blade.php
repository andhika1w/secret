<section
    x-data="{
        tambahTerbuka: {{ $errors->hasAny(['judul', 'kategori', 'ringkasan', 'periode', 'status']) ? 'true' : 'false' }},
        editData: null
    }"
    @keydown.escape.window="editData = null"
    class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
        <div>
            <h2 class="text-base font-bold text-[var(--ink)]">Daftar Program Publik</h2>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Ditampilkan pada Beranda (4 teratas), halaman Program Kerja, dan tab Program di Profil Pengurus.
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
            <span x-text="tambahTerbuka ? 'Tutup Formulir' : 'Tambah Program'">Tambah Program</span>
        </button>
    </div>

    {{-- Formulir Tambah Program --}}
    <div x-show="tambahTerbuka" x-cloak class="mt-5 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-4 sm:p-5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-[#0060BF]">Tambah Program Publik Baru</h3>
        <form method="POST" action="{{ route('konten-publik.program.store') }}" class="mt-4 grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <div class="sm:col-span-2">
                <label for="program_judul" class="field-label">Judul Program</label>
                <input id="program_judul" name="judul" type="text" required maxlength="180" value="{{ old('judul') }}" placeholder="Contoh: Sekolah Rekayasa Perangkat Lunak" class="field-input">
            </div>

            <div>
                <label for="program_kategori" class="field-label">Kategori</label>
                <input id="program_kategori" name="kategori" type="text" required maxlength="80" value="{{ old('kategori') }}" placeholder="Contoh: Akademik & Riset" class="field-input">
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

            <div>
                <label for="program_periode" class="field-label">Periode</label>
                <input id="program_periode" name="periode" type="text" required maxlength="20" value="{{ old('periode', '2026/2027') }}" class="field-input font-mono-num">
            </div>

            <div>
                <label for="program_status" class="field-label">Status Pelaksanaan</label>
                <select id="program_status" name="status" required class="field-input">
                    <option value="berjalan" @selected(old('status', 'berjalan') === 'berjalan')>Sedang Berjalan</option>
                    <option value="terjadwal" @selected(old('status') === 'terjadwal')>Akan Datang</option>
                    <option value="selesai" @selected(old('status') === 'selesai')>Terlaksana</option>
                </select>
            </div>

            <div class="sm:col-span-2 lg:col-span-3">
                <label for="program_ringkasan" class="field-label">Ringkasan Program</label>
                <textarea id="program_ringkasan" name="ringkasan" rows="3" required maxlength="1500" placeholder="Jelaskan tujuan, sasaran peserta, dan gambaran kegiatan..." class="field-textarea">{{ old('ringkasan') }}</textarea>
            </div>

            <div>
                <label for="program_urutan" class="field-label">Urutan Tampil</label>
                <input id="program_urutan" name="urutan" type="number" min="0" max="999" value="{{ old('urutan', 0) }}" class="field-input font-mono-num">
            </div>

            <div class="flex flex-wrap items-end gap-5 pb-2 sm:col-span-2">
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                    <input type="checkbox" name="unggulan" value="1" @checked(old('unggulan')) class="h-4 w-4 accent-[#FF6600]">
                    <span>Tandai Program Unggulan</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                    <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 accent-[#0082FF]">
                    <span>Tampilkan di Publik</span>
                </label>
            </div>

            <div class="flex justify-end sm:col-span-2 lg:col-span-3">
                <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                    Simpan Program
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
                    $payloadEdit = [
                        'action' => route('konten-publik.program.update', $program),
                        'judul' => $program->judul,
                        'divisi_id' => $program->divisi_id ? (string) $program->divisi_id : '',
                        'kategori' => $program->kategori,
                        'ringkasan' => $program->ringkasan,
                        'periode' => $program->periode,
                        'status' => $program->status,
                        'urutan' => $program->urutan,
                        'unggulan' => (bool) $program->unggulan,
                        'aktif' => (bool) $program->aktif,
                    ];
                @endphp
                <article class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-[var(--bg)]/35 p-4">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full bg-[#0082FF]/10 px-2.5 py-0.5 text-[10px] font-bold text-[#0060BF]">
                                    {{ $program->kategori }}
                                </span>
                                @if ($program->unggulan)
                                    <span class="rounded-full bg-[#FF6600]/15 px-2.5 py-0.5 text-[10px] font-bold text-[#C2410C]">
                                        Unggulan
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

                            <span class="font-mono-num text-[11px] font-semibold text-[var(--ink-muted)]">
                                #{{ $program->urutan }}
                            </span>
                        </div>

                        <h3 class="mt-2.5 text-sm font-bold text-[var(--navy)]">{{ $program->judul }}</h3>
                        <p class="mt-1 line-clamp-3 text-xs leading-relaxed text-[var(--ink-muted)]">{{ $program->ringkasan }}</p>

                        <div class="mt-3 flex flex-wrap items-center gap-3 text-[11px] text-[var(--ink-muted)]">
                            <span>Divisi: <strong class="text-[var(--ink)]">{{ $program->divisi?->nama ?? 'Lintas Divisi' }}</strong></span>
                            <span>&bull;</span>
                            <span>Status: <strong class="text-[var(--ink)]">{{ $program->labelStatus() }}</strong></span>
                            <span>&bull;</span>
                            <span class="font-mono-num">{{ $program->periode }}</span>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-2 border-t border-[var(--line)] pt-3">
                        <button
                            type="button"
                            @click="editData = {{ \Illuminate\Support\Js::from($payloadEdit) }}"
                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                        >
                            Ubah
                        </button>
                        <form method="POST" action="{{ route('konten-publik.program.destroy', $program) }}" onsubmit="return confirm('Hapus program publik ini secara permanen?')">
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

    {{-- Modal Ubah Program --}}
    <div
        x-show="editData !== null"
        x-cloak
        @click.self="editData = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-program-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl" x-show="editData">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex items-center justify-between border-b border-[var(--line)] px-6 py-4">
                <h3 id="modal-edit-program-title" class="text-sm font-bold text-[var(--ink)]">Ubah Program Publik</h3>
                <button type="button" @click="editData = null" aria-label="Tutup modal" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <template x-if="editData">
                <form method="POST" :action="editData.action" class="max-h-[80dvh] space-y-3.5 overflow-y-auto p-6">
                @csrf
                @method('PUT')
                <div>
                    <label class="field-label">Judul Program</label>
                    <input name="judul" type="text" required maxlength="180" x-model="editData.judul" class="field-input">
                </div>

                <div class="grid gap-3.5 sm:grid-cols-2">
                    <div>
                        <label class="field-label">Kategori</label>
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
                </div>

                <div>
                    <label class="field-label">Ringkasan</label>
                    <textarea name="ringkasan" rows="3" required maxlength="1500" x-model="editData.ringkasan" class="field-textarea"></textarea>
                </div>

                <div class="grid gap-3.5 sm:grid-cols-3">
                    <div>
                        <label class="field-label">Urutan</label>
                        <input name="urutan" type="number" min="0" max="999" x-model="editData.urutan" class="field-input font-mono-num">
                    </div>
                    <div class="flex items-end pb-2.5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="unggulan" value="1" x-model="editData.unggulan" class="h-4 w-4 accent-[#FF6600]">
                            <span>Unggulan</span>
                        </label>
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
