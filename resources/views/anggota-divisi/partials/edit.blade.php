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
                @if ($anggota->urlFotoProfil())
                    <img
                        src="{{ $anggota->urlFotoProfil() }}"
                        alt="Foto {{ $anggota->name }}"
                        width="36"
                        height="36"
                        class="h-9 w-9 shrink-0 rounded-full border border-[var(--line)] object-cover object-top"
                    >
                @else
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#0082FF]/10 text-xs font-bold text-[#0060BF]">
                        {{ strtoupper(mb_substr($anggota->name, 0, 2)) }}
                    </span>
                @endif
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
                <form method="POST" action="{{ route('anggota-divisi.anggota.update', $anggota) }}" enctype="multipart/form-data" class="grid gap-3.5 sm:grid-cols-2">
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
                        <label class="field-label">Foto Profil (JPG/PNG/WEBP, maks. 2 MB)</label>
                        <input
                            type="file"
                            name="foto_profil"
                            accept="image/jpeg,image/png,image/webp"
                            class="field-input h-10 py-1.5 text-xs file:mr-2.5 file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#0060BF]"
                        >
                        @if ($anggota->urlFotoProfil())
                            <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-rose-700">
                                <input type="checkbox" name="hapus_foto_profil" value="1" class="h-3.5 w-3.5 accent-rose-600">
                                <span>Hapus foto profil saat ini</span>
                            </label>
                        @endif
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
