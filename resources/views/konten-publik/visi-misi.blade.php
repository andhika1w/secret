@extends('layouts.app')

@section('title', 'Kelola Visi & Misi')

@section('content')
    <div
        x-data="{
            editPoin: null,
            hapusPoin: null
        }"
        @keydown.escape.window="editPoin = null; hapusPoin = null"
        class="space-y-6"
    >
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <span class="rounded bg-[#FF6600]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-orange-200 ring-1 ring-inset ring-orange-300/30">
                    Situs Publik
                </span>
                <a href="{{ route('beranda') }}#visi-misi" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-sky-200 no-underline hover:text-white">
                    Lihat di Beranda &#8599;
                </a>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-[var(--navy)] sm:text-2xl">Kelola Visi &amp; Misi</h1>
                    <p class="mt-1 text-xs text-[var(--ink-muted)] sm:text-sm">
                        Atur poin Visi dan Misi yang tampil pada panel split di halaman Beranda.
                    </p>
                </div>
                <a href="{{ route('konten-publik.situs.edit') }}" class="inline-flex h-9 shrink-0 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]">
                    Pengaturan Situs &rarr;
                </a>
            </div>
        </header>

        @if ($pakaiDefault)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                Belum ada poin kustom di database. Saat ini halaman Beranda menampilkan teks Visi &amp; Misi bawaan. Tambahkan poin pertama di bawah untuk menggantikannya.
            </div>
        @endif

        {{-- Form Tambah Poin --}}
        <section class="rounded-xl border border-[var(--line)] bg-white p-5 shadow-xs sm:p-6">
            <h2 class="text-sm font-bold text-[var(--navy)]">Tambah Poin Baru</h2>
            <form method="POST" action="{{ route('konten-publik.visi-misi.store') }}" class="mt-4 grid gap-3.5 sm:grid-cols-12">
                @csrf
                <div class="sm:col-span-3">
                    <label for="jenis_baru" class="field-label">Jenis</label>
                    <select id="jenis_baru" name="jenis" required class="field-input">
                        <option value="misi">Misi</option>
                        <option value="visi">Visi</option>
                    </select>
                </div>
                <div class="sm:col-span-7">
                    <label for="isi_baru" class="field-label">Isi Poin</label>
                    <input id="isi_baru" name="isi" type="text" required maxlength="500" placeholder="Tuliskan satu poin visi atau misi organisasi..." class="field-input">
                </div>
                <div class="sm:col-span-2">
                    <label for="urutan_baru" class="field-label">Urutan</label>
                    <input id="urutan_baru" name="urutan" type="number" min="0" max="999" placeholder="Otomatis" class="field-input font-mono-num">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-12">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                        <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 rounded accent-[#0082FF]">
                        <span>Tampilkan aktif di Beranda</span>
                    </label>
                    <button type="submit" class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white hover:bg-[#006AD1]">
                        + Tambah Poin
                    </button>
                </div>
            </form>
        </section>

        {{-- 2 Kolom Split Misi (Navy) & Visi (Biru) --}}
        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ([
                'misi' => ['label' => 'Misi Kami', 'bar' => 'bg-[#0B1F3A] border-b-2 border-[#FF6600]', 'items' => $daftarMisi, 'dot' => 'bg-[#FF6600]'],
                'visi' => ['label' => 'Visi Kami', 'bar' => 'bg-[#006AD1] border-b-2 border-[#0B1F3A]', 'items' => $daftarVisi, 'dot' => 'bg-[#0082FF]'],
            ] as $jenisKey => $panel)
                <section class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
                    <div class="flex items-center justify-between px-5 py-3.5 text-white {{ $panel['bar'] }}">
                        <h2 class="text-sm font-bold">{{ $panel['label'] }}</h2>
                        <span class="font-mono-num rounded bg-white/15 px-2 py-0.5 text-[11px] font-bold">
                            {{ $panel['items']->count() }} poin
                        </span>
                    </div>

                    @if ($panel['items']->isEmpty())
                        <p class="px-5 py-8 text-center text-xs text-[var(--ink-muted)]">Belum ada poin {{ $jenisKey }} tersimpan.</p>
                    @else
                        <ul class="divide-y divide-[var(--line)]">
                            @foreach ($panel['items'] as $item)
                                @php
                                    $editPayload = [
                                        'action' => route('konten-publik.visi-misi.update', $item),
                                        'jenis' => $item->jenis,
                                        'isi' => $item->isi,
                                        'urutan' => $item->urutan,
                                        'aktif' => (bool) $item->aktif,
                                    ];
                                    $hapusPayload = [
                                        'action' => route('konten-publik.visi-misi.destroy', $item),
                                        'isi' => $item->isi,
                                    ];
                                @endphp
                                <li class="flex items-start justify-between gap-3 px-5 py-4">
                                    <div class="flex min-w-0 items-start gap-3">
                                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $panel['dot'] }}"></span>
                                        <div class="min-w-0">
                                            <p class="text-xs leading-relaxed text-[var(--ink)] sm:text-[13px]">{{ $item->isi }}</p>
                                            <div class="mt-1.5 flex items-center gap-2 text-[10px]">
                                                <span class="font-mono-num text-[var(--ink-muted)]">Urutan #{{ $item->urutan }}</span>
                                                <span @class([
                                                    'rounded-full px-2 py-0.5 font-semibold',
                                                    'bg-emerald-50 text-emerald-700' => $item->aktif,
                                                    'bg-slate-100 text-slate-600' => ! $item->aktif,
                                                ])>
                                                    {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <button type="button" @click="editPoin = {{ \Illuminate\Support\Js::from($editPayload) }}" class="h-8 cursor-pointer rounded-md border border-[var(--line)] bg-white px-2.5 text-[11px] font-semibold text-[#0060BF] hover:border-[#0082FF]">
                                            Ubah
                                        </button>
                                        <button type="button" @click="hapusPoin = {{ \Illuminate\Support\Js::from($hapusPayload) }}" class="h-8 cursor-pointer rounded-md border border-rose-200 bg-white px-2.5 text-[11px] font-semibold text-rose-700 hover:bg-rose-50">
                                            Hapus
                                        </button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

        {{-- Modal Ubah Poin --}}
        <div x-show="editPoin !== null" x-cloak @click.self="editPoin = null" role="dialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-[var(--line)] bg-[#0B1F3A] px-5 py-3.5 text-white">
                    <h3 class="text-sm font-bold">Ubah Poin Visi / Misi</h3>
                    <button type="button" @click="editPoin = null" aria-label="Tutup" class="cursor-pointer rounded p-1 text-slate-300 hover:bg-white/10 hover:text-white">&times;</button>
                </div>
                <template x-if="editPoin">
                    <form method="POST" :action="editPoin.action" class="space-y-4 p-5">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label class="field-label">Jenis</label>
                                <select name="jenis" x-model="editPoin.jenis" class="field-input">
                                    <option value="misi">Misi</option>
                                    <option value="visi">Visi</option>
                                </select>
                            </div>
                            <div>
                                <label class="field-label">Urutan</label>
                                <input name="urutan" type="number" min="0" max="999" x-model="editPoin.urutan" class="field-input font-mono-num">
                            </div>
                        </div>
                        <div>
                            <label class="field-label">Isi Poin</label>
                            <textarea name="isi" rows="3" required maxlength="500" x-model="editPoin.isi" class="field-textarea"></textarea>
                        </div>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" x-model="editPoin.aktif" class="h-4 w-4 rounded accent-[#0082FF]">
                            <span>Tampilkan aktif di Beranda</span>
                        </label>
                        <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                            <button type="button" @click="editPoin = null" class="h-9 cursor-pointer rounded-lg border border-[var(--line)] px-4 text-xs font-semibold">Batal</button>
                            <button type="submit" class="h-9 cursor-pointer rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white hover:bg-[#006AD1]">Simpan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        {{-- Modal Konfirmasi Hapus --}}
        <div x-show="hapusPoin !== null" x-cloak @click.self="hapusPoin = null" role="alertdialog" aria-modal="true" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <template x-if="hapusPoin">
                    <form method="POST" :action="hapusPoin.action">
                        @csrf
                        @method('DELETE')
                        <div class="p-5">
                            <h3 class="text-sm font-bold text-[var(--navy)]">Hapus Poin?</h3>
                            <p class="mt-1.5 text-xs leading-relaxed text-[var(--ink-muted)]" x-text="hapusPoin.isi"></p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/60 px-5 py-3">
                            <button type="button" @click="hapusPoin = null" class="h-9 cursor-pointer rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold">Batal</button>
                            <button type="submit" class="h-9 cursor-pointer rounded-lg bg-rose-600 px-4 text-xs font-semibold text-white hover:bg-rose-700">Ya, Hapus</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
@endsection
