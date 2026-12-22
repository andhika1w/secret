@extends('layouts.app')

@section('title', 'Galeri Kegiatan Publik')

@section('content')
    <div
        x-data="{
            tambahTerbuka: {{ $errors->any() ? 'true' : 'false' }},
            editItem: null,
            hapusItem: null
        }"
        @keydown.escape.window="editItem = null; hapusItem = null"
        class="space-y-6"
    >
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <span class="rounded bg-[#0082FF]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/30">
                    Dokumentasi Publik
                </span>
                <span class="font-mono-num text-[11px] text-slate-300">
                    {{ $daftarGaleri->count() }} foto &middot; {{ $totalAktif }} tampil aktif
                </span>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-[var(--navy)] sm:text-2xl">Galeri Foto Kegiatan</h1>
                    <p class="mt-1 text-xs text-[var(--ink-muted)] sm:text-sm">
                        Unggah dokumentasi kegiatan yang tampil pada bagian galeri di halaman Beranda.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a href="{{ route('beranda') }}#galeri" target="_blank" rel="noopener noreferrer" class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]">
                        Lihat Galeri &#8599;
                    </a>
                    <button
                        type="button"
                        @click="tambahTerbuka = ! tambahTerbuka"
                        class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white hover:bg-[#006AD1]"
                    >
                        <span x-text="tambahTerbuka ? 'Tutup Form' : '+ Tambah Foto'">+ Tambah Foto</span>
                    </button>
                </div>
            </div>
        </header>

        {{-- Form Unggah Foto --}}
        <section x-show="tambahTerbuka" x-cloak class="rounded-xl border border-[var(--line)] bg-white p-5 shadow-xs sm:p-6">
            <h2 class="text-sm font-bold text-[var(--navy)]">Unggah Foto Kegiatan Baru</h2>
            <form method="POST" action="{{ route('konten-publik.galeri.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
                @csrf
                <div class="sm:col-span-2">
                    <label for="galeri_judul" class="field-label">Judul Kegiatan</label>
                    <input id="galeri_judul" name="judul" type="text" required maxlength="150" value="{{ old('judul') }}" placeholder="Contoh: Workshop UI/UX 2026" class="field-input">
                </div>
                <div>
                    <label for="galeri_kategori" class="field-label">Kategori <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                    <input id="galeri_kategori" name="kategori" type="text" maxlength="60" value="{{ old('kategori') }}" placeholder="Contoh: Pelatihan" class="field-input">
                </div>
                <div>
                    <label for="galeri_tanggal" class="field-label">Tanggal Kegiatan</label>
                    <input id="galeri_tanggal" name="tanggal_kegiatan" type="date" value="{{ old('tanggal_kegiatan') }}" class="field-input font-mono-num">
                </div>
                <div class="sm:col-span-2">
                    <label for="galeri_keterangan" class="field-label">Keterangan Singkat <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                    <input id="galeri_keterangan" name="keterangan" type="text" maxlength="400" value="{{ old('keterangan') }}" placeholder="Deskripsi singkat momen kegiatan..." class="field-input">
                </div>
                <div>
                    <label for="galeri_foto" class="field-label">Berkas Foto <span class="font-normal text-[var(--ink-muted)]">(Maks. 4 MB)</span></label>
                    <input id="galeri_foto" name="foto" type="file" required accept="image/jpeg,image/png,image/webp" class="field-input py-1.5 text-xs file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-[#0B1F3A]/8 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[var(--navy)]">
                </div>
                <div>
                    <label for="galeri_urutan" class="field-label">Urutan</label>
                    <input id="galeri_urutan" name="urutan" type="number" min="0" max="999" placeholder="Otomatis" class="field-input font-mono-num">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2 lg:col-span-4">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                        <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 rounded accent-[#0082FF]">
                        <span>Tampilkan di Beranda publik</span>
                    </label>
                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0B1F3A] px-5 text-xs font-semibold text-white hover:bg-[#132E52]">
                        Unggah Foto
                    </button>
                </div>
            </form>
        </section>

        {{-- Grid Foto Galeri --}}
        @if ($daftarGaleri->isEmpty())
            <div class="rounded-xl border border-dashed border-[var(--line)] bg-white px-6 py-14 text-center">
                <p class="text-sm font-bold text-[var(--navy)]">Belum ada foto dokumentasi</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Klik <strong>+ Tambah Foto</strong> untuk mulai menampilkan galeri kegiatan di halaman Beranda.</p>
            </div>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($daftarGaleri as $item)
                    @php
                        $editPayload = [
                            'action' => route('konten-publik.galeri.update', $item),
                            'judul' => $item->judul,
                            'kategori' => $item->kategori ?? '',
                            'keterangan' => $item->keterangan ?? '',
                            'tanggal_kegiatan' => $item->tanggal_kegiatan?->format('Y-m-d') ?? '',
                            'urutan' => $item->urutan,
                            'aktif' => (bool) $item->aktif,
                        ];
                        $hapusPayload = [
                            'action' => route('konten-publik.galeri.destroy', $item),
                            'judul' => $item->judul,
                        ];
                    @endphp
                    <article class="flex flex-col overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
                        <div class="relative aspect-[16/10] w-full overflow-hidden bg-[var(--bg)]">
                            <img src="{{ $item->urlFoto() }}" alt="{{ $item->judul }}" loading="lazy" class="h-full w-full object-cover">
                            <span @class([
                                'absolute top-2.5 right-2.5 rounded-full px-2 py-0.5 text-[10px] font-bold shadow-xs',
                                'bg-emerald-600 text-white' => $item->aktif,
                                'bg-slate-700 text-white' => ! $item->aktif,
                            ])>
                                {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="flex flex-1 flex-col justify-between p-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                                    <span class="font-mono-num text-[var(--ink-muted)]">#{{ $item->urutan }}</span>
                                    @if ($item->kategori)
                                        <span class="rounded bg-[#E6F2FF] px-2 py-0.5 font-semibold text-[#0060BF]">{{ $item->kategori }}</span>
                                    @endif
                                    @if ($item->tanggal_kegiatan)
                                        <span class="font-mono-num text-[var(--ink-muted)]">{{ $item->tanggal_kegiatan->format('d M Y') }}</span>
                                    @endif
                                </div>
                                <h2 class="mt-1.5 truncate text-sm font-bold text-[var(--navy)]">{{ $item->judul }}</h2>
                                @if ($item->keterangan)
                                    <p class="mt-1 line-clamp-2 text-xs text-[var(--ink-muted)]">{{ $item->keterangan }}</p>
                                @endif
                            </div>

                            <div class="mt-3.5 flex items-center justify-end gap-1.5 border-t border-[var(--line)] pt-3">
                                <button type="button" @click="editItem = {{ \Illuminate\Support\Js::from($editPayload) }}" class="h-8 cursor-pointer rounded-md border border-[var(--line)] bg-white px-3 text-[11px] font-semibold text-[#0060BF] hover:border-[#0082FF]">
                                    Ubah
                                </button>
                                <button type="button" @click="hapusItem = {{ \Illuminate\Support\Js::from($hapusPayload) }}" class="h-8 cursor-pointer rounded-md border border-rose-200 bg-white px-3 text-[11px] font-semibold text-rose-700 hover:bg-rose-50">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        {{-- Modal Edit Foto --}}
        <div x-show="editItem !== null" x-cloak @click.self="editItem = null" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-[var(--line)] bg-[#0B1F3A] px-5 py-3.5 text-white">
                    <h3 class="text-sm font-bold">Ubah Dokumentasi Galeri</h3>
                    <button type="button" @click="editItem = null" aria-label="Tutup" class="cursor-pointer rounded p-1 text-slate-300 hover:bg-white/10 hover:text-white">&times;</button>
                </div>
                <template x-if="editItem">
                    <form method="POST" :action="editItem.action" enctype="multipart/form-data" class="max-h-[80dvh] space-y-3.5 overflow-y-auto p-5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="field-label">Judul Kegiatan</label>
                            <input name="judul" type="text" required maxlength="150" x-model="editItem.judul" class="field-input">
                        </div>
                        <div class="grid gap-3.5 sm:grid-cols-3">
                            <div>
                                <label class="field-label">Kategori</label>
                                <input name="kategori" type="text" maxlength="60" x-model="editItem.kategori" class="field-input">
                            </div>
                            <div>
                                <label class="field-label">Tanggal</label>
                                <input name="tanggal_kegiatan" type="date" x-model="editItem.tanggal_kegiatan" class="field-input font-mono-num">
                            </div>
                            <div>
                                <label class="field-label">Urutan</label>
                                <input name="urutan" type="number" min="0" max="999" x-model="editItem.urutan" class="field-input font-mono-num">
                            </div>
                        </div>
                        <div>
                            <label class="field-label">Keterangan</label>
                            <textarea name="keterangan" rows="2" maxlength="400" x-model="editItem.keterangan" class="field-textarea"></textarea>
                        </div>
                        <div>
                            <label class="field-label">Ganti Foto <span class="font-normal text-[var(--ink-muted)]">(Opsional, maks. 4 MB)</span></label>
                            <input name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="field-input py-1.5 text-xs">
                        </div>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" x-model="editItem.aktif" class="h-4 w-4 rounded accent-[#0082FF]">
                            <span>Tampilkan di Beranda publik</span>
                        </label>
                        <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                            <button type="button" @click="editItem = null" class="h-9 cursor-pointer rounded-lg border border-[var(--line)] px-4 text-xs font-semibold">Batal</button>
                            <button type="submit" class="h-9 cursor-pointer rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white hover:bg-[#006AD1]">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        {{-- Modal Hapus Foto --}}
        <div x-show="hapusItem !== null" x-cloak @click.self="hapusItem = null" role="alertdialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <template x-if="hapusItem">
                    <form method="POST" :action="hapusItem.action">
                        @csrf
                        @method('DELETE')
                        <div class="p-5">
                            <h3 class="text-sm font-bold text-[var(--navy)]">Hapus Foto Galeri?</h3>
                            <p class="mt-1.5 text-xs text-[var(--ink-muted)]">Foto <strong x-text="hapusItem.judul"></strong> akan dihapus permanen dari galeri dan penyimpanan.</p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/60 px-5 py-3">
                            <button type="button" @click="hapusItem = null" class="h-9 cursor-pointer rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold">Batal</button>
                            <button type="submit" class="h-9 cursor-pointer rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white hover:bg-rose-700">Ya, Hapus</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
@endsection
