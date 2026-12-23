@extends('layouts.app')

@section('title', 'Pengumuman & Arsip Publikasi')

@section('content')
    <div class="space-y-6">
        {{-- Header --}}
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_12px_32px_-20px_rgba(0,130,255,0.22)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="p-5 sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">
                                Pusat Publikasi &amp; Arsip
                            </span>
                            <span class="text-[var(--line)]">&bull;</span>
                            @if ($adalahPimpinan)
                                <span class="text-xs font-semibold text-[#0060BF]">Akses Penuh Lintas Divisi</span>
                            @elseif ($adalahAnggotaPublika)
                                <span class="text-xs font-semibold text-[#C2410C]">Divisi Publika (Model Berjenjang: Buat Draft)</span>
                            @elseif ($adalahPersonelPublika)
                                <span class="text-xs font-semibold text-[#0060BF]">Ketua Publika (Kelola Umum, Internal &amp; Publika)</span>
                            @elseif ($user->peran === \App\Enums\Peran::KetuaDivisi)
                                <span class="text-xs font-semibold text-[#C2410C]">Kelola Khusus Divisi {{ $user->divisi?->nama }}</span>
                            @else
                                <span class="text-xs font-semibold text-[var(--ink-muted)]">Mode Baca &amp; Unduh Lampiran</span>
                            @endif
                        </div>

                        <h1 class="mt-1 text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                            Pengumuman &amp; Arsip Publikasi
                        </h1>
                        <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                            Menampilkan rilis Umum, Internal Biro, dan pengumuman divisi sesuai hak akses Anda.
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <a
                            href="{{ route('pengumuman.publik.index') }}"
                            target="_blank"
                            class="inline-flex h-10 items-center rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3.5 text-xs font-semibold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]"
                        >
                            Portal Publik
                        </a>

                        @if ($bisaBuat)
                            <button
                                type="button"
                                data-modal-target="modal-buat-pengumuman"
                                class="btn-primary inline-flex h-10 cursor-pointer items-center gap-2 px-4 text-xs font-semibold shadow-sm"
                            >
                                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                                </svg>
                                <span>{{ $adalahAnggotaPublika ? 'Buat Draft' : 'Buat Pengumuman' }}</span>
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Tab & Filter --}}
                <div class="mt-5 flex flex-col justify-between gap-3 border-t border-[var(--line)] pt-4 lg:flex-row lg:items-center">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <a
                            href="{{ route('pengumuman.index', ['tab' => 'terbit', 'cakupan' => $filterCakupan, 'cari' => $cari]) }}"
                            @class([
                                'rounded-xl px-3.5 py-2 text-xs font-semibold no-underline transition-colors',
                                'bg-[#0082FF] text-white' => $tab === 'terbit',
                                'bg-[var(--bg)] text-[var(--ink-muted)] hover:text-[var(--ink)]' => $tab !== 'terbit',
                            ])
                        >
                            Aktif (Terbit)
                        </a>
                        <a
                            href="{{ route('pengumuman.index', ['tab' => 'draft', 'cakupan' => $filterCakupan, 'cari' => $cari]) }}"
                            @class([
                                'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold no-underline transition-colors',
                                'bg-[#0082FF] text-white' => $tab === 'draft',
                                'bg-[var(--bg)] text-[var(--ink-muted)] hover:text-[var(--ink)]' => $tab !== 'draft',
                            ])
                        >
                            <span>Draft &amp; Terjadwal</span>
                            @if ($jumlahDraftTerjadwal > 0)
                                <span class="font-mono-num rounded-full bg-[#FF6600] px-1.5 py-0.5 text-[10px] font-bold text-white">
                                    {{ $jumlahDraftTerjadwal }}
                                </span>
                            @endif
                        </a>
                        <a
                            href="{{ route('pengumuman.index', ['tab' => 'arsip', 'cakupan' => $filterCakupan, 'cari' => $cari]) }}"
                            @class([
                                'rounded-xl px-3.5 py-2 text-xs font-semibold no-underline transition-colors',
                                'bg-[#0082FF] text-white' => $tab === 'arsip',
                                'bg-[var(--bg)] text-[var(--ink-muted)] hover:text-[var(--ink)]' => $tab !== 'arsip',
                            ])
                        >
                            Arsip Publikasi
                        </a>
                        @if ($isSuperadmin)
                            <a
                                href="{{ route('pengumuman.index', ['tab' => 'sampah', 'cakupan' => $filterCakupan, 'cari' => $cari]) }}"
                                @class([
                                    'inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold no-underline transition-colors',
                                    'bg-rose-600 text-white' => $tab === 'sampah',
                                    'bg-[var(--bg)] text-[var(--ink-muted)] hover:text-[var(--ink)]' => $tab !== 'sampah',
                                ])
                            >
                                <span>Terhapus ({{ $jumlahSampah }})</span>
                            </a>
                        @endif
                    </div>

                    <form method="GET" action="{{ route('pengumuman.index') }}" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <select name="cakupan" aria-label="Filter cakupan" class="h-9 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs">
                            <option value="">Semua Cakupan</option>
                            <option value="umum" @selected($filterCakupan === 'umum')>Umum (Publik)</option>
                            <option value="internal" @selected($filterCakupan === 'internal')>Internal Biro</option>
                            <option value="divisi" @selected($filterCakupan === 'divisi')>Khusus Divisi</option>
                        </select>
                        <input
                            type="text"
                            name="cari"
                            value="{{ $cari }}"
                            placeholder="Cari judul / isi..."
                            aria-label="Cari pengumuman"
                            class="h-9 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs focus:border-[#0082FF] focus:bg-white focus:outline-none"
                        >
                        <button type="submit" class="h-9 cursor-pointer rounded-xl bg-[#0082FF] px-3.5 text-xs font-semibold text-white hover:bg-[#006AD1]">
                            Filter
                        </button>
                    </form>
                </div>
            </div>
        </section>

        {{-- Daftar Kartu Pengumuman --}}
        @if ($daftarPengumuman->isEmpty())
            <section class="rounded-2xl border border-dashed border-[var(--line)] bg-white p-10 text-center text-sm text-[var(--ink-muted)]">
                Belum ada pengumuman pada tab ini.
            </section>
        @else
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($daftarPengumuman as $item)
                    @php
                        $sudahDibaca = in_array($item->id, $sudahDibacaIds, true);
                    @endphp
                    <article class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($item->disematkan)
                                    <span class="rounded-full bg-[#FF6600]/15 px-2.5 py-0.5 text-[10px] font-bold text-[#C2410C]">
                                        Disematkan
                                    </span>
                                @endif
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-bold',
                                    'bg-[#0082FF]/10 text-[#0060BF]' => $item->cakupan === 'umum',
                                    'bg-[var(--navy)]/10 text-[var(--navy)]' => $item->cakupan === 'internal',
                                    'bg-[#FF6600]/12 text-[#C2410C]' => $item->cakupan === 'divisi',
                                ])>
                                    {{ $item->labelCakupan() }}
                                </span>
                                <span @class([
                                    'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $item->status === 'terbit',
                                    'bg-amber-100 text-amber-800' => $item->status === 'terjadwal',
                                    'bg-slate-100 text-slate-700' => in_array($item->status, ['draft', 'arsip'], true),
                                ])>
                                    {{ $item->labelStatus() }}
                                </span>
                            </div>

                            <h2 class="mt-3 line-clamp-2 text-base font-bold text-[var(--ink)]">{{ $item->judul }}</h2>
                            <p class="mt-1.5 line-clamp-3 text-xs leading-relaxed text-[var(--ink-muted)]">{{ $item->isi }}</p>
                        </div>

                        <div class="mt-4 space-y-2.5 border-t border-[var(--line)] pt-3">
                            <div class="flex items-center justify-between gap-2 text-[11px] text-[var(--ink-muted)]">
                                <span class="truncate">Oleh {{ $item->nama_pembuat_snapshot }}</span>
                                <span class="font-mono-num shrink-0">
                                    {{ ($item->dipublikasikan_pada ?? $item->dijadwalkan_pada ?? $item->created_at)?->format('d M Y') }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                @if ($item->status === 'terbit' && in_array($item->cakupan, ['internal', 'divisi'], true))
                                    <span @class([
                                        'text-[11px] font-semibold',
                                        'text-emerald-700' => $sudahDibaca,
                                        'text-[#C2410C]' => ! $sudahDibaca,
                                    ])>
                                        {{ $sudahDibaca ? 'Sudah dibaca' : 'Belum dibaca' }}
                                    </span>
                                @elseif ($item->path_lampiran)
                                    <span class="text-[11px] font-semibold text-[#0060BF]">Ada Lampiran</span>
                                @else
                                    <span></span>
                                @endif

                                <a
                                    href="{{ route('pengumuman.show', $item->id) }}"
                                    class="inline-flex h-8 items-center rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-semibold text-[#0060BF] no-underline hover:border-[#0082FF] hover:bg-[#0082FF]/10"
                                >
                                    Detail &rarr;
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>

    {{-- Modal Pop-Up Buat Pengumuman --}}
    @if ($bisaBuat)
        <div
            id="modal-buat-pengumuman"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-title-buat"
            @class([
                'modal-overlay fixed inset-0 z-50 items-center justify-center bg-slate-900/45 p-4 backdrop-blur-xs',
                'flex' => $errors->hasAny(['judul', 'isi', 'cakupan', 'divisi_id', 'aksi_simpan', 'dijadwalkan_pada', 'gambar', 'lampiran', 'disematkan']),
                'hidden' => ! $errors->hasAny(['judul', 'isi', 'cakupan', 'divisi_id', 'aksi_simpan', 'dijadwalkan_pada', 'gambar', 'lampiran', 'disematkan']),
            ])
        >
            <div class="w-full max-w-xl overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
                <div class="flex items-center justify-between border-b border-[var(--line)] px-6 py-4">
                    <div>
                        <h3 id="modal-title-buat" class="text-base font-bold text-[var(--ink)]">
                            {{ $adalahAnggotaPublika ? 'Buat Draft Pengumuman' : 'Buat Pengumuman Baru' }}
                        </h3>
                        <p class="text-xs text-[var(--ink-muted)]">
                            {{ $adalahPersonelPublika ? 'Divisi Publika hanya dapat menargetkan Umum, Internal Biro, atau Divisi Publika.' : 'Pilih cakupan dan lengkapi isi pengumuman.' }}
                        </p>
                    </div>
                    <button type="button" data-modal-close aria-label="Tutup" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]">
                        <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('pengumuman.store') }}" enctype="multipart/form-data" class="max-h-[80dvh] space-y-4 overflow-y-auto p-6">
                    @csrf

                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div>
                            <label for="cakupan_baru" class="field-label">Cakupan Target</label>
                            <select id="cakupan_baru" name="cakupan" required class="field-input text-xs">
                                @foreach ($opsiCakupan as $cakupanItem)
                                    <option value="{{ $cakupanItem }}" @selected(old('cakupan', $opsiCakupan[0] ?? 'divisi') === $cakupanItem)>
                                        @if ($cakupanItem === 'umum') Umum (Publik) @elseif ($cakupanItem === 'internal') Internal Biro @else Khusus Divisi @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div id="wrap-divisi-baru">
                            <label for="divisi_id_baru" class="field-label">Divisi Target</label>
                            <select id="divisi_id_baru" name="divisi_id" class="field-input text-xs">
                                @foreach ($opsiDivisi as $divisiOpsi)
                                    <option value="{{ $divisiOpsi->id }}" @selected((int) old('divisi_id', $user->divisi_id) === $divisiOpsi->id)>
                                        Divisi {{ $divisiOpsi->nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="judul_baru" class="field-label">Judul Pengumuman</label>
                        <input id="judul_baru" name="judul" type="text" required maxlength="200" value="{{ old('judul') }}" class="field-input">
                    </div>

                    <div>
                        <label for="isi_baru" class="field-label">Isi Pengumuman</label>
                        <textarea id="isi_baru" name="isi" rows="5" required class="field-textarea">{{ old('isi') }}</textarea>
                    </div>

                    <div>
                        <label for="gambar_baru" class="field-label">Gambar Sampul Pengumuman (Opsional — JPG, PNG, WEBP maks. 4 MB)</label>
                        <input id="gambar_baru" name="gambar" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1.5 block w-full text-xs text-[var(--ink-muted)] file:mr-3 file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0060BF]">
                    </div>

                    <div>
                        <label for="lampiran_baru" class="field-label">Lampiran Berkas (Opsional, Maks 10 MB)</label>
                        <input id="lampiran_baru" name="lampiran" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="mt-1.5 block w-full text-xs text-[var(--ink-muted)] file:mr-3 file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-[#0060BF]">
                    </div>

                    @if ($bisaTerbitkanLangsung)
                        <div class="grid gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="aksi_simpan_baru" class="field-label">Status Publikasi</label>
                                <select id="aksi_simpan_baru" name="aksi_simpan" class="field-input text-xs">
                                    <option value="terbit" @selected(old('aksi_simpan', 'terbit') === 'terbit')>Terbitkan Sekarang</option>
                                    <option value="terjadwal" @selected(old('aksi_simpan') === 'terjadwal')>Jadwalkan (Scheduled)</option>
                                    <option value="draft" @selected(old('aksi_simpan') === 'draft')>Simpan sebagai Draft</option>
                                </select>
                            </div>
                            <div id="wrap-jadwal-baru" class="hidden">
                                <label for="dijadwalkan_pada_baru" class="field-label">Waktu Tayang</label>
                                <input id="dijadwalkan_pada_baru" name="dijadwalkan_pada" type="datetime-local" value="{{ old('dijadwalkan_pada') }}" class="field-input font-mono-num text-xs">
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--ink-muted)]">
                            <input type="checkbox" name="disematkan" value="1" @checked(old('disematkan')) class="h-4 w-4 accent-[#FF6600]">
                            <span>Sematkan (Pin) di urutan teratas (maksimal 3 aktif)</span>
                        </label>
                    @else
                        <input type="hidden" name="aksi_simpan" value="draft">
                        <div class="rounded-xl border border-[#FF6600]/30 bg-[#FFF7F0] px-3.5 py-2.5 text-xs text-[#C2410C]">
                            Sebagai Anggota Divisi Publika, pengumuman disimpan sebagai <strong>Draft</strong> untuk ditinjau dan diterbitkan oleh Ketua Divisi Publika, BPH, atau Ketua Biro.
                        </div>
                    @endif

                    <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                        <button type="button" data-modal-close class="h-10 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                            Batal
                        </button>
                        <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                            {{ $bisaTerbitkanLangsung ? 'Simpan Pengumuman' : 'Simpan Draft' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cakupanSelect = document.getElementById('cakupan_baru');
            const wrapDivisi = document.getElementById('wrap-divisi-baru');
            const aksiSelect = document.getElementById('aksi_simpan_baru');
            const wrapJadwal = document.getElementById('wrap-jadwal-baru');

            function syncFormFields() {
                if (cakupanSelect && wrapDivisi) {
                    wrapDivisi.classList.toggle('hidden', cakupanSelect.value !== 'divisi');
                }
                if (aksiSelect && wrapJadwal) {
                    wrapJadwal.classList.toggle('hidden', aksiSelect.value !== 'terjadwal');
                }
            }

            cakupanSelect?.addEventListener('change', syncFormFields);
            aksiSelect?.addEventListener('change', syncFormFields);
            syncFormFields();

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

            document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
                overlay.addEventListener('click', function (event) {
                    if (event.target === overlay) {
                        overlay.classList.add('hidden');
                        overlay.classList.remove('flex');
                    }
                });
            });
        });
    </script>
@endsection
