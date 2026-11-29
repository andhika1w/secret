@extends('layouts.app')

@section('title', 'Data Anggota & Divisi')

@section('content')
    <div class="space-y-6">
        {{-- Header --}}
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_12px_32px_-20px_rgba(0,130,255,0.22)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">
                            Manajemen Organisasi
                        </span>
                        <span class="text-[var(--line)]">&bull;</span>
                        @if ($isSuperadmin)
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0060BF]">
                                Superadmin: CRUD Penuh &amp; Persetujuan Hapus Anggota
                            </span>
                        @elseif ($bisaCrud)
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#C2410C]">
                                Ketua: CRUD (Hapus Anggota Butuh Persetujuan Superadmin)
                            </span>
                        @else
                            <span class="text-xs font-semibold text-[var(--ink-muted)]">
                                Mode Pantau ({{ $user->labelJabatan() }})
                            </span>
                        @endif
                    </div>

                    <h1 class="mt-1 text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                        Data Anggota &amp; Divisi
                    </h1>
                    <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                        {{ $user->peran === \App\Enums\Peran::KetuaDivisi ? 'Menampilkan data anggota khusus pada divisi Anda.' : 'Pantau seluruh divisi, biodata pengurus, dan status keanggotaan aktif.' }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($user->peran === \App\Enums\Peran::KetuaDivisi)
                        <span class="rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 py-1.5 text-xs font-semibold text-[var(--ink)]">
                            Divisi {{ $user->divisi?->nama ?? '-' }}
                        </span>
                    @else
                        <span class="font-mono-num rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 py-1.5 text-xs font-semibold text-[var(--ink)]">
                            {{ $daftarDivisi->count() }} divisi
                        </span>
                    @endif
                    <span class="font-mono-num rounded-xl bg-[#0082FF]/10 px-3 py-1.5 text-xs font-semibold text-[#0060BF]">
                        {{ $totalSeluruhAnggota }} personel
                    </span>
                </div>
            </div>
        </section>

        {{-- Antrean Persetujuan Hapus Anggota (Tampil untuk Superadmin & Ketua) --}}
        @if ($bisaCrud && $permintaanHapusPending->isNotEmpty())
            <section class="rounded-2xl border border-[#FF6600]/35 bg-[#FFF7F0] p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#FF6600]/20 pb-3.5">
                    <div>
                        <h2 class="text-sm font-bold text-[#C2410C] sm:text-base">
                            Persetujuan Penghapusan Anggota ({{ $permintaanHapusPending->count() }} Menunggu)
                        </h2>
                        <p class="text-xs text-[var(--ink-muted)]">
                            Penghapusan data anggota yang diajukan oleh Ketua memerlukan persetujuan Superadmin sebelum dieksekusi.
                        </p>
                    </div>
                </div>

                <div class="mt-3.5 divide-y divide-[#FF6600]/15">
                    @foreach ($permintaanHapusPending as $permintaan)
                        @php
                            $targetAnggota = $permintaan->persetujuanable;
                        @endphp
                        <div class="flex flex-col justify-between gap-3 py-3 sm:flex-row sm:items-center">
                            <div class="min-w-0 space-y-0.5">
                                <p class="text-sm font-bold text-[var(--ink)]">
                                    {{ $targetAnggota?->name ?? 'Akun tidak ditemukan' }}
                                    @if ($targetAnggota)
                                        <span class="ml-1.5 rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-[#0060BF]">
                                            {{ $targetAnggota->labelJabatan() }}
                                            @if ($targetAnggota->divisi)
                                                &middot; {{ $targetAnggota->divisi->nama }}
                                            @endif
                                        </span>
                                    @endif
                                </p>
                                @if ($targetAnggota)
                                    <p class="font-mono-num text-xs text-[var(--ink-muted)]">
                                        {{ $targetAnggota->email }} @if($targetAnggota->nim) &middot; NIM: {{ $targetAnggota->nim }} @endif
                                    </p>
                                @endif
                                <p class="text-xs text-[var(--ink-muted)]">
                                    Catatan: {{ $permintaan->catatan }}
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                @if ($isSuperadmin)
                                    <form method="POST" action="{{ route('anggota-divisi.hapus.setujui', $permintaan) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="h-9 cursor-pointer rounded-xl bg-rose-600 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-rose-700"
                                        >
                                            Setujui &amp; Hapus
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('anggota-divisi.hapus.tolak', $permintaan) }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                                        >
                                            Tolak
                                        </button>
                                    </form>
                                @else
                                    <span class="rounded-xl bg-white px-3 py-1.5 text-xs font-semibold text-[#C2410C]">
                                        Menunggu Keputusan Superadmin
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Section: Pantau & Kelola Seluruh Divisi --}}
        @if ($bisaCrud)
        <section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div>
                    <h2 class="text-base font-bold text-[var(--ink)]">Pantau Seluruh Divisi</h2>
                    <p class="text-xs text-[var(--ink-muted)]">Klik divisi untuk memfilter daftar anggota di bawah.</p>
                </div>

                @if ($sudahFilterDivisi)
                    <a
                        href="{{ route('anggota-divisi.index') }}"
                        class="rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 py-1.5 text-xs font-semibold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]"
                    >
                        Reset Filter Divisi
                    </a>
                @endif
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($daftarDivisi as $divisi)
                    <div @class([
                        'flex flex-col justify-between gap-3 rounded-xl border p-4 transition-colors',
                        'border-[#0082FF] bg-[#0082FF]/5' => $filterDivisiId === $divisi->id,
                        'border-[var(--line)] bg-[var(--bg)]/60' => $filterDivisiId !== $divisi->id,
                    ])>
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono-num rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-bold text-[#0060BF]">
                                    {{ $divisi->kode }}
                                </span>
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $divisi->aktif,
                                    'bg-slate-100 text-slate-600' => ! $divisi->aktif,
                                ])>
                                    {{ $divisi->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            <h3 class="mt-2 text-sm font-bold text-[var(--ink)]">{{ $divisi->nama }}</h3>
                            <p class="mt-0.5 line-clamp-2 text-xs text-[var(--ink-muted)]">
                                {{ $divisi->deskripsi ?: 'Belum ada deskripsi divisi.' }}
                            </p>
                        </div>

                        <div class="space-y-2 border-t border-[var(--line)]/70 pt-3">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-mono-num font-bold text-[var(--ink)]">{{ $divisi->users_count }} anggota</span>
                                <a
                                    href="{{ route('anggota-divisi.index', ['divisi_id' => $divisi->id]) }}"
                                    class="font-semibold text-[#0060BF] no-underline hover:underline"
                                >
                                    Lihat Anggota &rarr;
                                </a>
                            </div>

                            @if ($bisaCrud)
                                <details class="text-xs">
                                    <summary class="cursor-pointer font-semibold text-[#C2410C] hover:underline">
                                        Kelola Divisi
                                    </summary>
                                    <form method="POST" action="{{ route('anggota-divisi.divisi.update', $divisi) }}" class="mt-2.5 space-y-2 border-t border-[var(--line)] pt-2.5">
                                        @csrf
                                        @method('PUT')
                                        <input type="text" name="kode" required maxlength="20" value="{{ $divisi->kode }}" placeholder="Kode" class="field-input h-9 text-xs font-mono-num uppercase">
                                        <input type="text" name="nama" required maxlength="100" value="{{ $divisi->nama }}" placeholder="Nama divisi" class="field-input h-9 text-xs">
                                        <textarea name="deskripsi" rows="2" placeholder="Deskripsi" class="field-textarea text-xs">{{ $divisi->deskripsi }}</textarea>
                                        <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--ink-muted)]">
                                            <input type="checkbox" name="aktif" value="1" @checked($divisi->aktif) class="h-3.5 w-3.5 accent-[#0082FF]">
                                            <span>Divisi aktif</span>
                                        </label>
                                        <button type="submit" class="btn-primary h-8 w-full cursor-pointer text-xs font-semibold">
                                            Simpan Perubahan
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('anggota-divisi.divisi.destroy', $divisi) }}" class="mt-2">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="h-8 w-full cursor-pointer rounded-lg border border-rose-200 bg-rose-50 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                            Hapus Divisi
                                        </button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($bisaCrud)
                <details class="mt-5 rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 p-4" @if ($errors->hasAny(['kode', 'nama'])) open @endif>
                    <summary class="cursor-pointer text-xs font-bold text-[#0060BF]">
                        + Tambah Divisi Baru
                    </summary>
                    <form method="POST" action="{{ route('anggota-divisi.divisi.store') }}" class="mt-4 grid gap-3 sm:grid-cols-4">
                        @csrf
                        <div>
                            <label for="kode_divisi_baru" class="field-label">Kode Divisi</label>
                            <input id="kode_divisi_baru" name="kode" type="text" required maxlength="20" value="{{ old('kode') }}" placeholder="Contoh: HUMAS" class="field-input font-mono-num uppercase">
                        </div>
                        <div>
                            <label for="nama_divisi_baru" class="field-label">Nama Divisi</label>
                            <input id="nama_divisi_baru" name="nama" type="text" required maxlength="100" value="{{ old('nama') }}" placeholder="Hubungan Masyarakat" class="field-input">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="deskripsi_divisi_baru" class="field-label">Deskripsi</label>
                            <input id="deskripsi_divisi_baru" name="deskripsi" type="text" maxlength="500" value="{{ old('deskripsi') }}" placeholder="Tugas pokok divisi" class="field-input">
                        </div>
                        <div class="flex items-center justify-between gap-3 sm:col-span-4">
                            <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--ink-muted)]">
                                <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 accent-[#0082FF]">
                                <span>Aktifkan divisi</span>
                            </label>
                            <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                                Simpan Divisi
                            </button>
                        </div>
                    </form>
                </details>
            @endif
        </section>
        @endif

        {{-- Section: Data Anggota & Pengurus --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
            <div class="border-b border-[var(--line)] pb-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-[var(--ink)]">
                            @if (in_array($user->peran, [\App\Enums\Peran::KetuaDivisi, \App\Enums\Peran::Anggota], true))
                                Daftar Anggota
                            @else
                                Data Anggota &amp; Pengurus
                            @endif
                        </h2>
                        <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                            @if ($isSuperadmin)
                                kaprodi atau pembimbing biro dapat merubah data dan menghapus data secara langsung.
                            @elseif ($bisaCrud)
                                Ketua dapat merubah data anggota. Penghapusan anggota memerlukan izin kaprodi atau pembimbing biro.
                            @else
                                Data personel organisasi sesuai hak visibilitas peran Anda.
                            @endif
                        </p>
                    </div>

                    @if ($bisaCrud)
                        @php
                            $tambahAnggotaTerbuka = $errors->hasAny(['name', 'email', 'nim', 'password', 'peran']);
                        @endphp
                        <button
                            type="button"
                            id="toggle-tambah-anggota"
                            title="Tambah Anggota / Pengurus Baru"
                            aria-label="Tambah Anggota / Pengurus Baru"
                            aria-controls="panel-tambah-anggota"
                            aria-expanded="{{ $tambahAnggotaTerbuka ? 'true' : 'false' }}"
                            class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-[#0082FF] text-white shadow-sm transition-colors hover:bg-[#006AD1]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M11 5a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM2.615 16.428a1.224 1.224 0 0 1-.569-1.175 6.002 6.002 0 0 1 11.908 0c.058.467-.172.92-.57 1.174A9.953 9.953 0 0 1 8 18a9.953 9.953 0 0 1-5.385-1.572ZM16.25 5.75a.75.75 0 0 0-1.5 0v2h-2a.75.75 0 0 0 0 1.5h2v2a.75.75 0 0 0 1.5 0v-2h2a.75.75 0 0 0 0-1.5h-2v-2Z" />
                            </svg>
                        </button>
                    @endif
                </div>

                @php
                    $isKetuaDivisi = $user->peran === \App\Enums\Peran::KetuaDivisi;
                @endphp
                <form method="GET" action="{{ route('anggota-divisi.index') }}" class="mt-4 grid gap-2.5 sm:grid-cols-12">
                    @if (! $isKetuaDivisi)
                        <select name="divisi_id" required aria-label="Pilih divisi wajib" class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-4">
                            <option value="" disabled @selected(! $sudahFilterDivisi)>-- Pilih Divisi (Wajib) --</option>
                            @foreach ($daftarDivisi as $divisi)
                                <option value="{{ $divisi->id }}" @selected($filterDivisiId === $divisi->id)>Divisi {{ $divisi->nama }}</option>
                            @endforeach
                            <option value="inti" @selected($rawDivisi === 'inti')>Pengurus Inti (Tanpa Divisi)</option>
                        </select>
                    @endif

                    <select name="angkatan" aria-label="Filter tahun angkatan" @class([
                        'h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs focus:border-[#0082FF] focus:bg-white focus:outline-none',
                        'sm:col-span-5' => $isKetuaDivisi,
                        'sm:col-span-3' => ! $isKetuaDivisi,
                    ])>
                        <option value="">Semua Angkatan</option>
                        @foreach ($daftarAngkatan as $tahun)
                            <option value="{{ $tahun }}" @selected($filterAngkatan === (string) $tahun)>Angkatan {{ $tahun }}</option>
                        @endforeach
                    </select>

                    <input
                        type="text"
                        name="cari"
                        value="{{ $cari }}"
                        placeholder="Cari nama / NIM / email"
                        aria-label="Cari anggota"
                        @class([
                            'h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3.5 text-xs focus:border-[#0082FF] focus:bg-white focus:outline-none',
                            'sm:col-span-5' => $isKetuaDivisi,
                            'sm:col-span-3' => ! $isKetuaDivisi,
                        ])
                    >

                    <button type="submit" class="h-10 w-full cursor-pointer rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1] sm:col-span-2">
                        Filter
                    </button>
                </form>
            </div>

            @if ($bisaCrud)
                <div
                    id="panel-tambah-anggota"
                    @class([
                        'mt-4 rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 p-4',
                        'hidden' => ! $errors->hasAny(['name', 'email', 'nim', 'password', 'peran']),
                    ])
                >
                    <div class="flex items-center justify-between gap-2 border-b border-[var(--line)] pb-3">
                        <h3 class="text-xs font-bold text-[#0060BF]">Tambah Anggota / Pengurus Baru</h3>
                        <button
                            type="button"
                            id="close-tambah-anggota"
                            aria-label="Tutup form tambah anggota"
                            title="Tutup"
                            class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-white hover:text-[var(--ink)]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('anggota-divisi.anggota.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @csrf
                        <div>
                            <label for="name_baru" class="field-label">Nama Lengkap</label>
                            <input id="name_baru" name="name" type="text" required value="{{ old('name') }}" class="field-input">
                        </div>
                        <div>
                            <label for="email_baru" class="field-label">Email</label>
                            <input id="email_baru" name="email" type="email" required value="{{ old('email') }}" class="field-input">
                        </div>
                        <div>
                            <label for="nim_baru" class="field-label">NIM (Opsional)</label>
                            <input id="nim_baru" name="nim" type="text" value="{{ old('nim') }}" placeholder="Contoh: f11.2026.00213" class="field-input font-mono-num">
                        </div>
                        <div>
                            <label for="peran_baru" class="field-label">Peran</label>
                            <select id="peran_baru" name="peran" required class="field-input">
                                @foreach ($peranDikelola as $peranOpsi)
                                    <option value="{{ $peranOpsi->value }}" @selected(old('peran', 'anggota') === $peranOpsi->value)>
                                        {{ $peranOpsi->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="divisi_baru" class="field-label">Divisi</label>
                            <select id="divisi_baru" name="divisi_id" class="field-input">
                                <option value="">Tanpa Divisi (Inti / Pengawas)</option>
                                @foreach ($daftarDivisi as $divisi)
                                    <option value="{{ $divisi->id }}" @selected((int) old('divisi_id') === $divisi->id)>{{ $divisi->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="jabatan_baru" class="field-label">Label Jabatan (Opsional)</label>
                            <input id="jabatan_baru" name="jabatan" type="text" value="{{ old('jabatan') }}" placeholder="Contoh: Anggota Ritek" class="field-input">
                        </div>
                        <div>
                            <label for="no_hp_baru" class="field-label">No. HP (Opsional)</label>
                            <input id="no_hp_baru" name="no_hp" type="text" value="{{ old('no_hp') }}" class="field-input font-mono-num">
                        </div>
                        <div>
                            <label for="password_baru" class="field-label">Kata Sandi Awal</label>
                            <input id="password_baru" name="password" type="password" required minlength="8" placeholder="Minimal 8 karakter" class="field-input">
                        </div>
                        <div class="flex items-end justify-between gap-3">
                            <label class="flex cursor-pointer items-center gap-2 pb-2.5 text-xs text-[var(--ink-muted)]">
                                <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 accent-[#0082FF]">
                                <span>Akun aktif</span>
                            </label>
                            <button type="submit" class="btn-primary h-11 cursor-pointer px-5 text-xs font-semibold">
                                Simpan Anggota
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            @if (! $sudahFilterDivisi)
                <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-[var(--line)] bg-[var(--bg)]/50 px-6 py-12 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#0082FF]/10 text-[#0082FF]">
                        <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <h3 class="mt-3 text-sm font-bold text-[var(--ink)]">Pilih Divisi Terlebih Dahulu</h3>
                    <p class="mt-1 max-w-md text-xs leading-relaxed text-[var(--ink-muted)]">
                        Silakan pilih minimal divisi yang ingin dilihat pada filter di atas @if ($bisaCrud)(atau klik <strong>Lihat Anggota</strong> pada kartu divisi) @endif untuk menampilkan kartu data anggota.
                    </p>
                </div>
            @elseif ($daftarAnggota->isEmpty())
                <p class="py-10 text-center text-sm text-[var(--ink-muted)]">
                    Tidak ada data anggota yang sesuai dengan filter saat ini.
                </p>
            @else
                <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($daftarAnggota as $anggota)
                        @php
                            $bisaEditBaris = $bisaCrud && in_array($anggota->peran, $peranDikelola, true);
                            $bisaHapusBaris = $bisaCrud
                                && $anggota->id !== $user->id
                                && ! $anggota->peran->isSuperadmin()
                                && ! ($user->peran === \App\Enums\Peran::Ketua && $anggota->peran === \App\Enums\Peran::Ketua);
                            $sedangMenungguHapus = $anggota->permintaanHapusMenunggu !== null;
                        @endphp
                        <article class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                            <div>
                                {{-- Card Header --}}
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#0082FF]/10 text-xs font-bold text-[#0060BF]">
                                            {{ strtoupper(mb_substr($anggota->name, 0, 2)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-[var(--ink)]">{{ $anggota->name }}</h3>
                                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                                <span @class([
                                                    'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                                    'bg-emerald-100 text-emerald-800' => $anggota->aktif,
                                                    'bg-slate-100 text-slate-600' => ! $anggota->aktif,
                                                ])>
                                                    {{ $anggota->aktif ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                                @if ($sedangMenungguHapus)
                                                    <span class="rounded-full bg-[#FF6600]/15 px-2 py-0.5 text-[10px] font-bold text-[#C2410C]">
                                                        Menunggu Persetujuan Hapus
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Badges Row --}}
                                <div class="mt-3.5 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-xs font-semibold text-[#0060BF]">
                                        {{ $anggota->labelJabatan() }}
                                    </span>
                                    @if ($anggota->divisi)
                                        <span class="rounded-lg bg-[#FF6600]/10 px-2.5 py-1 text-xs font-semibold text-[#C2410C]">
                                            {{ $anggota->divisi->nama }}
                                        </span>
                                    @else
                                        <span class="rounded-lg bg-[var(--surface-muted)] px-2.5 py-1 text-xs font-medium text-[var(--ink-muted)]">
                                            Pengurus Inti
                                        </span>
                                    @endif
                                </div>

                                {{-- Metadata Block --}}
                                <dl class="mt-3.5 space-y-1.5 rounded-xl border border-[var(--line)]/70 bg-[var(--bg)]/60 p-3 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-[var(--ink-muted)]">Email</dt>
                                        <dd class="font-mono-num truncate font-medium text-[var(--ink)]">{{ $anggota->email }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-[var(--ink-muted)]">NIM</dt>
                                        <dd class="font-mono-num font-medium text-[var(--ink)]">{{ $anggota->nim ?? '-' }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-[var(--ink-muted)]">Angkatan</dt>
                                        <dd class="font-mono-num font-medium text-[var(--ink)]">{{ $anggota->tahunAngkatan() ?? '-' }}</dd>
                                    </div>
                                    @if ($anggota->no_hp)
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-[var(--ink-muted)]">No. HP</dt>
                                            <dd class="font-mono-num font-medium text-[var(--ink)]">{{ $anggota->no_hp }}</dd>
                                        </div>
                                    @endif
                                </dl>
                            </div>

                            {{-- Tombol Pop-Up Ubah / Hapus --}}
                            @if ($bisaEditBaris || $bisaHapusBaris)
                                <button
                                    type="button"
                                    data-modal-target="modal-anggota-{{ $anggota->id }}"
                                    class="mt-4 inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/10"
                                >
                                    <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z" />
                                        <path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z" />
                                    </svg>
                                    <span>Ubah / Hapus Data</span>
                                </button>

                                {{-- Pop-Up Modal Ubah / Hapus Anggota --}}
                                <div
                                    id="modal-anggota-{{ $anggota->id }}"
                                    role="dialog"
                                    aria-modal="true"
                                    aria-labelledby="modal-title-{{ $anggota->id }}"
                                    class="modal-overlay fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/45 p-4 backdrop-blur-xs"
                                >
                                    <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl">
                                        <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>

                                        <div class="flex items-center justify-between gap-3 border-b border-[var(--line)] px-6 py-4">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#0082FF]/10 text-xs font-bold text-[#0060BF]">
                                                    {{ strtoupper(mb_substr($anggota->name, 0, 2)) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <h3 id="modal-title-{{ $anggota->id }}" class="truncate text-sm font-bold text-[var(--ink)]">
                                                        Ubah / Hapus Data {{ $anggota->name }}
                                                    </h3>
                                                    <p class="truncate text-[11px] text-[var(--ink-muted)]">{{ $anggota->labelJabatan() }}</p>
                                                </div>
                                            </div>
                                            <button
                                                type="button"
                                                data-modal-close
                                                aria-label="Tutup pop-up"
                                                class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                                            >
                                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                                </svg>
                                            </button>
                                        </div>

                                        <div class="max-h-[80dvh] overflow-y-auto p-6">
                                            @if ($bisaEditBaris)
                                                <form method="POST" action="{{ route('anggota-divisi.anggota.update', $anggota) }}" class="grid gap-3.5 sm:grid-cols-2">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="sm:col-span-2">
                                                        <label class="field-label">Nama Lengkap</label>
                                                        <input type="text" name="name" required value="{{ $anggota->name }}" class="field-input h-10 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="field-label">Email</label>
                                                        <input type="email" name="email" required value="{{ $anggota->email }}" class="field-input h-10 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="field-label">NIM</label>
                                                        <input type="text" name="nim" value="{{ $anggota->nim }}" class="field-input h-10 text-xs font-mono-num">
                                                    </div>
                                                    <div>
                                                        <label class="field-label">Peran</label>
                                                        <select name="peran" required class="field-input h-10 text-xs">
                                                            @foreach ($peranDikelola as $peranOpsi)
                                                                <option value="{{ $peranOpsi->value }}" @selected($anggota->peran === $peranOpsi)>
                                                                    {{ $peranOpsi->label() }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="field-label">Divisi</label>
                                                        <select name="divisi_id" class="field-input h-10 text-xs">
                                                            <option value="">Tanpa Divisi</option>
                                                            @foreach ($daftarDivisi as $divisi)
                                                                <option value="{{ $divisi->id }}" @selected($anggota->divisi_id === $divisi->id)>{{ $divisi->nama }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="field-label">Label Jabatan</label>
                                                        <input type="text" name="jabatan" value="{{ $anggota->jabatan }}" class="field-input h-10 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="field-label">No. HP</label>
                                                        <input type="text" name="no_hp" value="{{ $anggota->no_hp }}" class="field-input h-10 text-xs font-mono-num">
                                                    </div>
                                                    <div class="sm:col-span-2">
                                                        <label class="field-label">Reset Sandi (Opsional)</label>
                                                        <input type="password" name="password" minlength="8" placeholder="Kosongkan jika tetap" class="field-input h-10 text-xs">
                                                    </div>
                                                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1 sm:col-span-2">
                                                        <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--ink-muted)]">
                                                            <input type="checkbox" name="aktif" value="1" @checked($anggota->aktif) class="h-4 w-4 accent-[#0082FF]">
                                                            <span>Akun aktif</span>
                                                        </label>
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" data-modal-close class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)] hover:bg-[var(--surface-muted)]">
                                                                Batal
                                                            </button>
                                                            <button type="submit" class="btn-primary h-9 cursor-pointer px-4 text-xs font-semibold">
                                                                Simpan Perubahan
                                                            </button>
                                                        </div>
                                                    </div>
                                                </form>
                                            @endif

                                            @if ($bisaHapusBaris && ! $sedangMenungguHapus)
                                                <form method="POST" action="{{ route('anggota-divisi.anggota.destroy', $anggota) }}" class="mt-5 space-y-2.5 rounded-xl border border-rose-200 bg-rose-50/60 p-4">
                                                    @csrf
                                                    @method('DELETE')
                                                    <p class="text-xs font-bold text-rose-800">
                                                        {{ $isSuperadmin ? 'Hapus Permanen Anggota' : 'Ajukan Penghapusan ke Superadmin' }}
                                                    </p>
                                                    @if (! $isSuperadmin)
                                                        <input
                                                            type="text"
                                                            name="alasan_hapus"
                                                            maxlength="255"
                                                            placeholder="Alasan penghapusan untuk Superadmin (opsional)"
                                                            class="field-input mt-0 h-9 bg-white text-xs"
                                                        >
                                                    @else
                                                        <p class="text-[11px] text-rose-700">Tindakan ini langsung menghapus akun anggota secara permanen.</p>
                                                    @endif
                                                    <button
                                                        type="submit"
                                                        class="h-9 w-full cursor-pointer rounded-xl bg-rose-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-rose-700"
                                                    >
                                                        {{ $isSuperadmin ? 'Hapus Permanen' : 'Ajukan Hapus ke Superadmin' }}
                                                    </button>
                                                </form>
                                            @elseif ($sedangMenungguHapus)
                                                <div class="mt-5 rounded-xl border border-[#FF6600]/30 bg-[#FFF7F0] p-3.5 text-xs font-semibold text-[#C2410C]">
                                                    Penghapusan akun ini sedang menunggu persetujuan Superadmin.
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    @if ($bisaCrud)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const toggleBtn = document.getElementById('toggle-tambah-anggota');
                const closeBtn = document.getElementById('close-tambah-anggota');
                const panel = document.getElementById('panel-tambah-anggota');

                function setTambahPanel(open) {
                    if (!panel) {
                        return;
                    }
                    panel.classList.toggle('hidden', !open);
                    toggleBtn?.setAttribute('aria-expanded', open ? 'true' : 'false');
                }

                toggleBtn?.addEventListener('click', function () {
                    setTambahPanel(panel?.classList.contains('hidden') ?? true);
                });

                closeBtn?.addEventListener('click', function () {
                    setTambahPanel(false);
                });

                function openModal(modal) {
                    if (!modal) {
                        return;
                    }
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    document.body.classList.add('overflow-hidden');
                }

                function closeModal(modal) {
                    if (!modal) {
                        return;
                    }
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    document.body.classList.remove('overflow-hidden');
                }

                document.querySelectorAll('[data-modal-target]').forEach(function (trigger) {
                    trigger.addEventListener('click', function () {
                        const targetId = trigger.getAttribute('data-modal-target');
                        if (targetId) {
                            openModal(document.getElementById(targetId));
                        }
                    });
                });

                document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        closeModal(btn.closest('.modal-overlay'));
                    });
                });

                document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
                    overlay.addEventListener('click', function (event) {
                        if (event.target === overlay) {
                            closeModal(overlay);
                        }
                    });
                });

                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        document.querySelectorAll('.modal-overlay.flex').forEach(function (openOverlay) {
                            closeModal(openOverlay);
                        });
                    }
                });
            });
        </script>
    @endif
@endsection
