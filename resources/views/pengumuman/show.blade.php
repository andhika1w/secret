@extends('layouts.app')

@section('title', $pengumuman->judul)

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('pengumuman.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0060BF] no-underline hover:underline">
                &larr; Kembali ke Pengumuman &amp; Arsip
            </a>

            <div class="flex flex-wrap items-center gap-2">
                @if ($bisaPulihkan)
                    <form method="POST" action="{{ route('pengumuman.restore', $pengumuman->id) }}">
                        @csrf
                        <button type="submit" class="h-9 cursor-pointer rounded-xl bg-emerald-600 px-4 text-xs font-semibold text-white hover:bg-emerald-700">
                            Pulihkan Pengumuman
                        </button>
                    </form>
                @endif

                @if ($bisaSunting)
                    <button
                        type="button"
                        data-modal-target="modal-edit-pengumuman"
                        class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[#0060BF] hover:border-[#0082FF]"
                    >
                        Sunting
                    </button>
                @endif

                @if ($bisaTerbitkanAtauArsip && in_array($pengumuman->status, ['draft', 'terjadwal'], true))
                    <form method="POST" action="{{ route('pengumuman.publish', $pengumuman) }}">
                        @csrf
                        <input type="hidden" name="aksi_terbit" value="terbit">
                        <button type="submit" class="btn-primary h-9 cursor-pointer px-4 text-xs font-semibold">
                            Terbitkan Sekarang
                        </button>
                    </form>
                @endif

                @if ($bisaTerbitkanAtauArsip && $pengumuman->status === 'terbit')
                    <form method="POST" action="{{ route('pengumuman.archive', $pengumuman) }}">
                        @csrf
                        <button type="submit" class="h-9 cursor-pointer rounded-xl bg-[#FF6600] px-4 text-xs font-semibold text-white hover:bg-[#E05A00]">
                            Arsipkan
                        </button>
                    </form>
                @endif

                @if ($bisaTerbitkanAtauArsip)
                    <form method="POST" action="{{ route('pengumuman.destroy', $pengumuman) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-9 cursor-pointer rounded-xl bg-rose-600 px-3.5 text-xs font-semibold text-white hover:bg-rose-700">
                            Hapus
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Isi Utama Pengumuman --}}
        <article class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="p-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($pengumuman->deleted_at !== null)
                        <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-bold text-rose-800">Terhapus (Soft Delete)</span>
                    @endif
                    @if ($pengumuman->disematkan)
                        <span class="rounded-full bg-[#FF6600]/15 px-3 py-1 text-xs font-bold text-[#C2410C]">Disematkan</span>
                    @endif
                    <span class="rounded-full bg-[#0082FF]/10 px-3 py-1 text-xs font-bold text-[#0060BF]">{{ $pengumuman->labelCakupan() }}</span>
                    <span class="rounded-full bg-[var(--surface-muted)] px-3 py-1 text-xs font-semibold text-[var(--ink-muted)]">{{ $pengumuman->labelStatus() }}</span>
                </div>

                <h1 class="mt-3 text-2xl font-bold tracking-tight text-[var(--ink)]">{{ $pengumuman->judul }}</h1>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">
                    Dibuat oleh <strong>{{ $pengumuman->nama_pembuat_snapshot }}</strong>
                    @if ($pengumuman->nama_penerbit_snapshot)
                        &middot; Diterbitkan oleh <strong>{{ $pengumuman->nama_penerbit_snapshot }}</strong>
                    @endif
                    @if ($pengumuman->dipublikasikan_pada)
                        &middot; <span class="font-mono-num">{{ $pengumuman->dipublikasikan_pada->format('d M Y, H:i') }} WIB</span>
                    @elseif ($pengumuman->dijadwalkan_pada)
                        &middot; Dijadwalkan: <span class="font-mono-num">{{ $pengumuman->dijadwalkan_pada->format('d M Y, H:i') }} WIB</span>
                    @endif
                </p>

                <div class="mt-6 whitespace-pre-line border-t border-[var(--line)] pt-6 text-sm leading-relaxed text-[var(--ink)]">
                    {{ $pengumuman->isi }}
                </div>

                @if ($pengumuman->path_lampiran)
                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[var(--line)] bg-[var(--bg)] p-4">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-[var(--ink)]">Lampiran Berkas</p>
                            <p class="truncate text-xs text-[var(--ink-muted)]">
                                {{ $pengumuman->nama_lampiran_asli }}
                                @if ($pengumuman->ukuran_lampiran_byte)
                                    ({{ number_format($pengumuman->ukuran_lampiran_byte / 1024, 1) }} KB)
                                @endif
                            </p>
                        </div>
                        <a href="{{ route('pengumuman.lampiran', $pengumuman->id) }}" class="btn-primary inline-flex h-9 items-center px-4 text-xs font-semibold no-underline">
                            Unduh Lampiran
                        </a>
                    </div>
                @endif
            </div>
        </article>

        {{-- Statistik Status Baca (Read Receipt) --}}
        @if ($bisaLihatReadReceipt)
            <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                    <div>
                        <h2 class="text-base font-bold text-[var(--ink)]">Statistik Status Baca (Read Receipt)</h2>
                        <p class="text-xs text-[var(--ink-muted)]">Daftar anggota yang telah membuka pengumuman ini.</p>
                    </div>
                    <span class="font-mono-num rounded-xl bg-[#0082FF]/10 px-3 py-1.5 text-xs font-bold text-[#0060BF]">
                        {{ $daftarPembaca->count() }} / {{ $totalTargetAnggota }} telah membaca
                    </span>
                </div>

                @if ($daftarPembaca->isEmpty())
                    <p class="py-6 text-center text-xs text-[var(--ink-muted)]">Belum ada anggota yang tercatat membaca pengumuman ini.</p>
                @else
                    <div class="mt-4 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($daftarPembaca as $baca)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-[var(--line)]/70 bg-[var(--bg)]/60 px-3.5 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-[var(--ink)]">{{ $baca->user?->name ?? '-' }}</p>
                                    <p class="truncate text-[11px] text-[var(--ink-muted)]">{{ $baca->user?->labelJabatan() }}</p>
                                </div>
                                <span class="font-mono-num shrink-0 text-[11px] text-[var(--ink-muted)]">
                                    {{ $baca->dibaca_pada?->format('d/m H:i') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Riwayat Audit Log (Khusus Pimpinan: Superadmin, Ketua Biro, BPH) --}}
        @if ($auditLogs->isNotEmpty())
            <section class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-sm">
                <h2 class="border-b border-[var(--line)] pb-3 text-base font-bold text-[var(--ink)]">Riwayat Audit Aktivitas</h2>
                <div class="mt-3 divide-y divide-[var(--line)] text-xs">
                    @foreach ($auditLogs as $log)
                        <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <div>
                                <p class="font-semibold text-[var(--ink)]">{{ $log->ringkasan }}</p>
                                <p class="text-[11px] text-[var(--ink-muted)]">
                                    Pelaku: {{ $log->nama_pelaku_snapshot }} ({{ $log->peran_pelaku_snapshot }})
                                </p>
                            </div>
                            <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                {{ $log->dibuat_pada?->format('d M Y H:i:s') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- Modal Sunting Pengumuman --}}
    @if ($bisaSunting)
        <div
            id="modal-edit-pengumuman"
            role="dialog"
            aria-modal="true"
            class="modal-overlay fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/45 p-4 backdrop-blur-xs"
        >
            <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
                <div class="flex items-center justify-between border-b border-[var(--line)] px-6 py-4">
                    <h3 class="text-base font-bold text-[var(--ink)]">Sunting Pengumuman</h3>
                    <button type="button" data-modal-close aria-label="Tutup" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('pengumuman.update', $pengumuman) }}" enctype="multipart/form-data" class="max-h-[80dvh] space-y-4 overflow-y-auto p-6">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="cakupan_edit" class="field-label">Cakupan Target</label>
                            <select id="cakupan_edit" name="cakupan" required class="field-input text-xs">
                                @foreach ($opsiCakupan as $cakupanItem)
                                    <option value="{{ $cakupanItem }}" @selected($pengumuman->cakupan === $cakupanItem)>
                                        @if ($cakupanItem === 'umum') Umum (Publik) @elseif ($cakupanItem === 'internal') Internal Biro @else Khusus Divisi @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="wrap-divisi-edit">
                            <label for="divisi_id_edit" class="field-label">Divisi Target</label>
                            <select id="divisi_id_edit" name="divisi_id" class="field-input text-xs">
                                @foreach ($opsiDivisi as $divisiOpsi)
                                    <option value="{{ $divisiOpsi->id }}" @selected($pengumuman->divisi_id === $divisiOpsi->id)>
                                        Divisi {{ $divisiOpsi->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="judul_edit" class="field-label">Judul Pengumuman</label>
                        <input id="judul_edit" name="judul" type="text" required maxlength="200" value="{{ $pengumuman->judul }}" class="field-input">
                    </div>

                    <div>
                        <label for="isi_edit" class="field-label">Isi Pengumuman</label>
                        <textarea id="isi_edit" name="isi" rows="5" required class="field-textarea">{{ $pengumuman->isi }}</textarea>
                    </div>

                    <div>
                        <label for="gambar_edit" class="field-label">Gambar Sampul (Opsional — JPG, PNG, WEBP maks. 4 MB)</label>
                        <input id="gambar_edit" name="gambar" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full text-xs text-[var(--ink-muted)] file:mr-3 file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0060BF]">
                        @if ($pengumuman->gambar)
                            <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-rose-700">
                                <input type="checkbox" name="hapus_gambar" value="1" class="h-3.5 w-3.5 accent-rose-600">
                                <span>Hapus gambar sampul saat ini</span>
                            </label>
                        @endif
                    </div>

                    <div>
                        <label for="lampiran_edit" class="field-label">Ganti Lampiran (Opsional)</label>
                        <input id="lampiran_edit" name="lampiran" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="mt-1.5 block w-full text-xs text-[var(--ink-muted)]">
                        @if ($pengumuman->path_lampiran)
                            <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs text-rose-700">
                                <input type="checkbox" name="hapus_lampiran" value="1" class="h-3.5 w-3.5 accent-rose-600">
                                <span>Hapus lampiran saat ini ({{ $pengumuman->nama_lampiran_asli }})</span>
                            </label>
                        @endif
                    </div>

                    @if ($bisaTerbitkanAtauArsip)
                        <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--ink-muted)]">
                            <input type="checkbox" name="disematkan" value="1" @checked($pengumuman->disematkan) class="h-4 w-4 accent-[#FF6600]">
                            <span>Sematkan di urutan teratas</span>
                        </label>
                    @endif

                    <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                        <button type="button" data-modal-close class="h-10 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                            Batal
                        </button>
                        <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const cakupanEdit = document.getElementById('cakupan_edit');
                const wrapDivisiEdit = document.getElementById('wrap-divisi-edit');

                function syncEditDivisi() {
                    if (cakupanEdit && wrapDivisiEdit) {
                        wrapDivisiEdit.classList.toggle('hidden', cakupanEdit.value !== 'divisi');
                    }
                }

                cakupanEdit?.addEventListener('change', syncEditDivisi);
                syncEditDivisi();

                document.querySelectorAll('[data-modal-target]').forEach(function (trigger) {
                    trigger.addEventListener('click', function () {
                        const modal = document.getElementById(trigger.getAttribute('data-modal-target') || '');
                        if (modal) {
                            modal.classList.remove('hidden');
                            modal.classList.add('flex');
                        }
                    });
                });

                document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const modal = btn.closest('.modal-overlay');
                        if (modal) {
                            modal.classList.add('hidden');
                            modal.classList.remove('flex');
                        }
                    });
                });
            });
        </script>
    @endif
@endsection
