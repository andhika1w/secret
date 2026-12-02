<div
    id="modal-unggah-arsip"
    @class([
        'fixed inset-0 z-50 items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs',
        'flex' => $bukaModalUnggah,
        'hidden' => ! $bukaModalUnggah,
    ])
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-unggah-arsip-judul"
>
    <div class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-[var(--line)] bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] pb-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">Pustaka Arsip Digital</p>
                <h2 id="modal-unggah-arsip-judul" class="mt-0.5 text-base font-bold text-[var(--ink)]">
                    Unggah Dokumen Arsip
                </h2>
            </div>
            <button
                type="button"
                id="btn-tutup-modal-unggah"
                aria-label="Tutup popup unggah"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]"
            >
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('arsip-dokumen.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf

            <div class="grid gap-3.5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="judul_arsip" class="field-label">Judul Dokumen</label>
                    <input
                        id="judul_arsip"
                        name="judul"
                        type="text"
                        required
                        maxlength="200"
                        value="{{ old('judul') }}"
                        placeholder="Contoh: Surat Keputusan Kepengurusan 2026/2027"
                        class="field-input"
                    >
                </div>

                <div>
                    <label for="kategori_arsip" class="field-label">Kategori</label>
                    <select id="kategori_arsip" name="kategori" required class="field-input">
                        @foreach (\App\Models\ArsipDokumen::KATEGORI_OPTIONS as $kodeKategori => $namaKategori)
                            <option value="{{ $kodeKategori }}" @selected(old('kategori', 'surat_masuk') === $kodeKategori)>
                                {{ $namaKategori }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="periode_arsip" class="field-label">Periode Kepengurusan</label>
                    <input
                        id="periode_arsip"
                        name="periode"
                        type="text"
                        required
                        maxlength="20"
                        value="{{ old('periode', $user->periode_aktif ?: '2026/2027') }}"
                        class="field-input font-mono-num"
                    >
                </div>

                <div>
                    <label for="visibilitas_arsip" class="field-label">Visibilitas Akses</label>
                    <select id="visibilitas_arsip" name="visibilitas" required class="field-input">
                        @foreach ($opsiVisibilitasUnggah as $kodeVis => $namaVis)
                            <option value="{{ $kodeVis }}" @selected(old('visibilitas') === $kodeVis)>
                                {{ $namaVis }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="divisi_arsip" class="field-label">Divisi Terkait</label>
                    @if ($bisaLintasDivisi)
                        <select id="divisi_arsip" name="divisi_id" class="field-input">
                            <option value="">Tingkat Biro (Tanpa Divisi)</option>
                            @foreach ($daftarDivisi as $divisi)
                                <option value="{{ $divisi->id }}" @selected((int) old('divisi_id') === $divisi->id)>
                                    Divisi {{ $divisi->nama }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <input type="hidden" name="divisi_id" value="{{ $user->divisi_id }}">
                        <input type="text" disabled value="Divisi {{ $user->divisi?->nama ?? '-' }}" class="field-input bg-[var(--surface-muted)] text-[var(--ink-muted)]">
                    @endif
                </div>

                <div class="sm:col-span-2">
                    <label for="berkas_arsip" class="field-label">Berkas Dokumen (PDF, DOCX, XLSX, JPG/PNG, maks. 10 MB)</label>
                    <input
                        id="berkas_arsip"
                        name="berkas"
                        type="file"
                        required
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                        class="mt-1.5 block w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-2 text-xs text-[var(--ink)] file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#0082FF] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-[#006AD1]"
                    >
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                <button type="button" id="btn-batal-modal-unggah" class="h-10 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                    Batal
                </button>
                <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                    Simpan Arsip
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('modal-unggah-arsip');
        const btnOpen = document.getElementById('btn-buka-modal-unggah');
        const btnClose = document.getElementById('btn-tutup-modal-unggah');
        const btnCancel = document.getElementById('btn-batal-modal-unggah');

        function showModal() {
            modal?.classList.remove('hidden');
            modal?.classList.add('flex');
        }

        function hideModal() {
            modal?.classList.add('hidden');
            modal?.classList.remove('flex');
        }

        btnOpen?.addEventListener('click', showModal);
        btnClose?.addEventListener('click', hideModal);
        btnCancel?.addEventListener('click', hideModal);
        modal?.addEventListener('click', function (e) {
            if (e.target === modal) {
                hideModal();
            }
        });
    });
</script>
