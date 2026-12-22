@php
    $jumlahDivisiAktif = $daftarDivisi->where('aktif', true)->count();
    $konteksFormDivisi = (string) old('_konteks_form', '');
    $adaErrorDivisiInput = $errors->hasAny(['kode', 'nama', 'deskripsi']);
    $bukaModalTambahAwal = $adaErrorDivisiInput && $konteksFormDivisi === 'tambah_divisi';

    $editDivisiAwal = null;
    if ($adaErrorDivisiInput && str_starts_with($konteksFormDivisi, 'edit_divisi_')) {
        $idGagal = (int) substr($konteksFormDivisi, strlen('edit_divisi_'));
        $divisiGagal = $daftarDivisi->firstWhere('id', $idGagal);
        if ($divisiGagal !== null) {
            $editDivisiAwal = [
                'id' => (int) $divisiGagal->id,
                'kode' => (string) old('kode', $divisiGagal->kode),
                'nama' => (string) old('nama', $divisiGagal->nama),
                'deskripsi' => (string) old('deskripsi', $divisiGagal->deskripsi ?? ''),
                'aktif' => (bool) old('aktif', false),
                'users_count' => (int) $divisiGagal->users_count,
                'update_url' => route('anggota-divisi.divisi.update', $divisiGagal),
                'delete_url' => route('anggota-divisi.divisi.destroy', $divisiGagal),
            ];
        }
    }
@endphp

<section
    x-data="{
        tambahDivisiTerbuka: {{ \Illuminate\Support\Js::from($bukaModalTambahAwal) }},
        editDivisi: {{ \Illuminate\Support\Js::from($editDivisiAwal) }},
        konfirmasiHapus: false,
        bukaEdit(payload) {
            this.editDivisi = { ...payload };
            this.konfirmasiHapus = false;
        },
        tutupModal() {
            this.tambahDivisiTerbuka = false;
            this.editDivisi = null;
            this.konfirmasiHapus = false;
        }
    }"
    @keydown.escape.window="tutupModal()"
    class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs"
