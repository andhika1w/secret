@extends('layouts.app')

@section('title', 'Proker & LPJ Berjenjang')

@section('content')
    <div
        x-data="{ bukaFormBaru: @js($errors->any()) }"
        @keydown.escape.window="bukaFormBaru = false"
        class="space-y-6"
    >
        {{-- Header --}}
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm">
            <div class="h-1.5 bg-gradient-to-r from-[#0082FF] to-[#FF6600]"></div>
            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent-text)]">
                        Proker 4 Tahap &amp; LPJ Ringkas 2 Tahap
                    </p>
                    <h1 class="mt-1 text-xl font-extrabold tracking-tight text-[var(--ink)]">
                        Proker &amp; LPJ Berjenjang
                    </h1>
                    <p class="mt-1 text-xs text-[var(--ink-muted)]">
                        Pengajuan Proker (BHP → Ketua → Pembimbing → Kaprodi) dan LPJ ringkas (BHP → Ketua Final). Pengajuan ulang pasca revisi langsung menuju peninjau peminta revisi.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                    @if ($user->peran->bisaEksporLaporan())
                        <a
                            href="{{ route('proker.ekspor', request()->query()) }}"
                            class="inline-flex h-10 shrink-0 items-center gap-2 whitespace-nowrap rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-bold text-[var(--ink)] no-underline transition-colors hover:bg-[var(--surface-muted)]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z" />
                                <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                            </svg>
                            <span>Ekspor Excel</span>
                        </a>
                    @endif

                    @if ($bisaBuatProker)
                        <button
                            type="button"
                            @click="bukaFormBaru = true"
                            class="btn-primary inline-flex h-10 shrink-0 cursor-pointer items-center gap-2 whitespace-nowrap px-4 text-xs font-semibold shadow-sm"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                            </svg>
                            <span>Ajukan Proker Baru</span>
                        </button>
                    @endif
                </div>
            </div>
        </section>

        {{-- Ringkasan Statistik --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <div class="rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold text-[var(--ink-muted)]">Total Proker</p>
                <p class="font-mono-num mt-1 text-2xl font-extrabold text-[var(--ink)]">
                    {{ $ringkasan['total'] }}
                </p>
            </div>

            @if ($statusGiliranProker !== null || $statusGiliranLpj !== null)
                <a
                    href="{{ route('proker.index', $hanyaGiliranSaya ? [] : ['giliran_saya' => 1]) }}"
                    @class([
                        'rounded-2xl border p-4 shadow-sm no-underline transition-colors',
                        'border-[#FF6600] bg-orange-50/70' => $hanyaGiliranSaya,
                        'border-[var(--line)] bg-white hover:border-[#FF6600]/60' => ! $hanyaGiliranSaya,
                    ])
                >
                    <p class="text-[11px] font-semibold text-orange-700">Menunggu Giliran Saya</p>
                    <div class="mt-1 flex items-baseline justify-between gap-2">
                        <p class="font-mono-num text-2xl font-extrabold text-orange-700">
                            {{ $ringkasan['giliran_saya'] }}
                        </p>
                        <span class="text-[10px] font-bold text-[var(--ink-muted)]">
                            {{ $hanyaGiliranSaya ? 'Tampilkan semua' : 'Klik filter →' }}
                        </span>
                    </div>
                </a>
            @else
                <div class="rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold text-[var(--ink-muted)]">Cakupan Akses</p>
                    <p class="mt-1.5 text-sm font-bold text-[#0082FF]">
                        {{ $user->divisi?->nama ?? $user->labelJabatan() }}
                    </p>
                </div>
            @endif

            <div class="rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold text-emerald-700">Disetujui Final (Kaprodi)</p>
                <p class="font-mono-num mt-1 text-2xl font-extrabold text-emerald-600">
                    {{ $ringkasan['disetujui'] }}
                </p>
            </div>

            <div class="rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm">
                <p class="text-[11px] font-semibold text-orange-700">Perlu Revisi</p>
                <p class="font-mono-num mt-1 text-2xl font-extrabold text-[#FF6600]">
                    {{ $ringkasan['revisi'] }}
                </p>
            </div>
        </section>

        {{-- Modal Pop-Up Buat Proker Baru (khusus Ketua Divisi) --}}
        @if ($bisaBuatProker)
            <div
                x-show="bukaFormBaru"
                x-cloak
                x-transition.opacity
                @click.self="bukaFormBaru = false"
                role="dialog"
                aria-modal="true"
                aria-labelledby="judul-modal-proker-baru"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/55 p-4 backdrop-blur-xs"
            >
                <div class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-[var(--line)] bg-white shadow-2xl">
                    <div class="h-1.5 bg-gradient-to-r from-[#0082FF] to-[#FF6600]"></div>

                    <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] bg-[#0082FF]/[0.04] px-5 py-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent-text)]">
                                Pengajuan Program Kerja
                            </p>
                            <h2 id="judul-modal-proker-baru" class="mt-0.5 text-base font-bold text-[var(--ink)]">
                                Form Proker Baru — {{ $user->divisi?->nama }}
                            </h2>
                            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                                Simpan sebagai draf terlebih dahulu atau langsung ajukan ke tahap Verifikasi BHP.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="bukaFormBaru = false"
                            aria-label="Tutup pop-up pengajuan proker"
                            class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                        >
                            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                            </svg>
                        </button>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('proker.store') }}"
                        enctype="multipart/form-data"
                        class="grid grid-cols-1 gap-4 p-5 md:grid-cols-2"
                    >
                        @csrf

                        <div class="md:col-span-2">
                            <label class="field-label" for="judul">Judul Program Kerja</label>
                            <input
                                id="judul"
                                name="judul"
                                type="text"
                                required
                                maxlength="200"
                                value="{{ old('judul') }}"
                                placeholder="Contoh: Workshop Pengembangan Web Modern & Cloud"
                                class="field-input mt-1"
                            >
                            @error('judul')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="field-label" for="periode">Periode Kepengurusan</label>
                            <input
                                id="periode"
                                name="periode"
                                type="text"
                                required
                                maxlength="20"
                                value="{{ old('periode', $user->periode_aktif ?: '2026/2027') }}"
                                placeholder="2026/2027"
                                class="field-input mt-1"
                            >
                            @error('periode')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="field-label" for="anggaran_rencana">Rencana Anggaran (Rp)</label>
                            <input
                                id="anggaran_rencana"
                                name="anggaran_rencana"
                                type="number"
                                min="0"
                                step="1000"
                                required
                                value="{{ old('anggaran_rencana', 0) }}"
                                class="field-input font-mono-num mt-1"
                            >
                            @error('anggaran_rencana')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="field-label" for="tanggal_mulai">Tanggal Mulai</label>
                            <input
                                id="tanggal_mulai"
                                name="tanggal_mulai"
                                type="date"
                                required
                                value="{{ old('tanggal_mulai') }}"
                                class="field-input mt-1"
                            >
                            @error('tanggal_mulai')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="field-label" for="tanggal_selesai">Tanggal Selesai</label>
                            <input
                                id="tanggal_selesai"
                                name="tanggal_selesai"
                                type="date"
                                required
                                value="{{ old('tanggal_selesai') }}"
                                class="field-input mt-1"
                            >
                            @error('tanggal_selesai')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="field-label" for="deskripsi">Deskripsi &amp; Sasaran Kegiatan</label>
                            <textarea
                                id="deskripsi"
                                name="deskripsi"
                                rows="4"
                                required
                                maxlength="4000"
                                placeholder="Jelaskan latar belakang, tujuan, target peserta, dan indikator keberhasilan program kerja..."
                                class="field-textarea mt-1"
                            >{{ old('deskripsi') }}</textarea>
                            @error('deskripsi')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-2">
                            @include('proker.partials.input-proposal', [
                                'idInput' => 'berkas_proposal',
                                'judulLabel' => 'Unggah Berkas Proposal',
                                'keteranganLabel' => '(Opsional — maksimal 3 berkas)',
                            ])
                        </div>

                        <div class="flex flex-col gap-3 border-t border-[var(--line)] pt-4 sm:flex-row sm:items-center sm:justify-between md:col-span-2">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-[var(--ink)]">
                                <input
                                    type="checkbox"
                                    name="langsung_ajukan"
                                    value="1"
                                    @checked(old('langsung_ajukan'))
                                    class="h-4 w-4 rounded accent-[#0082FF]"
                                >
                                <span>Langsung ajukan ke tahap Verifikasi BHP setelah disimpan</span>
                            </label>

                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    @click="bukaFormBaru = false"
                                    class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-bold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]"
                                >
                                    Batal
                                </button>
                                <button type="submit" class="btn-primary inline-flex h-10 cursor-pointer items-center px-4 text-xs font-semibold shadow-sm">
                                    Simpan Program Kerja
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Filter Bar --}}
        <section class="rounded-2xl border border-[var(--line)] bg-white p-4 shadow-sm">
            <form method="GET" action="{{ route('proker.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                @if ($hanyaGiliranSaya)
                    <input type="hidden" name="giliran_saya" value="1">
                @endif

                <div class="lg:col-span-2">
                    <label class="field-label" for="cari">Cari Proker</label>
                    <input
                        id="cari"
                        name="cari"
                        type="text"
                        value="{{ $cari }}"
                        placeholder="Judul, deskripsi, atau pengusul..."
                        class="field-input mt-1"
                    >
                </div>

                @if ($daftarDivisi->isNotEmpty())
                    <div>
                        <label class="field-label" for="divisi_id">Divisi</label>
                        <select id="divisi_id" name="divisi_id" class="field-input mt-1">
                            <option value="">Semua Divisi</option>
                            @foreach ($daftarDivisi as $divisi)
                                <option value="{{ $divisi->id }}" @selected((string) $divisi->id === $filterDivisi)>
                                    {{ $divisi->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label class="field-label" for="status">Status Proker</label>
                    <select id="status" name="status" class="field-input mt-1">
                        <option value="">Semua Status</option>
                        @foreach (\App\Models\Proker::STATUS_LABELS as $kode => $label)
                            <option value="{{ $kode }}" @selected($kode === $filterStatus)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="field-label" for="periode_filter">Periode</label>
                    <select id="periode_filter" name="periode" class="field-input mt-1">
                        <option value="">Semua Periode</option>
                        @foreach ($daftarPeriode as $p)
                            <option value="{{ $p }}" @selected($p === $filterPeriode)>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="submit" class="btn-primary inline-flex h-10 cursor-pointer items-center px-4 text-xs font-semibold shadow-sm">
                        Terapkan Filter
                    </button>
                    @if ($cari !== '' || $filterDivisi !== '' || $filterStatus !== '' || $filterPeriode !== '' || $hanyaGiliranSaya)
                        <a
                            href="{{ route('proker.index') }}"
                            class="inline-flex h-10 items-center rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-bold text-[var(--ink-muted)] no-underline hover:bg-[var(--surface-muted)]"
                        >
                            Reset Filter
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Daftar Proker --}}
        <section class="space-y-3">
            @forelse ($daftarProker as $proker)
                @php
                    $giliranProker = $statusGiliranProker !== null && $proker->status === $statusGiliranProker;
                    $giliranLpj = $statusGiliranLpj !== null && $proker->lpj?->status === $statusGiliranLpj;
                @endphp

                <article class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm transition-colors hover:border-[#0082FF]/45">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0 flex-1 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full border border-[#0082FF]/25 bg-[#0082FF]/10 px-2.5 py-0.5 text-[11px] font-bold text-[#0082FF]">
                                    {{ $proker->divisi?->nama ?? 'Divisi' }}
                                </span>
                                <span class="font-mono-num inline-flex items-center rounded-full border border-[var(--line)] bg-[var(--surface-muted)] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--ink-muted)]">
                                    {{ $proker->periode }}
                                </span>
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $proker->kelasBadgeStatus() }}">
                                    Proker: {{ $proker->labelStatus() }}
                                </span>

                                @if ($proker->lpj && $proker->lpj->bisaDilihatOleh($user, $proker))
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $proker->lpj->kelasBadgeStatus() }}">
                                        LPJ: {{ $proker->lpj->labelStatus() }}
                                    </span>
                                @elseif ($proker->lpj)
                                    <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                                        LPJ Dalam Proses
                                    </span>
                                @elseif ($proker->sudahFinal())
                                    <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                                        LPJ Terbuka
                                    </span>
                                @endif

                                @if ($giliranProker || $giliranLpj)
                                    <span class="inline-flex items-center rounded-full bg-[#FF6600] px-2.5 py-0.5 text-[11px] font-bold text-white">
                                        Giliran Anda ({{ $giliranProker ? 'Proker' : 'LPJ' }})
                                    </span>
                                @endif
                            </div>

                            <h2 class="text-base font-bold text-[var(--ink)]">
                                <a href="{{ route('proker.show', $proker) }}" class="no-underline hover:text-[#0082FF]">
                                    {{ $proker->judul }}
                                </a>
                            </h2>

                            <p class="line-clamp-2 text-xs leading-relaxed text-[var(--ink-muted)]">
                                {{ $proker->deskripsi }}
                            </p>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-[var(--ink-muted)]">
                                <span>
                                    Pengusul: <strong class="text-[var(--ink)]">{{ $proker->nama_pembuat_snapshot }}</strong>
                                </span>
                                <span class="font-mono-num">
                                    Jadwal: <strong class="text-[var(--ink)]">{{ $proker->tanggal_mulai?->format('d M Y') }} – {{ $proker->tanggal_selesai?->format('d M Y') }}</strong>
                                </span>
                                <span class="font-mono-num">
                                    Anggaran: <strong class="text-[var(--ink)]">Rp {{ number_format((int) $proker->anggaran_rencana, 0, ',', '.') }}</strong>
                                </span>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <a
                                href="{{ route('proker.show', $proker) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#0082FF] px-4 py-2.5 text-xs font-bold text-white no-underline shadow-sm transition-colors hover:bg-blue-600"
                            >
                                <span>Detail &amp; Linimasa</span>
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-[var(--line)] bg-white p-10 text-center">
                    <p class="text-sm font-bold text-[var(--ink)]">Belum ada program kerja yang sesuai filter.</p>
                    <p class="mt-1 text-xs text-[var(--ink-muted)]">
                        @if ($bisaBuatProker)
                            Klik tombol <strong>Ajukan Proker Baru</strong> di atas untuk membuat draf program kerja divisi Anda.
                        @else
                            Program kerja yang telah diajukan atau disetujui akan muncul di halaman ini.
                        @endif
                    </p>
                </div>
            @endforelse
        </section>
    </div>
@endsection
