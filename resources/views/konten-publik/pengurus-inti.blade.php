@extends('layouts.app')

@section('title', 'Kelola Pengurus Inti')

@php
    $petaAkun = $daftarAkun->mapWithKeys(static fn (\App\Models\User $u): array => [
        (string) $u->id => [
            'nama' => $u->name,
            'jabatan' => $u->labelJabatan(),
        ],
    ])->all();
@endphp

@section('content')
    <div
        x-data="{
            petaAkun: {{ \Illuminate\Support\Js::from($petaAkun) }},
            akunDipilih: '',
            namaBaru: '{{ old('nama') }}',
            jabatanBaru: '{{ old('jabatan') }}',
            pratinjauTambah: null,
            editItem: null,
            pratinjauEdit: null,
            hapusFotoEdit: false,
            hapusItem: null,
            isiDariAkun(id) {
                const data = this.petaAkun[String(id)];
                if (!data) return;
                this.namaBaru = data.nama;
                this.jabatanBaru = data.jabatan;
            },
            pilihFotoTambah(e) {
                const file = e.target.files?.[0];
                if (!file) { this.pratinjauTambah = null; return; }
                const r = new FileReader();
                r.onload = (ev) => { this.pratinjauTambah = ev.target?.result ?? null; };
                r.readAsDataURL(file);
            },
            bukaEdit(payload) {
                this.editItem = { ...payload };
                this.pratinjauEdit = null;
                this.hapusFotoEdit = false;
            },
            pilihFotoEdit(e) {
                const file = e.target.files?.[0];
                if (!file) { this.pratinjauEdit = null; return; }
                this.hapusFotoEdit = false;
                const r = new FileReader();
                r.onload = (ev) => { this.pratinjauEdit = ev.target?.result ?? null; };
                r.readAsDataURL(file);
            }
        }"
        @keydown.escape.window="editItem = null; hapusItem = null"
        class="space-y-6"
    >
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <span class="rounded bg-[#0082FF]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/30">
                    Situs Publik
                </span>
                <a href="{{ route('beranda') }}#pengurus-inti" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-sky-200 no-underline hover:text-white">
                    Lihat di Beranda &#8599;
                </a>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-[var(--navy)] sm:text-2xl">Kelola Pengurus Inti</h1>
                    <p class="mt-1 text-xs text-[var(--ink-muted)] sm:text-sm">
                        Atur nama, jabatan, urutan tampil, dan foto potret pada carousel <strong>Di balik layar</strong> di Beranda.
                    </p>
                </div>

                <form method="POST" action="{{ route('konten-publik.pengurus-inti.impor-aktif') }}">
                    @csrf
                    <button type="submit" class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]">
                        <span>Salin dari Akun Pengurus Aktif</span>
                    </button>
                </form>
            </div>
        </header>

        @if ($pakaiDefault)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                Daftar kustom masih kosong. Saat ini Beranda menampilkan jajaran Ketua, Sekretaris, Bendahara, &amp; Ketua Divisi aktif dari database dengan slot foto kosong. Klik <strong>Salin dari Akun Pengurus Aktif</strong> atau tambahkan manual di bawah untuk mulai mengatur urutan dan foto.
            </div>
        @endif

        {{-- Form Tambah Pengurus Inti --}}
        <section class="rounded-xl border border-[var(--line)] bg-white p-5 shadow-xs sm:p-6">
            <h2 class="text-sm font-bold text-[var(--navy)]">Tambah Pengurus Inti</h2>
            <form method="POST" action="{{ route('konten-publik.pengurus-inti.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-4 lg:grid-cols-12">
                @csrf
                <div class="lg:col-span-3">
                    <label for="foto_tambah" class="field-label">Foto Potret 3:4 <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                    <div class="mt-1.5 aspect-[3/4] w-full max-w-[180px] overflow-hidden rounded-xl border border-dashed border-[var(--line)] bg-[var(--bg)]/60">
                        <template x-if="pratinjauTambah">
                            <img :src="pratinjauTambah" alt="Pratinjau foto" class="h-full w-full object-cover object-top">
                        </template>
                        <template x-if="!pratinjauTambah">
                            <div class="flex h-full w-full items-center justify-center p-4 text-center text-[11px] font-medium text-[var(--ink-muted)]">
                                Kosong (Tanpa Foto)
                            </div>
                        </template>
                    </div>
                    <input id="foto_tambah" name="foto" type="file" accept="image/jpeg,image/png,image/webp" @change="pilihFotoTambah($event)" class="field-input mt-2 h-auto py-1.5 text-xs file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-[#0082FF]/10 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#0060BF]">
                </div>

                <div class="grid content-start gap-3.5 sm:grid-cols-2 lg:col-span-9">
                    <div class="sm:col-span-2">
                        <label for="akun_pengurus" class="field-label">Isi Cepat dari Akun Terdaftar <span class="font-normal text-[var(--ink-muted)]">(Opsional)</span></label>
                        <select id="akun_pengurus" name="user_id" x-model="akunDipilih" @change="isiDariAkun($event.target.value)" class="field-input">
                            <option value="">&mdash; Input Manual &mdash;</option>
                            @foreach ($daftarAkun as $akun)
                                <option value="{{ $akun->id }}">{{ $akun->name }} &mdash; {{ $akun->labelJabatan() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="nama_baru" class="field-label">Nama Lengkap</label>
                        <input id="nama_baru" name="nama" type="text" required maxlength="150" x-model="namaBaru" placeholder="Nama lengkap pengurus" class="field-input">
                    </div>

                    <div>
                        <label for="jabatan_baru" class="field-label">Jabatan</label>
                        <input id="jabatan_baru" name="jabatan" type="text" required maxlength="120" x-model="jabatanBaru" placeholder="Contoh: Ketua Umum" class="field-input">
                    </div>

                    <div>
                        <label for="urutan_baru" class="field-label">Urutan Tampil</label>
                        <input id="urutan_baru" name="urutan" type="number" min="0" max="999" value="{{ old('urutan') }}" placeholder="Otomatis" class="field-input font-mono-num">
                    </div>

                    <div class="flex items-end pb-2.5">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 rounded accent-[#0082FF]">
                            <span>Tampilkan di Beranda</span>
                        </label>
                    </div>

                    <div class="flex justify-end sm:col-span-2">
                        <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#0082FF] px-5 text-xs font-semibold text-white hover:bg-[#006AD1]">
                            + Tambah Pengurus
                        </button>
                    </div>
                </div>
            </form>
        </section>

        {{-- Daftar Kartu Pengurus Inti --}}
        <section class="rounded-xl border border-[var(--line)] bg-white p-5 shadow-xs sm:p-6">
            <div class="flex items-center justify-between border-b border-[var(--line)] pb-4">
                <h2 class="text-sm font-bold text-[var(--navy)]">Daftar Tampil ({{ $daftarPengurus->count() }} orang)</h2>
            </div>

            @if ($daftarPengurus->isEmpty())
                <p class="py-10 text-center text-xs text-[var(--ink-muted)]">Belum ada entri Pengurus Inti khusus di tabel ini.</p>
            @else
                <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($daftarPengurus as $item)
                        @php
                            $urlFoto = $item->urlFoto();
                            $editPayload = [
                                'action' => route('konten-publik.pengurus-inti.update', $item),
                                'nama' => $item->nama,
                                'jabatan' => $item->jabatan,
                                'urutan' => $item->urutan,
                                'aktif' => (bool) $item->aktif,
                                'foto_url' => $urlFoto,
                            ];
                            $hapusPayload = [
                                'action' => route('konten-publik.pengurus-inti.destroy', $item),
                                'nama' => $item->nama,
                            ];
                        @endphp
                        <article class="flex flex-col overflow-hidden rounded-xl border border-[var(--line)] bg-[var(--bg)]/35">
                            <div class="relative aspect-[3/4] w-full overflow-hidden border-b border-[var(--line)] bg-[#F8FAFC]">
                                @if ($urlFoto)
                                    <img src="{{ $urlFoto }}" alt="Foto {{ $item->nama }}" loading="lazy" class="h-full w-full object-cover object-top">
                                @else
                                    <div class="flex h-full w-full flex-col items-center justify-center gap-1 p-4 text-center text-[11px] text-[var(--ink-muted)]">
                                        <span class="font-medium">Foto kosong</span>
                                    </div>
                                @endif
                                <span class="font-mono-num absolute top-2.5 right-2.5 rounded bg-[#0B1F3A]/85 px-2 py-0.5 text-[10px] font-bold text-white">
                                    #{{ $item->urutan }}
                                </span>
                                <span @class([
                                    'absolute top-2.5 left-2.5 rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $item->aktif,
                                    'bg-slate-200 text-slate-700' => ! $item->aktif,
                                ])>
                                    {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <div class="flex flex-1 flex-col justify-between p-3.5 text-center">
                                <div>
                                    <h3 class="truncate text-sm font-bold text-[var(--navy)]">{{ $item->nama }}</h3>
                                    <p class="mt-0.5 truncate text-[10px] font-bold uppercase tracking-wider text-[#0060BF]">{{ $item->jabatan }}</p>
                                </div>

                                <div class="mt-3 flex items-center justify-center gap-1.5 border-t border-[var(--line)] pt-3">
                                    <button type="button" @click="bukaEdit({{ \Illuminate\Support\Js::from($editPayload) }})" class="h-8 cursor-pointer rounded-md border border-[var(--line)] bg-white px-3 text-[11px] font-semibold text-[#0060BF] hover:border-[#0082FF]">
                                        Ubah &amp; Foto
                                    </button>
                                    <button type="button" @click="hapusItem = {{ \Illuminate\Support\Js::from($hapusPayload) }}" class="h-8 cursor-pointer rounded-md border border-rose-200 bg-white px-2.5 text-[11px] font-semibold text-rose-700 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Modal Ubah & Foto --}}
        <div x-show="editItem !== null" x-cloak @click.self="editItem = null" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <div class="flex items-center justify-between bg-[#0B1F3A] px-5 py-3.5 text-white">
                    <h3 class="text-sm font-bold">Ubah Data &amp; Foto Pengurus Inti</h3>
                    <button type="button" @click="editItem = null" aria-label="Tutup" class="cursor-pointer rounded p-1 text-slate-300 hover:bg-white/10 hover:text-white">&times;</button>
                </div>
                <template x-if="editItem">
                    <form method="POST" :action="editItem.action" enctype="multipart/form-data" class="max-h-[80dvh] space-y-4 overflow-y-auto p-5">
                        @csrf
                        @method('PUT')

                        <div class="grid gap-4 rounded-xl border border-[var(--line)] bg-[var(--bg)]/55 p-3.5 sm:grid-cols-12 sm:items-center">
                            <div class="sm:col-span-4">
                                <div class="aspect-[3/4] w-full overflow-hidden rounded-lg border border-[var(--line)] bg-white">
                                    <template x-if="pratinjauEdit">
                                        <img :src="pratinjauEdit" alt="Pratinjau foto baru" class="h-full w-full object-cover object-top">
                                    </template>
                                    <template x-if="!pratinjauEdit && editItem.foto_url && !hapusFotoEdit">
                                        <img :src="editItem.foto_url" :alt="'Foto ' + editItem.nama" class="h-full w-full object-cover object-top">
                                    </template>
                                    <template x-if="!pratinjauEdit && (!editItem.foto_url || hapusFotoEdit)">
                                        <div class="flex h-full w-full items-center justify-center p-2 text-center text-[11px] text-[var(--ink-muted)]">
                                            Foto kosong
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <div class="space-y-2 sm:col-span-8">
                                <label class="field-label">Foto Potret <span class="font-normal text-[var(--ink-muted)]">(JPG/PNG/WEBP, maks. 4 MB)</span></label>
                                <input name="foto" type="file" accept="image/jpeg,image/png,image/webp" @change="pilihFotoEdit($event)" class="field-input h-auto bg-white py-1.5 text-xs file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-[#0082FF]/10 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#0060BF]">
                                <template x-if="editItem.foto_url">
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-rose-700">
                                        <input type="checkbox" name="hapus_foto" value="1" x-model="hapusFotoEdit" class="h-3.5 w-3.5 rounded accent-rose-600">
                                        <span>Kosongkan / hapus foto saat ini</span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="field-label">Nama Lengkap</label>
                            <input name="nama" type="text" required maxlength="150" x-model="editItem.nama" class="field-input">
                        </div>

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label class="field-label">Jabatan</label>
                                <input name="jabatan" type="text" required maxlength="120" x-model="editItem.jabatan" class="field-input">
                            </div>
                            <div>
                                <label class="field-label">Urutan Tampil</label>
                                <input name="urutan" type="number" min="0" max="999" x-model="editItem.urutan" class="field-input font-mono-num">
                            </div>
                        </div>

                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" x-model="editItem.aktif" class="h-4 w-4 rounded accent-[#0082FF]">
                            <span>Tampilkan di Beranda</span>
                        </label>

                        <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                            <button type="button" @click="editItem = null" class="h-9 cursor-pointer rounded-lg border border-[var(--line)] px-4 text-xs font-semibold">Batal</button>
                            <button type="submit" class="h-9 cursor-pointer rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white hover:bg-[#006AD1]">Simpan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        {{-- Modal Konfirmasi Hapus --}}
        <div x-show="hapusItem !== null" x-cloak @click.self="hapusItem = null" role="alertdialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <template x-if="hapusItem">
                    <form method="POST" :action="hapusItem.action">
                        @csrf
                        @method('DELETE')
                        <div class="p-5">
                            <h3 class="text-sm font-bold text-[var(--navy)]">Hapus dari Pengurus Inti?</h3>
                            <p class="mt-1.5 text-xs leading-relaxed text-[var(--ink-muted)]" x-text="'Entri \"' + hapusItem.nama + '\" akan dihapus dari tampilan Pengurus Inti Beranda (akun asli tidak ikut terhapus).'"></p>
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
