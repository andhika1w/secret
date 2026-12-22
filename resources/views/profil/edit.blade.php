@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    @php
        $bagianNama = preg_split('/\s+/', trim($user->name)) ?: [];
        $inisial = collect($bagianNama)
            ->filter()
            ->take(2)
            ->map(fn (string $kata): string => strtoupper(mb_substr($kata, 0, 1)))
            ->implode('') ?: 'U';
        $angkatan = $user->tahunAngkatan();
        $urlFoto = $user->urlFotoProfil();
        $nomorKartu = 'BTI-'.($angkatan ?? now()->format('Y')).'-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT);
        $labelDivisi = $user->divisi?->nama ?? 'Pengurus Inti / Lintas Divisi';
    @endphp

    <div class="space-y-5">
        {{-- Bar Navigasi Ringkas Halaman --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-2 w-2 rounded-full bg-[#0082FF]"></span>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-[var(--ink-muted)]">
                    Kartu Identitas &amp; Pengaturan Akun
                </p>
            </div>

            <a
                href="{{ route($user->peran->dashboardRoute()) }}"
                class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
            >
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Dashboard</span>
            </a>
        </div>

        @if (session('status'))
            <div
                role="status"
                class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900"
            >
                <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{-- Tata Letak Utama: ID Card Fisik (Kiri) + Panel Pengaturan (Kanan) --}}
        <div class="grid items-start gap-6 lg:grid-cols-[360px_minmax(0,1fr)] xl:grid-cols-[380px_minmax(0,1fr)]">
            {{-- KOLOM KIRI: Kartu Tanda Pengurus (ID Card PVC) + Kontrol Foto Langsung --}}
            <section
                aria-label="Kartu identitas pengurus"
                x-data="{
                    pratinjauAwal: {{ \Illuminate\Support\Js::from($urlFoto) }},
                    pratinjau: {{ \Illuminate\Support\Js::from($urlFoto) }},
                    namaBerkas: '',
                    pilihFoto(event) {
                        const file = event.target.files?.[0];
                        if (!file) return;
                        this.namaBerkas = file.name;
                        const reader = new FileReader();
                        reader.onload = (e) => { this.pratinjau = e.target?.result ?? null; };
                        reader.readAsDataURL(file);
                    },
                    batalPilih() {
                        this.pratinjau = this.pratinjauAwal;
                        this.namaBerkas = '';
                        if (this.$refs.inputFoto) {
                            this.$refs.inputFoto.value = '';
                        }
                    }
                }"
                class="mx-auto w-full max-w-[380px] lg:sticky lg:top-6 lg:mx-0 lg:max-w-none"
            >
                {{-- Bingkai Fisik ID Card --}}
                <article class="relative overflow-hidden rounded-[22px] border border-[#cbd5e1] bg-white shadow-[0_20px_45px_-22px_rgba(11,31,58,0.38),0_2px_6px_rgba(11,31,58,0.06)]">
                    {{-- Header Lanyard Navy & Lubang Gantungan --}}
                    <div class="relative bg-[#0B1F3A] px-6 pt-3.5 pb-14 text-white">
                        {{-- Motif Garis Teknis Tipis (Halus, bukan slop blob) --}}
                        <div
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-0 opacity-[0.07]"
                            style="background-image: radial-gradient(#ffffff 0.75px, transparent 0.75px); background-size: 14px 14px;"
                        ></div>

                        {{-- Lubang Slot Lanyard --}}
                        <div aria-hidden="true" class="relative mx-auto mb-4 flex w-20 justify-center">
                            <span class="h-3 w-14 rounded-full border border-slate-500/50 bg-[#f4f7fb] shadow-[inset_0_2px_3px_rgba(7,21,41,0.45)]"></span>
                        </div>

                        {{-- Identitas Penerbit Kartu --}}
                        <div class="relative flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white p-1 shadow-xs">
                                    <img
                                        src="{{ asset('images/logo-biro-ti.png') }}"
                                        alt="Logo Biro TI"
                                        width="28"
                                        height="28"
                                        class="h-7 w-7 object-contain"
                                    >
                                </div>
                                <div class="min-w-0 leading-tight">
                                    <p class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-white">
                                        Biro TI
                                    </p>
                                    <p class="truncate text-[10px] font-medium text-sky-200/90">
                                        Kartu Pengurus
                                    </p>
                                </div>
                            </div>

                            <span @class([
                                'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider ring-1 ring-inset',
                                'bg-emerald-400/15 text-emerald-200 ring-emerald-300/35' => $user->aktif,
                                'bg-slate-400/20 text-slate-200 ring-slate-300/30' => ! $user->aktif,
                            ])>
                                <span @class([
                                    'h-1.5 w-1.5 rounded-full',
                                    'bg-emerald-400' => $user->aktif,
                                    'bg-slate-300' => ! $user->aktif,
                                ])></span>
                                {{ $user->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    </div>

                    {{-- Pita Aksen Ganda Khas Biro TI (Biru & Oranye) --}}
                    <div aria-hidden="true" class="flex h-1.5 w-full">
                        <span class="w-2/3 bg-[#0082FF]"></span>
                        <span class="w-1/3 bg-[#FF6600]"></span>
                    </div>

                    {{-- Slot Foto Potret 3:4 Menjorok ke Header (Klik langsung untuk ubah foto) --}}
                    <div class="relative -mt-12 px-6">
                        <form id="form-foto-profil" method="POST" action="{{ route('profil.foto.update') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="relative mx-auto w-32">
                                <label
                                    title="Klik untuk memilih atau mengubah foto profil"
                                    class="group relative block aspect-[4/5] w-full cursor-pointer overflow-hidden rounded-2xl border-4 border-white bg-[#EDF2F9] shadow-[0_8px_20px_-8px_rgba(11,31,58,0.35)] ring-1 ring-[var(--line)] transition-transform duration-150 focus-within:ring-2 focus-within:ring-[#0082FF] hover:ring-[#0082FF]"
                                >
                                    <img
                                        x-show="pratinjau"
                                        x-cloak
                                        :src="pratinjau"
                                        alt="Foto profil {{ $user->name }}"
                                        class="h-full w-full object-cover object-top"
                                    >
                                    <div
                                        x-show="!pratinjau"
                                        @if ($urlFoto) x-cloak @endif
                                        class="flex h-full w-full flex-col items-center justify-center bg-[#E6F2FF] text-[#0060BF]"
                                    >
                                        <span class="font-mono-num text-3xl font-extrabold tracking-tight">{{ $inisial }}</span>
                                        <span class="mt-1 text-[9px] font-bold uppercase tracking-[0.14em] text-[#0060BF]/75">Foto 3&times;4</span>
                                    </div>

                                    {{-- Overlay Hover / Fokus untuk Ubah Foto --}}
                                    <span class="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-[#0B1F3A]/60 text-white opacity-0 transition-opacity duration-150 group-focus-within:opacity-100 group-hover:opacity-100">
                                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M1 8a2 2 0 0 1 2-2h.93a2 2 0 0 0 1.664-.89l.812-1.22A2 2 0 0 1 8.07 3h3.86a2 2 0 0 1 1.664.89l.812 1.22A2 2 0 0 0 16.07 6H17a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8Zm13.5 3a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM10 14a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" clip-rule="evenodd" />
                                        </svg>
                                        <span class="text-[10px] font-bold tracking-wide" x-text="pratinjau ? 'Ubah Foto' : 'Unggah Foto'">Ubah Foto</span>
                                    </span>

                                    <input
                                        x-ref="inputFoto"
                                        type="file"
                                        name="foto_profil"
                                        accept="image/jpeg,image/png,image/webp"
                                        required
                                        @change="pilihFoto($event)"
                                        class="sr-only"
                                    >
                                </label>

                                {{-- Lencana Kamera Kecil di Sudut Kanan Bawah (Petunjuk Jelas di Mobile) --}}
                                <span
                                    aria-hidden="true"
                                    class="pointer-events-none absolute -right-1.5 -bottom-1.5 flex h-7 w-7 items-center justify-center rounded-full border-2 border-white bg-[#0B1F3A] text-white shadow-sm"
                                >
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M1 8a2 2 0 0 1 2-2h.93a2 2 0 0 0 1.664-.89l.812-1.22A2 2 0 0 1 8.07 3h3.86a2 2 0 0 1 1.664.89l.812 1.22A2 2 0 0 0 16.07 6H17a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8Zm13.5 3a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM10 14a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" clip-rule="evenodd" />
                                    </svg>
                                </span>
                            </div>

                            {{-- Aksi Simpan / Batal (Muncul otomatis hanya saat foto baru dipilih) --}}
                            <div
                                x-show="namaBerkas"
                                x-cloak
                                x-transition.opacity.duration.150ms
                                class="mt-3 flex flex-col items-center gap-2"
                            >
                                <p class="font-mono-num max-w-full truncate text-[10px] font-medium text-[#0060BF]" x-text="namaBerkas"></p>
                                <div class="flex items-center justify-center gap-1.5">
                                    <button
                                        type="submit"
                                        class="inline-flex h-8 cursor-pointer items-center justify-center rounded-lg bg-[#0B1F3A] px-3.5 text-[11px] font-semibold text-white transition-colors hover:bg-[#132E52]"
                                    >
                                        Simpan Foto
                                    </button>
                                    <button
                                        type="button"
                                        @click="batalPilih()"
                                        class="inline-flex h-8 cursor-pointer items-center justify-center rounded-lg border border-[var(--line)] bg-white px-3 text-[11px] font-semibold text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                                    >
                                        Batal
                                    </button>
                                </div>
                            </div>

                            @error('foto_profil')
                                <p class="mt-2.5 text-center text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </form>

                        @if ($urlFoto)
                            <div x-show="!namaBerkas" class="mt-2 text-center">
                                <form method="POST" action="{{ route('profil.foto.destroy') }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="cursor-pointer text-[10px] font-semibold text-[var(--ink-muted)] transition-colors hover:text-rose-600 hover:underline"
                                    >
                                        Hapus foto
                                    </button>
                                </form>
                            </div>
                        @else
                            <p x-show="!namaBerkas" class="mt-2 text-center text-[10px] text-[var(--ink-muted)]">
                                Klik foto untuk unggah (maks. 2 MB)
                            </p>
                        @endif

                        {{-- Nama, Jabatan & Divisi --}}
                        <div class="mt-3 text-center">
                            <p class="text-[10px] font-bold uppercase tracking-[0.18em] text-[#0060BF]">
                                Profil Saya
                            </p>
                            <h1 class="mt-1 text-xl font-extrabold tracking-tight text-[#0B1F3A] sm:text-[22px]">
                                {{ $user->name }}
                            </h1>

                            <div class="mt-2.5 flex flex-wrap items-center justify-center gap-1.5">
                                <span class="inline-flex items-center rounded-md bg-[#E6F2FF] px-2.5 py-1 text-[11px] font-bold text-[#0060BF] ring-1 ring-inset ring-[#0082FF]/20">
                                    {{ $user->labelJabatan() }}
                                </span>
                                <span class="inline-flex items-center rounded-md bg-[#FFF1E6] px-2.5 py-1 text-[11px] font-bold text-[#C2410C] ring-1 ring-inset ring-[#FF6600]/20">
                                    {{ $labelDivisi }}
                                </span>
                            </div>
                        </div>

                        {{-- Garis Perforasi / Pembatas Data Resmi --}}
                        <div class="mt-5 border-t border-dashed border-[#cbd5e1] pt-4">
                            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-left">
                                <div class="min-w-0">
                                    <dt class="text-[9px] font-bold uppercase tracking-[0.14em] text-[var(--ink-muted)]">NIM</dt>
                                    <dd class="font-mono-num mt-0.5 truncate text-xs font-bold text-[#0B1F3A]">
                                        {{ $user->nim ?? '-' }}
                                    </dd>
                                </div>

                                <div class="min-w-0">
                                    <dt class="text-[9px] font-bold uppercase tracking-[0.14em] text-[var(--ink-muted)]">Angkatan</dt>
                                    <dd class="font-mono-num mt-0.5 truncate text-xs font-bold text-[#0B1F3A]">
                                        {{ $angkatan ? "Angkatan {$angkatan}" : '-' }}
                                    </dd>
                                </div>

                                <div class="col-span-2 min-w-0 border-t border-[var(--line)]/70 pt-2.5">
                                    <dt class="text-[9px] font-bold uppercase tracking-[0.14em] text-[var(--ink-muted)]">Nama</dt>
                                    <dd class="mt-0.5 truncate text-xs font-bold text-[#0B1F3A]" title="{{ $user->name }}">
                                        {{ $user->name }}
                                    </dd>
                                </div>

                                <div class="min-w-0 border-t border-[var(--line)]/70 pt-2.5">
                                    <dt class="text-[9px] font-bold uppercase tracking-[0.14em] text-[var(--ink-muted)]">Periode Aktif</dt>
                                    <dd class="font-mono-num mt-0.5 truncate text-xs font-bold text-[#0B1F3A]">
                                        {{ $user->periode_aktif ?? '-' }}
                                    </dd>
                                </div>

                                <div class="min-w-0 border-t border-[var(--line)]/70 pt-2.5">
                                    <dt class="text-[9px] font-bold uppercase tracking-[0.14em] text-[var(--ink-muted)]">No. Kartu</dt>
                                    <dd class="font-mono-num mt-0.5 truncate text-xs font-bold text-[#0B1F3A]">
                                        {{ $nomorKartu }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    {{-- Footer Strip & Barcode Dekoratif ID Card --}}
                    <div class="mt-5 border-t border-[var(--line)] bg-[#F8FAFC] px-6 py-4">
                        <div
                            aria-hidden="true"
                            class="mx-auto h-7 w-full max-w-[220px] opacity-85"
                            style="background-image: repeating-linear-gradient(90deg, #0b1f3a 0 2px, transparent 2px 4px, #0b1f3a 4px 5px, transparent 5px 8px, #0b1f3a 8px 11px, transparent 11px 13px, #0b1f3a 13px 14px, transparent 14px 17px, #0b1f3a 17px 20px, transparent 20px 23px);"
                        ></div>
                        <p class="font-mono-num mt-1.5 text-center text-[10px] font-semibold tracking-[0.22em] text-[#475569]">
                            {{ $nomorKartu }}
                        </p>
                        <p class="mt-2 text-center text-[10px] text-[var(--ink-muted)]">
                            Identitas resmi hanya dikelola oleh Pengurus Inti.
                        </p>
                    </div>
                </article>
            </section>

            {{-- KOLOM KANAN: Keamanan & Kata Sandi --}}
            <div class="space-y-6">
                {{-- Panel Keamanan & Kata Sandi --}}
                <section
                    x-data="{ tampilLama: false, tampilBaru: false, tampilKonfirmasi: false }"
                    class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs"
                >
                    <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] px-5 py-4 sm:px-6">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#C2410C]">
                                Akses Portal
                            </p>
                            <h2 class="mt-0.5 text-base font-bold text-[var(--navy)]">Keamanan &amp; Kata Sandi</h2>
                            <p class="mt-1 text-xs text-[var(--ink-muted)]">
                                Gunakan kata sandi minimal 8 karakter dan jangan bagikan kepada pihak lain.
                            </p>
                        </div>
                        <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#FFF1E6] text-[#C2410C]">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    </div>

                    <form method="POST" action="{{ route('profil.sandi.update') }}" class="space-y-4 p-5 sm:p-6">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="current_password" class="field-label">Kata Sandi Saat Ini</label>
                            <div class="relative">
                                <input
                                    id="current_password"
                                    name="current_password"
                                    :type="tampilLama ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi saat ini"
                                    class="field-input pr-11"
                                >
                                <button
                                    type="button"
                                    @click="tampilLama = ! tampilLama"
                                    :aria-label="tampilLama ? 'Sembunyikan kata sandi saat ini' : 'Tampilkan kata sandi saat ini'"
                                    class="absolute top-1/2 right-1.5 inline-flex h-8 w-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                                >
                                    <svg x-show="!tampilLama" aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />
                                        <path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd" />
                                    </svg>
                                    <svg x-show="tampilLama" x-cloak aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l14.5 14.5a.75.75 0 1 0 1.06-1.06l-1.745-1.745a10.029 10.029 0 0 0 3.3-4.38 1.651 1.651 0 0 0 0-1.185A10.004 10.004 0 0 0 9.999 3a9.956 9.956 0 0 0-4.744 1.194L3.28 2.22ZM7.752 6.69l1.092 1.092a2.5 2.5 0 0 1 3.374 3.373l1.091 1.092a4 4 0 0 0-5.557-5.557Z" clip-rule="evenodd" />
                                        <path d="m10.748 13.93 2.523 2.523a9.987 9.987 0 0 1-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 0 1 0-1.186A10.007 10.007 0 0 1 2.839 6.02L6.07 9.252a4 4 0 0 0 4.678 4.678Z" />
                                    </svg>
                                </button>
                            </div>
                            @error('current_password')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="password" class="field-label">Kata Sandi Baru</label>
                                <div class="relative">
                                    <input
                                        id="password"
                                        name="password"
                                        :type="tampilBaru ? 'text' : 'password'"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Minimal 8 karakter"
                                        class="field-input pr-11"
                                    >
                                    <button
                                        type="button"
                                        @click="tampilBaru = ! tampilBaru"
                                        :aria-label="tampilBaru ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                                        class="absolute top-1/2 right-1.5 inline-flex h-8 w-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                                    >
                                        <svg x-show="!tampilBaru" aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />
                                            <path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd" />
                                        </svg>
                                        <svg x-show="tampilBaru" x-cloak aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l14.5 14.5a.75.75 0 1 0 1.06-1.06l-1.745-1.745a10.029 10.029 0 0 0 3.3-4.38 1.651 1.651 0 0 0 0-1.185A10.004 10.004 0 0 0 9.999 3a9.956 9.956 0 0 0-4.744 1.194L3.28 2.22ZM7.752 6.69l1.092 1.092a2.5 2.5 0 0 1 3.374 3.373l1.091 1.092a4 4 0 0 0-5.557-5.557Z" clip-rule="evenodd" />
                                            <path d="m10.748 13.93 2.523 2.523a9.987 9.987 0 0 1-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 0 1 0-1.186A10.007 10.007 0 0 1 2.839 6.02L6.07 9.252a4 4 0 0 0 4.678 4.678Z" />
                                        </svg>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="field-label">Konfirmasi Kata Sandi Baru</label>
                                <div class="relative">
                                    <input
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        :type="tampilKonfirmasi ? 'text' : 'password'"
                                        required
                                        minlength="8"
                                        autocomplete="new-password"
                                        placeholder="Ulangi kata sandi baru"
                                        class="field-input pr-11"
                                    >
                                    <button
                                        type="button"
                                        @click="tampilKonfirmasi = ! tampilKonfirmasi"
                                        :aria-label="tampilKonfirmasi ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                                        class="absolute top-1/2 right-1.5 inline-flex h-8 w-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                                    >
                                        <svg x-show="!tampilKonfirmasi" aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />
                                            <path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd" />
                                        </svg>
                                        <svg x-show="tampilKonfirmasi" x-cloak aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l14.5 14.5a.75.75 0 1 0 1.06-1.06l-1.745-1.745a10.029 10.029 0 0 0 3.3-4.38 1.651 1.651 0 0 0 0-1.185A10.004 10.004 0 0 0 9.999 3a9.956 9.956 0 0 0-4.744 1.194L3.28 2.22ZM7.752 6.69l1.092 1.092a2.5 2.5 0 0 1 3.374 3.373l1.091 1.092a4 4 0 0 0-5.557-5.557Z" clip-rule="evenodd" />
                                            <path d="m10.748 13.93 2.523 2.523a9.987 9.987 0 0 1-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 0 1 0-1.186A10.007 10.007 0 0 1 2.839 6.02L6.07 9.252a4 4 0 0 0 4.678 4.678Z" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-end border-t border-[var(--line)] pt-4">
                            <button
                                type="submit"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-lg bg-[#FF6600] px-5 text-xs font-semibold text-white transition-colors hover:bg-[#E55B00]"
                            >
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
@endsection
