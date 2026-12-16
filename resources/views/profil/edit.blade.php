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
    @endphp

    <div class="space-y-6">
        @if (session('status'))
            <div
                role="status"
                class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 shadow-sm"
            >
                <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{-- Identitas Resmi (Read-Only) --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
            <div class="flex flex-col gap-5 border-b border-[var(--line)] pb-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-4">
                    @if ($urlFoto)
                        <img
                            src="{{ $urlFoto }}"
                            alt="Foto profil {{ $user->name }}"
                            width="64"
                            height="64"
                            class="h-16 w-16 shrink-0 rounded-2xl border border-[var(--line)] object-cover object-top shadow-xs"
                        >
                    @else
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-[#0082FF]/12 text-lg font-extrabold text-[#0060BF]">
                            {{ $inisial }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider text-[#0060BF]">
                            Profil Saya
                        </p>
                        <h1 class="mt-0.5 truncate text-xl font-bold text-[var(--ink)] sm:text-2xl">
                            {{ $user->name }}
                        </h1>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-xs font-semibold text-[#0060BF]">
                                {{ $user->labelJabatan() }}
                            </span>
                            <span class="rounded-lg bg-[#FF6600]/10 px-2.5 py-1 text-xs font-semibold text-[#C2410C]">
                                {{ $user->divisi?->nama ?? 'Pengurus Inti / Lintas Divisi' }}
                            </span>
                            <span @class([
                                'rounded-full px-2.5 py-0.5 text-[11px] font-semibold',
                                'bg-emerald-100 text-emerald-800' => $user->aktif,
                                'bg-slate-200 text-slate-700' => ! $user->aktif,
                            ])>
                                {{ $user->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    </div>
                </div>

                <a
                    href="{{ route($user->peran->dashboardRoute()) }}"
                    class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)] px-4 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:bg-white hover:text-[#0060BF]"
                >
                    &larr; Kembali ke Dashboard
                </a>
            </div>

            <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-3.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">NIM</p>
                    <p class="font-mono-num mt-1 truncate text-sm font-bold text-[var(--ink)]">
                        {{ $user->nim ?? '-' }}
                    </p>
                </div>

                <div class="rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-3.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Angkatan</p>
                    <p class="font-mono-num mt-1 truncate text-sm font-bold text-[var(--ink)]">
                        {{ $angkatan ? "Angkatan {$angkatan}" : '-' }}
                    </p>
                </div>

                <div class="rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-3.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Email Resmi</p>
                    <p class="font-mono-num mt-1 truncate text-sm font-bold text-[var(--ink)]" title="{{ $user->email }}">
                        {{ $user->email }}
                    </p>
                </div>

                <div class="rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-3.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--ink-muted)]">Periode Aktif</p>
                    <p class="font-mono-num mt-1 truncate text-sm font-bold text-[var(--ink)]">
                        {{ $user->periode_aktif ?? '-' }}
                    </p>
                </div>
            </div>

            <p class="mt-4 text-xs text-[var(--ink-muted)]">
                Data identitas resmi hanya dikelola oleh Pengurus Inti .
            </p>
        </section>

        {{-- Form Foto Profil --}}
        <section
            x-data="{
                pratinjau: {{ \Illuminate\Support\Js::from($urlFoto) }},
                namaBerkas: '',
                pilihFoto(event) {
                    const file = event.target.files?.[0];
                    if (!file) return;
                    this.namaBerkas = file.name;
                    const reader = new FileReader();
                    reader.onload = (e) => { this.pratinjau = e.target?.result ?? null; };
                    reader.readAsDataURL(file);
                }
            }"
            class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm"
        >
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-5">
                    <div class="relative h-24 w-20 shrink-0 overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--bg)] shadow-xs">
                        <template x-if="pratinjau">
                            <img
                                :src="pratinjau"
                                alt="Pratinjau foto profil {{ $user->name }}"
                                class="h-full w-full object-cover object-top"
                            >
                        </template>
                        <template x-if="!pratinjau">
                            <div class="flex h-full w-full flex-col items-center justify-center bg-[#0082FF]/10 text-[#0060BF]">
                                <span class="font-mono-num text-lg font-extrabold">{{ $inisial }}</span>
                                <span class="mt-0.5 text-[9px] font-semibold uppercase tracking-wider opacity-75">Belum ada</span>
                            </div>
                        </template>
                    </div>

                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-[var(--ink)]">Foto Profil</h2>
                        <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)]">
                            Foto ini tampil pada halaman direktori pengurus di Beranda dan profil portal. Gunakan foto potret tegak (JPG, PNG, atau WEBP, maks. 2 MB).
                        </p>
                        <p x-show="namaBerkas" x-cloak class="font-mono-num mt-1.5 truncate text-xs font-semibold text-[#0060BF]" x-text="'Berkas dipilih: ' + namaBerkas"></p>
                        @error('foto_profil')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    <form method="POST" action="{{ route('profil.foto.update') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2.5">
                        @csrf
                        <label class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-4 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:bg-white hover:text-[#0060BF]">
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M1 5.25A2.25 2.25 0 0 1 3.25 3h13.5A2.25 2.25 0 0 1 19 5.25v9.5A2.25 2.25 0 0 1 16.75 17H3.25A2.25 2.25 0 0 1 1 14.75v-9.5Zm1.5 5.81v3.69c0 .414.336.75.75.75h13.5a.75.75 0 0 0 .75-.75v-2.69l-2.22-2.219a.75.75 0 0 0-1.06 0l-1.91 1.909.47.47a.75.75 0 1 1-1.06 1.06L6.53 8.091a.75.75 0 0 0-1.06 0l-2.97 2.97ZM12 7a1 1 0 1 1-2 0 1 1 0 0 1 2 0Z" clip-rule="evenodd" />
                            </svg>
                            <span>Pilih Foto</span>
                            <input
                                type="file"
                                name="foto_profil"
                                accept="image/jpeg,image/png,image/webp"
                                required
                                @change="pilihFoto($event)"
                                class="sr-only"
                            >
                        </label>

                        <button type="submit" class="btn-primary h-10 px-4 text-xs">
                            Simpan Foto
                        </button>
                    </form>

                    @if ($urlFoto)
                        <form method="POST" action="{{ route('profil.foto.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3.5 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                            >
                                Hapus Foto
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        {{-- Form Pembaruan Mandiri --}}
        <section class="grid gap-6 lg:grid-cols-2">
            {{-- Form Kontak & Alamat --}}
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <div class="border-b border-[var(--line)] pb-4">
                    <h2 class="text-base font-bold text-[var(--ink)]">Kontak &amp; Alamat Pribadi</h2>
                    <p class="mt-1 text-xs text-[var(--ink-muted)]">
                        Perbarui nomor HP aktif dan alamat domisili Anda untuk keperluan koordinasi biro.
                    </p>
                </div>

                <form method="POST" action="{{ route('profil.kontak.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="no_hp" class="field-label">Nomor HP / WhatsApp</label>
                        <input
                            id="no_hp"
                            name="no_hp"
                            type="text"
                            maxlength="20"
                            value="{{ old('no_hp', $user->no_hp) }}"
                            placeholder="Contoh: 081234567890"
                            class="field-input font-mono-num"
                        >
                        @error('no_hp')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="alamat" class="field-label">Alamat Domisili</label>
                        <textarea
                            id="alamat"
                            name="alamat"
                            rows="4"
                            maxlength="500"
                            placeholder="Masukkan alamat tempat tinggal saat ini..."
                            class="field-textarea"
                        >{{ old('alamat', $user->alamat) }}</textarea>
                        @error('alamat')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-1">
                        <button type="submit" class="btn-primary inline-flex h-10 cursor-pointer items-center justify-center px-5 text-sm font-semibold shadow-sm">
                            Simpan Kontak &amp; Alamat
                        </button>
                    </div>
                </form>
            </div>

            {{-- Form Ubah Kata Sandi --}}
            <div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <div class="border-b border-[var(--line)] pb-4">
                    <h2 class="text-base font-bold text-[var(--ink)]">Keamanan &amp; Kata Sandi</h2>
                    <p class="mt-1 text-xs text-[var(--ink-muted)]">
                        Gunakan kata sandi minimal 8 karakter dan jangan bagikan pihak lain.
                    </p>
                </div>

                <form method="POST" action="{{ route('profil.sandi.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="field-label">Kata Sandi Saat Ini</label>
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi saat ini"
                            class="field-input"
                        >
                        @error('current_password')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="field-label">Kata Sandi Baru</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            class="field-input"
                        >
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="field-label">Konfirmasi Kata Sandi Baru</label>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            required
                            minlength="8"
                            autocomplete="new-password"
                            placeholder="Ulangi kata sandi baru"
                            class="field-input"
                        >
                    </div>

                    <div class="pt-1">
                        <button
                            type="submit"
                            class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-[#FF6600] px-5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#EA580C] focus:outline-none focus:ring-2 focus:ring-[#FF6600]/30"
                        >
                            Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
@endsection
