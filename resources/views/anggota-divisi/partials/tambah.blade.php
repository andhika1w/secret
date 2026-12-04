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
    <form method="POST" action="{{ route('anggota-divisi.anggota.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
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
        <div>
            <label for="foto_profil_baru" class="field-label">Foto Profil (Opsional)</label>
            <input id="foto_profil_baru" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" class="field-input py-2 text-xs file:mr-2.5 file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#0060BF]">
        </div>
        <div class="flex items-end justify-between gap-3 sm:col-span-2 lg:col-span-3">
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
