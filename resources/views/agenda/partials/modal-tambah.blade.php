{{-- Modal Tambah Agenda Baru (shadcn/ui Dialog) --}}
@if ($bisaKelolaAgenda)
    @php
        $terpilihTambahIds = $bukaModalTambah
            ? collect(old('ditunjuk_ids', []))->map(fn ($id) => (int) $id)->all()
            : [];
    @endphp
    <div
        id="modal-tambah-agenda"
        @class([
            'agenda-modal fixed inset-0 z-50 items-center justify-center bg-slate-950/55 p-4 backdrop-blur-xs',
            'flex' => $bukaModalTambah,
            'hidden' => ! $bukaModalTambah,
        ])
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-tambah-agenda-judul"
    >
        <div class="max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-xl border border-[var(--line)] bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] px-5 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">Kalender Kegiatan</p>
                    <h3 id="modal-tambah-agenda-judul" class="mt-0.5 text-base font-bold text-[var(--ink)]">
                        Tambah Agenda Baru
                    </h3>
                </div>
                <button
                    type="button"
                    data-modal-close
                    aria-label="Tutup dialog tambah agenda"
                    class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <div class="p-5">
                @if ($bukaModalTambah && $errors->any())
                    <div class="mb-4 rounded-lg border border-rose-200 border-l-4 border-l-rose-600 bg-rose-50/70 px-4 py-3 text-xs text-rose-800">
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('agenda.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="form_action" value="tambah">

                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="judul_baru" class="field-label">Judul Agenda</label>
                            <input
                                id="judul_baru"
                                name="judul"
                                type="text"
                                required
                                maxlength="200"
                                value="{{ $bukaModalTambah ? old('judul') : '' }}"
                                placeholder="Contoh: Rapat Koordinasi Bulanan / Technical Meeting"
                                class="field-input"
                            >
                        </div>

                        <div>
                            <label for="jenis_baru" class="field-label">Jenis Agenda</label>
                            <select id="jenis_baru" name="jenis" class="field-input">
                                @foreach (\App\Models\Agenda::JENIS_OPTIONS as $kodeJenis => $namaJenis)
                                    <option value="{{ $kodeJenis }}" @selected(($bukaModalTambah ? old('jenis', 'rapat') : 'rapat') === $kodeJenis)>
                                        {{ $namaJenis }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="lokasi_baru" class="field-label">Ruangan / Lokasi</label>
                            <input
                                id="lokasi_baru"
                                name="lokasi"
                                type="text"
                                required
                                maxlength="200"
                                value="{{ $bukaModalTambah ? old('lokasi') : '' }}"
                                placeholder="Contoh: Ruang Rapat H.2.1 / Sekretariat"
                                class="field-input"
                            >
                        </div>

                        <div>
                            <label for="divisi_baru" class="field-label">Cakupan Divisi</label>
                            @if ($bisaLintasDivisi)
                                <select id="divisi_baru" name="divisi_id" class="field-input">
                                    <option value="">Seluruh Biro (Global)</option>
                                    @foreach ($daftarDivisi as $divisi)
                                        <option value="{{ $divisi->id }}" @selected($bukaModalTambah && (int) old('divisi_id') === $divisi->id)>
                                            Divisi {{ $divisi->nama }}
                                        </option>
                                    @endforeach
                                </select>
                            @else
                                <input type="hidden" name="divisi_id" value="{{ $user->divisi_id }}">
                                <input
                                    id="divisi_baru"
                                    type="text"
                                    disabled
                                    value="Divisi {{ $user->divisi?->nama ?? '-' }}"
                                    class="field-input bg-[var(--surface-muted)] text-[var(--ink-muted)]"
                                >
                            @endif
                        </div>

                        <div>
                            <label for="tanggal_baru" class="field-label">Tanggal</label>
                            <input
                                id="tanggal_baru"
                                name="tanggal"
                                type="date"
                                required
                                value="{{ $bukaModalTambah ? old('tanggal', now()->format('Y-m-d')) : now()->format('Y-m-d') }}"
                                class="field-input font-mono-num"
                            >
                        </div>

                        <div>
                            <label for="jam_mulai_baru" class="field-label">Jam Mulai</label>
                            <input
                                id="jam_mulai_baru"
                                name="jam_mulai"
                                type="time"
                                required
                                value="{{ $bukaModalTambah ? old('jam_mulai', '09:00') : '09:00' }}"
                                class="field-input font-mono-num"
                            >
                        </div>

                        <div>
                            <label for="jam_selesai_baru" class="field-label">Jam Selesai</label>
                            <input
                                id="jam_selesai_baru"
                                name="jam_selesai"
                                type="time"
                                required
                                value="{{ $bukaModalTambah ? old('jam_selesai', '11:00') : '11:00' }}"
                                class="field-input font-mono-num"
                            >
                        </div>

                        <div class="sm:col-span-2">
                            <label for="deskripsi_baru" class="field-label">Deskripsi / Catatan Rapat (Opsional)</label>
                            <textarea
                                id="deskripsi_baru"
                                name="deskripsi"
                                rows="2"
                                maxlength="2000"
                                placeholder="Bahasan rapat, perlengkapan, atau arahan tugas..."
                                class="field-textarea"
                            >{{ $bukaModalTambah ? old('deskripsi') : '' }}</textarea>
                        </div>

                        <div>
                            <label for="kuota_peserta_baru" class="field-label">Kuota Peserta (Opsional)</label>
                            <input
                                id="kuota_peserta_baru"
                                name="kuota_peserta"
                                type="number"
                                min="1"
                                max="10000"
                                value="{{ $bukaModalTambah ? old('kuota_peserta') : '' }}"
                                placeholder="Tanpa batas kuota"
                                class="field-input font-mono-num"
                            >
                        </div>

                        <div class="flex items-end pb-1">
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 px-3 py-2.5 text-xs font-medium text-[var(--ink)]">
                                <input
                                    type="checkbox"
                                    name="perlu_pendaftaran"
                                    value="1"
                                    @checked($bukaModalTambah && old('perlu_pendaftaran'))
                                    class="h-4 w-4 rounded accent-[#0082FF]"
                                >
                                <span>Aktifkan pendaftaran peserta</span>
                            </label>
                        </div>
                    </div>

                    @include('agenda.partials.tag-picker', [
                        'terpilihIds' => $terpilihTambahIds,
                        'subjudulTag' => 'Anggota yang ditandai akan melihat lencana "Anda Ditunjuk" pada kalender mereka.',
                    ])

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] pt-4">
                        <button
                            type="button"
                            data-modal-close
                            class="inline-flex h-10 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#0082FF] px-5 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#006AD1]"
                        >
                            Simpan Agenda ke Kalender
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
