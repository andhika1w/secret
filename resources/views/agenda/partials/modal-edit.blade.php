{{-- Modal Edit Agenda (shadcn/ui Dialog) --}}
@foreach ($kumpulanAgendaModal as $agendaModal)
    @php
        $bisaEditModal = $bisaKelolaAgenda && ($bisaLintasDivisi || $agendaModal->divisi_id === $user->divisi_id);
    @endphp

    @if ($bisaEditModal)
        @php
            $isEditIni = $idEditTerbuka === $agendaModal->id;
            $terpilihEditIds = $isEditIni
                ? collect(old('ditunjuk_ids', []))->map(fn ($id) => (int) $id)->all()
                : $agendaModal->anggotaDitunjuk->pluck('id')->all();
        @endphp
        <div
            id="modal-edit-agenda-{{ $agendaModal->id }}"
            @class([
                'agenda-modal fixed inset-0 z-50 items-center justify-center bg-slate-950/55 p-4 backdrop-blur-xs',
                'flex' => $isEditIni,
                'hidden' => ! $isEditIni,
            ])
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-edit-judul-{{ $agendaModal->id }}"
        >
            <div class="max-h-[92dvh] w-full max-w-2xl overflow-y-auto rounded-xl border border-[var(--line)] bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] px-5 py-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">Ubah Agenda Kalender</p>
                        <h3 id="modal-edit-judul-{{ $agendaModal->id }}" class="mt-0.5 text-base font-bold text-[var(--ink)]">
                            {{ $agendaModal->judul }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        data-modal-close
                        aria-label="Tutup dialog ubah agenda"
                        class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                    >
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                <div class="p-5">
                    @if ($isEditIni && $errors->any())
                        <div class="mb-4 rounded-lg border border-rose-200 border-l-4 border-l-rose-600 bg-rose-50/70 px-4 py-3 text-xs text-rose-800">
                            <ul class="list-disc space-y-1 pl-4">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('agenda.update', $agendaModal) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_action" value="edit-{{ $agendaModal->id }}">

                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="judul_edit_{{ $agendaModal->id }}" class="field-label">Judul Agenda</label>
                                <input
                                    id="judul_edit_{{ $agendaModal->id }}"
                                    name="judul"
                                    type="text"
                                    required
                                    maxlength="200"
                                    value="{{ $isEditIni ? old('judul') : $agendaModal->judul }}"
                                    class="field-input"
                                >
                            </div>

                            <div>
                                <label for="jenis_edit_{{ $agendaModal->id }}" class="field-label">Jenis Agenda</label>
                                <select id="jenis_edit_{{ $agendaModal->id }}" name="jenis" class="field-input">
                                    @foreach (\App\Models\Agenda::JENIS_OPTIONS as $kodeJenis => $namaJenis)
                                        <option value="{{ $kodeJenis }}" @selected(($isEditIni ? old('jenis') : $agendaModal->jenis) === $kodeJenis)>
                                            {{ $namaJenis }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="lokasi_edit_{{ $agendaModal->id }}" class="field-label">Ruangan / Lokasi</label>
                                <input
                                    id="lokasi_edit_{{ $agendaModal->id }}"
                                    name="lokasi"
                                    type="text"
                                    required
                                    maxlength="200"
                                    value="{{ $isEditIni ? old('lokasi') : $agendaModal->lokasi }}"
                                    class="field-input"
                                >
                            </div>

                            <div>
                                <label for="divisi_edit_{{ $agendaModal->id }}" class="field-label">Cakupan Divisi</label>
                                @if ($bisaLintasDivisi)
                                    <select id="divisi_edit_{{ $agendaModal->id }}" name="divisi_id" class="field-input">
                                        <option value="">Seluruh Biro (Global)</option>
                                        @foreach ($daftarDivisi as $divisi)
                                            <option value="{{ $divisi->id }}" @selected((int) ($isEditIni ? old('divisi_id') : $agendaModal->divisi_id) === $divisi->id)>
                                                Divisi {{ $divisi->nama }}
                                            </option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="hidden" name="divisi_id" value="{{ $agendaModal->divisi_id }}">
                                    <input type="text" disabled value="Divisi {{ $agendaModal->divisi?->nama ?? '-' }}" class="field-input bg-[var(--surface-muted)] text-[var(--ink-muted)]">
                                @endif
                            </div>

                            <div>
                                <label for="tanggal_edit_{{ $agendaModal->id }}" class="field-label">Tanggal</label>
                                <input
                                    id="tanggal_edit_{{ $agendaModal->id }}"
                                    name="tanggal"
                                    type="date"
                                    required
                                    value="{{ $isEditIni ? old('tanggal') : $agendaModal->waktu_mulai?->format('Y-m-d') }}"
                                    class="field-input font-mono-num"
                                >
                            </div>

                            <div>
                                <label for="jam_mulai_edit_{{ $agendaModal->id }}" class="field-label">Jam Mulai</label>
                                <input
                                    id="jam_mulai_edit_{{ $agendaModal->id }}"
                                    name="jam_mulai"
                                    type="time"
                                    required
                                    value="{{ $isEditIni ? old('jam_mulai') : $agendaModal->waktu_mulai?->format('H:i') }}"
                                    class="field-input font-mono-num"
                                >
                            </div>

                            <div>
                                <label for="jam_selesai_edit_{{ $agendaModal->id }}" class="field-label">Jam Selesai</label>
                                <input
                                    id="jam_selesai_edit_{{ $agendaModal->id }}"
                                    name="jam_selesai"
                                    type="time"
                                    required
                                    value="{{ $isEditIni ? old('jam_selesai') : $agendaModal->waktu_selesai?->format('H:i') }}"
                                    class="field-input font-mono-num"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="deskripsi_edit_{{ $agendaModal->id }}" class="field-label">Deskripsi / Catatan Rapat</label>
                                <textarea id="deskripsi_edit_{{ $agendaModal->id }}" name="deskripsi" rows="2" maxlength="2000" class="field-textarea">{{ $isEditIni ? old('deskripsi') : $agendaModal->deskripsi }}</textarea>
                            </div>

                            <div>
                                <label for="kuota_edit_{{ $agendaModal->id }}" class="field-label">Kuota Peserta (Opsional)</label>
                                <input
                                    id="kuota_edit_{{ $agendaModal->id }}"
                                    name="kuota_peserta"
                                    type="number"
                                    min="1"
                                    max="10000"
                                    value="{{ $isEditIni ? old('kuota_peserta') : $agendaModal->kuota_peserta }}"
                                    placeholder="Tanpa batas"
                                    class="field-input font-mono-num"
                                >
                            </div>

                            <div class="flex items-end pb-1">
                                <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 px-3 py-2.5 text-xs font-medium text-[var(--ink)]">
                                    <input
                                        type="checkbox"
                                        name="perlu_pendaftaran"
                                        value="1"
                                        @checked((bool) ($isEditIni ? old('perlu_pendaftaran') : $agendaModal->perlu_pendaftaran))
                                        class="h-4 w-4 rounded accent-[#0082FF]"
                                    >
                                    <span>Aktifkan pendaftaran peserta</span>
                                </label>
                            </div>
                        </div>

                        @include('agenda.partials.tag-picker', ['terpilihIds' => $terpilihEditIds])

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[var(--line)] pt-4">
                            <span class="text-[11px] text-[var(--ink-muted)]">Perubahan langsung tampil pada kalender anggota terkait.</span>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-modal-close
                                    class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#006AD1]"
                                >
                                    Simpan Perubahan
                                </button>
                            </div>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('agenda.destroy', $agendaModal) }}" class="mt-3 border-t border-[var(--line)] pt-3">
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="h-9 w-full cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-4 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                        >
                            Hapus Agenda Ini
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach
