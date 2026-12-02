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