>
    {{-- Kepala Indeks Unit Kerja --}}
    <div class="flex flex-col justify-between gap-3 border-b border-[var(--line)] bg-[var(--bg)]/55 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base font-bold tracking-tight text-[var(--navy)]">Pantau Seluruh Divisi</h2>
                <span class="font-mono-num inline-flex items-center rounded-md border border-[var(--line)] bg-white px-2 py-0.5 text-[11px] font-semibold text-[var(--ink-muted)]">
                    {{ $jumlahDivisiAktif }}/{{ $daftarDivisi->count() }} aktif
                </span>
            </div>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Pilih baris unit untuk menyaring anggota di bawah, atau buka <strong>Kelola</strong> untuk memperbarui struktur.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <a
                href="{{ route('anggota-divisi.index', ['divisi_id' => 'inti']) }}"
                @class([
                    'inline-flex h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-semibold no-underline transition-colors',
                    'border-[#0B1F3A] bg-[#0B1F3A] text-white' => $rawDivisi === 'inti',
                    'border-[var(--line)] bg-white text-[var(--ink)] hover:border-[#0082FF] hover:text-[#0060BF]' => $rawDivisi !== 'inti',
                ])
            >
                <span>Pengurus Inti</span>
            </a>

            @if ($sudahFilterDivisi)
                <a
                    href="{{ route('anggota-divisi.index') }}"
                    class="inline-flex h-9 items-center gap-1 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink-muted)] no-underline transition-colors hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700"
                >
                    <span>Reset Filter</span>
                </a>
            @endif

            @if ($bisaCrud)
                <button
                    type="button"
                    @click="tambahDivisiTerbuka = true"
                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg bg-[#0082FF] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1]"
                >
                    <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                    </svg>
                    <span>Divisi Baru</span>
                </button>
            @endif
        </div>
    </div>

    @error('divisi')
        <div role="alert" class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-xs font-semibold text-rose-700 sm:px-6">
            {{ $message }}
        </div>
    @enderror

    {{-- Header Kolom Desktop --}}
    <div class="hidden border-b border-[var(--line)] bg-[#F8FAFD] px-6 py-2 text-[10px] font-bold uppercase tracking-wider text-[var(--ink-muted)] lg:grid lg:grid-cols-12 lg:gap-4">
        <div class="col-span-2">Kode &amp; Status</div>
        <div class="col-span-6">Unit Divisi &amp; Ruang Lingkup</div>
        <div class="col-span-2 text-right">Personel</div>
        <div class="col-span-2 text-right">Tindakan</div>
    </div>

    {{-- Daftar Ledger Baris Divisi (Anti-Stretch, Tanpa Akordeon Sempit) --}}
    @if ($daftarDivisi->isEmpty())
        <div class="px-6 py-10 text-center text-xs text-[var(--ink-muted)]">
            Belum ada divisi terdaftar. Tambahkan divisi baru untuk mulai mengelompokkan anggota.
        </div>
    @else
        <div class="divide-y divide-[var(--line)]">
            @foreach ($daftarDivisi as $divisi)
                @php
                    $sedangAktifFilter = $filterDivisiId === $divisi->id;
                    $persenPersonel = $totalSeluruhAnggota > 0
                        ? min(100, (int) round(($divisi->users_count / $totalSeluruhAnggota) * 100))
                        : 0;
                    $payloadEdit = [
                        'id' => (int) $divisi->id,
                        'kode' => $divisi->kode,
                        'nama' => $divisi->nama,
                        'deskripsi' => $divisi->deskripsi ?? '',
                        'aktif' => (bool) $divisi->aktif,
                        'users_count' => (int) $divisi->users_count,
                        'update_url' => route('anggota-divisi.divisi.update', $divisi),
                        'delete_url' => route('anggota-divisi.divisi.destroy', $divisi),
                    ];
                @endphp

                <div @class([
                    'group relative px-5 py-3.5 transition-colors sm:px-6 lg:grid lg:grid-cols-12 lg:items-center lg:gap-4',
                    'bg-[#E6F2FF]/45' => $sedangAktifFilter,
                    'bg-white hover:bg-[#F8FAFD]' => ! $sedangAktifFilter,
                ])>
                    @if ($sedangAktifFilter)
                        <span aria-hidden="true" class="absolute inset-y-0 left-0 w-1 bg-[#0082FF]"></span>
                    @endif

                    {{-- Kolom 1: Kode Stensil & Status --}}
                    <div class="flex items-center justify-between gap-2 lg:col-span-2 lg:justify-start">
                        <span @class([
                            'font-mono-num inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-bold tracking-wide uppercase',
                            'border-[#0082FF]/40 bg-[#0082FF] text-white' => $sedangAktifFilter,
                            'border-[#0B1F3A]/15 bg-[#0B1F3A]/6 text-[var(--navy)]' => ! $sedangAktifFilter,
                        ])>
                            {{ $divisi->kode }}
                        </span>

                        <span @class([
                            'inline-flex items-center gap-1 text-[11px] font-semibold',
                            'text-emerald-700' => $divisi->aktif,
                            'text-slate-500' => ! $divisi->aktif,
                        ])>
                            <span @class([
                                'h-1.5 w-1.5 rounded-full',
                                'bg-emerald-500' => $divisi->aktif,
                                'bg-slate-400' => ! $divisi->aktif,
                            ])></span>
                            <span class="lg:sr-only xl:not-sr-only">{{ $divisi->aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        </span>
                    </div>

                    {{-- Kolom 2: Nama & Mandat Tugas --}}
                    <div class="mt-2 min-w-0 lg:col-span-6 lg:mt-0">
                        <div class="flex items-center gap-2">
                            <h3 class="truncate text-sm font-bold text-[var(--ink)]">
                                {{ $divisi->nama }}
                            </h3>
                            @if ($sedangAktifFilter)
                                <span class="rounded bg-[#0082FF]/15 px-1.5 py-0.5 text-[10px] font-bold text-[#0060BF]">
                                    Difilter
                                </span>
                            @endif
                        </div>
                        <p class="mt-0.5 line-clamp-1 text-xs text-[var(--ink-muted)]" title="{{ $divisi->deskripsi }}">
                            {{ $divisi->deskripsi ?: 'Belum ada rincian ruang lingkup divisi.' }}
                        </p>
                    </div>

                    {{-- Kolom 3: Kekuatan Personel --}}
                    <div class="mt-3 flex items-center justify-between gap-3 border-t border-[var(--line)]/60 pt-2.5 lg:col-span-2 lg:mt-0 lg:flex-col lg:items-end lg:justify-center lg:gap-1 lg:border-t-0 lg:pt-0">
                        <span class="font-mono-num text-xs font-bold text-[var(--ink)]">
                            {{ $divisi->users_count }} <span class="font-sans font-normal text-[var(--ink-muted)]">anggota</span>
                        </span>
                        <div class="hidden h-1.5 w-20 overflow-hidden rounded-full bg-[var(--surface-muted)] lg:block" aria-hidden="true">
                            <div class="h-full rounded-full bg-[#0082FF]" style="width: {{ $persenPersonel }}%"></div>
                        </div>

                        {{-- Tombol Mobile di Baris Bawah --}}
                        <div class="flex items-center gap-1.5 lg:hidden">
                            <a
                                href="{{ $sedangAktifFilter ? route('anggota-divisi.index') : route('anggota-divisi.index', ['divisi_id' => $divisi->id]) }}"
                                @class([
                                    'inline-flex h-8 items-center rounded-lg border px-2.5 text-xs font-semibold no-underline transition-colors',
                                    'border-[#0082FF] bg-[#0082FF] text-white' => $sedangAktifFilter,
                                    'border-[var(--line)] bg-white text-[#0060BF] hover:border-[#0082FF]' => ! $sedangAktifFilter,
                                ])
                            >
                                {{ $sedangAktifFilter ? 'Tutup Filter' : 'Lihat Anggota' }}
                            </a>

                            @if ($bisaCrud)
                                <button
                                    type="button"
                                    @click="bukaEdit({{ \Illuminate\Support\Js::from($payloadEdit) }})"
                                    class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0B1F3A] hover:bg-[var(--bg)]"
                                >
                                    Kelola
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Kolom 4: Tindakan Desktop --}}
                    <div class="hidden items-center justify-end gap-1.5 lg:col-span-2 lg:flex">
                        <a
                            href="{{ $sedangAktifFilter ? route('anggota-divisi.index') : route('anggota-divisi.index', ['divisi_id' => $divisi->id]) }}"
                            @class([
                                'inline-flex h-8 items-center rounded-lg border px-3 text-xs font-semibold no-underline transition-colors',
                                'border-[#0082FF] bg-[#0082FF] text-white hover:bg-[#006AD1]' => $sedangAktifFilter,
                                'border-[var(--line)] bg-white text-[#0060BF] hover:border-[#0082FF] hover:bg-[#E6F2FF]/40' => ! $sedangAktifFilter,
                            ])
                        >
                            {{ $sedangAktifFilter ? 'Difilter ✓' : 'Anggota' }}
                        </a>

                        @if ($bisaCrud)
                            <button
                                type="button"
                                @click="bukaEdit({{ \Illuminate\Support\Js::from($payloadEdit) }})"
                                title="Ubah atau hapus divisi {{ $divisi->nama }}"
                                class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0B1F3A] hover:bg-[var(--bg)]"
                            >
                                <svg aria-hidden="true" class="h-3.5 w-3.5 text-[var(--ink-muted)]" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z" />
                                    <path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z" />
                                </svg>
                                <span>Kelola</span>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($bisaCrud)
        {{-- Modal Tambah Divisi Baru --}}
        <div
            x-show="tambahDivisiTerbuka"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="tutupModal()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-modal-tambah-divisi"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-[#0B1F3A] px-5 py-4 text-white sm:px-6">
                    <div>
                        <span class="block text-[10px] font-bold uppercase tracking-wider text-sky-300">Struktur Organisasi</span>
                        <h3 id="judul-modal-tambah-divisi" class="text-sm font-bold">Tambah Divisi Baru</h3>
                    </div>
                    <button
                        type="button"
                        @click="tutupModal()"
                        aria-label="Tutup modal"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-300 transition-colors hover:bg-white/10 hover:text-white"
                    >
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('anggota-divisi.divisi.store') }}">
                    @csrf
                    <input type="hidden" name="_konteks_form" value="tambah_divisi">
                    <div class="max-h-[75dvh] space-y-4 overflow-y-auto p-5 sm:p-6">
                        <div class="grid gap-3.5 sm:grid-cols-3">
                            <div>
                                <label for="kode_divisi_baru" class="field-label">Kode Singkat</label>
                                <input
                                    id="kode_divisi_baru"
                                    name="kode"
                                    type="text"
                                    required
                                    maxlength="20"
                                    value="{{ $bukaModalTambahAwal ? old('kode') : '' }}"
                                    placeholder="HUMAS"
                                    class="field-input font-mono-num uppercase"
                                >
                                @error('kode')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="nama_divisi_baru" class="field-label">Nama Divisi</label>
                                <input
                                    id="nama_divisi_baru"
                                    name="nama"
                                    type="text"
                                    required
                                    maxlength="100"
                                    value="{{ $bukaModalTambahAwal ? old('nama') : '' }}"
                                    placeholder="Hubungan Masyarakat"
                                    class="field-input"
                                >
                                @error('nama')
                                    <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="deskripsi_divisi_baru" class="field-label">Ruang Lingkup &amp; Tugas Pokok</label>
                            <textarea
                                id="deskripsi_divisi_baru"
                                name="deskripsi"
                                rows="3"
                                maxlength="500"
                                placeholder="Ringkasan fungsi dan tanggung jawab utama divisi..."
                                class="field-textarea"
                            >{{ $bukaModalTambahAwal ? old('deskripsi') : '' }}</textarea>
                            @error('deskripsi')
                                <p class="mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 px-3.5 py-2.5 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 rounded accent-[#0082FF]">
                            <span>Aktifkan divisi ini untuk penempatan anggota &amp; program kerja</span>
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/60 px-5 py-3.5 sm:px-6">
                        <button
                            type="button"
                            @click="tutupModal()"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)] transition-colors hover:bg-[var(--surface-muted)]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1]"
                        >
                            Simpan Divisi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Kelola / Ubah Divisi --}}
        <div
            x-show="editDivisi !== null"
            x-cloak
            x-transition.opacity.duration.150ms
            @click.self="tutupModal()"
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-modal-edit-divisi"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-[#0B1F3A] px-5 py-4 text-white sm:px-6">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="font-mono-num rounded border border-white/20 bg-white/10 px-2 py-0.5 text-[11px] font-bold uppercase"
                            x-text="editDivisi?.kode || 'DIV'"
                        ></span>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-sky-300">Pengaturan Unit</span>
                            <h3 id="judul-modal-edit-divisi" class="text-sm font-bold">Kelola Divisi</h3>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="tutupModal()"
                        aria-label="Tutup modal"
                        class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-slate-300 transition-colors hover:bg-white/10 hover:text-white"
                    >
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                <template x-if="editDivisi">
                    <div>
                        <form method="POST" :action="editDivisi.update_url">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_konteks_form" :value="'edit_divisi_' + editDivisi.id">
                            <div class="max-h-[70dvh] space-y-4 overflow-y-auto p-5 sm:p-6">
                                @if ($adaErrorDivisiInput && str_starts_with($konteksFormDivisi, 'edit_divisi_'))
                                    <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700">
                                        {{ $errors->first('kode') ?: ($errors->first('nama') ?: $errors->first('deskripsi')) }}
                                    </div>
                                @endif
                                <div class="grid gap-3.5 sm:grid-cols-3">
                                    <div>
                                        <label for="edit-divisi-kode" class="field-label">Kode Singkat</label>
                                        <input
                                            id="edit-divisi-kode"
                                            type="text"
                                            name="kode"
                                            required
                                            maxlength="20"
                                            x-model="editDivisi.kode"
                                            class="field-input font-mono-num uppercase"
                                        >
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="edit-divisi-nama" class="field-label">Nama Divisi</label>
                                        <input
                                            id="edit-divisi-nama"
                                            type="text"
                                            name="nama"
                                            required
                                            maxlength="100"
                                            x-model="editDivisi.nama"
                                            class="field-input"
                                        >
                                    </div>
                                </div>

                                <div>
                                    <label for="edit-divisi-deskripsi" class="field-label">Ruang Lingkup &amp; Tugas Pokok</label>
                                    <textarea
                                        id="edit-divisi-deskripsi"
                                        name="deskripsi"
                                        rows="3"
                                        maxlength="500"
                                        x-model="editDivisi.deskripsi"
                                        placeholder="Deskripsi tugas pokok divisi..."
                                        class="field-textarea"
                                    ></textarea>
                                </div>

                                <label class="flex cursor-pointer items-center gap-2.5 rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 px-3.5 py-2.5 text-xs font-medium text-[var(--ink)]">
                                    <input
                                        type="checkbox"
                                        name="aktif"
                                        value="1"
                                        x-model="editDivisi.aktif"
                                        class="h-4 w-4 rounded accent-[#0082FF]"
                                    >
                                    <span>Divisi aktif beroperasi</span>
                                </label>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[var(--line)] bg-[var(--bg)]/60 px-5 py-3.5 sm:px-6">
                                <div>
                                    <template x-if="editDivisi.users_count === 0 && !konfirmasiHapus">
                                        <button
                                            type="button"
                                            @click="konfirmasiHapus = true"
                                            class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                                        >
                                            Hapus Divisi
                                        </button>
                                    </template>
                                    <template x-if="editDivisi.users_count > 0">
                                        <span class="text-[11px] text-[var(--ink-muted)]" x-text="editDivisi.users_count + ' anggota terdaftar (tidak dapat dihapus)'"></span>
                                    </template>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="tutupModal()"
                                        class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)] transition-colors hover:bg-[var(--surface-muted)]"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="submit"
                                        class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1]"
                                    >
                                        Simpan Perubahan
                                    </button>
                                </div>
                            </div>
                        </form>

                        {{-- Konfirmasi Hapus Divisi Kosong --}}
                        <form
                            x-show="konfirmasiHapus && editDivisi.users_count === 0"
                            method="POST"
                            :action="editDivisi.delete_url"
                            class="flex flex-wrap items-center justify-between gap-2 border-t border-rose-200 bg-rose-50 px-5 py-3 sm:px-6"
                        >
                            @csrf
                            @method('DELETE')
                            <span class="text-xs font-semibold text-rose-800">
                                Hapus permanen divisi <strong x-text="editDivisi.nama"></strong>?
                            </span>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="konfirmasiHapus = false"
                                    class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-rose-200 bg-white px-3 text-xs font-semibold text-[var(--ink)] hover:bg-slate-50"
                                >
                                    Urungkan
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex h-8 cursor-pointer items-center rounded-lg bg-rose-600 px-3 text-xs font-semibold text-white transition-colors hover:bg-rose-700"
                                >
                                    Ya, Hapus
                                </button>
                            </div>
                        </form>
                    </div>
                </template>
            </div>
        </div>
    @endif
</section>
