@extends('layouts.app')

@section('title', 'Detail Proker: '.$proker->judul)

@section('content')
    <div
        x-data="{ bukaEditProker: false, bukaEditLpj: false }"
        class="space-y-6"
    >
        {{-- Breadcrumb / Kembali --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a
                href="{{ route('proker.index') }}"
                class="inline-flex items-center gap-1.5 text-xs font-bold text-[var(--ink-muted)] no-underline hover:text-[#0082FF]"
            >
                <span aria-hidden="true">←</span>
                <span>Kembali ke Daftar Proker &amp; LPJ</span>
            </a>

            <span class="font-mono-num text-[11px] font-semibold text-[var(--ink-muted)]">
                ID #{{ $proker->id }} • Diperbarui {{ $proker->updated_at?->translatedFormat('d M Y, H:i') }} WIB
            </span>
        </div>

        {{-- Header & Metadata Proker --}}
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm">
            <div class="h-1.5 bg-gradient-to-r from-[#0082FF] to-[#FF6600]"></div>
            <div class="space-y-5 p-5 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full border border-[#0082FF]/25 bg-[#0082FF]/10 px-2.5 py-0.5 text-[11px] font-bold text-[#0082FF]">
                                {{ $proker->divisi?->nama ?? 'Divisi' }}
                            </span>
                            <span class="font-mono-num inline-flex items-center rounded-full border border-[var(--line)] bg-[var(--surface-muted)] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--ink-muted)]">
                                Periode {{ $proker->periode }}
                            </span>
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $proker->kelasBadgeStatus() }}">
                                {{ $proker->labelStatus() }}
                            </span>
                        </div>
                        <h1 class="text-xl font-extrabold tracking-tight text-[var(--ink)]">
                            {{ $proker->judul }}
                        </h1>
                    </div>

                    @php
                        $daftarProposal = $proker->daftarProposal();
                    @endphp
                    @if ($daftarProposal !== [])
                        <div class="flex flex-wrap items-center gap-2">
                            @foreach ($daftarProposal as $idx => $itemProposal)
                                <a
                                    href="{{ route('proker.proposal', ['proker' => $proker, 'berkas' => $idx]) }}"
                                    class="inline-flex max-w-xs shrink-0 items-center gap-2 rounded-xl border border-[#0082FF]/30 bg-[#0082FF]/10 px-3.5 py-2 text-xs font-bold text-[var(--accent-text)] no-underline transition-colors hover:bg-[#0082FF] hover:text-white"
                                    title="Unduh {{ $itemProposal['nama'] }}"
                                >
                                    <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z" />
                                        <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                                    </svg>
                                    <span class="truncate">
                                        {{ count($daftarProposal) > 1 ? 'Proposal '.($idx + 1).': '.$itemProposal['nama'] : 'Unduh Proposal' }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($proker->catatan_revisi)
                    <div @class([
                        'rounded-xl border px-4 py-3 text-xs leading-relaxed',
                        'border-rose-300 bg-rose-50 text-rose-900' => $proker->status === \App\Models\Proker::STATUS_DITOLAK,
                        'border-orange-300 bg-orange-50 text-orange-900' => $proker->status !== \App\Models\Proker::STATUS_DITOLAK,
                    ])>
                        <p class="font-bold">
                            {{ $proker->status === \App\Models\Proker::STATUS_DITOLAK ? 'Alasan Penolakan Proker:' : 'Catatan Revisi Proker:' }}
                        </p>
                        <p class="mt-1 whitespace-pre-line">{{ $proker->catatan_revisi }}</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-[var(--line)] bg-[var(--surface-muted)]/50 p-3.5">
                        <p class="text-[11px] font-semibold text-[var(--ink-muted)]">Pengusul</p>
                        <p class="mt-1 text-xs font-bold text-[var(--ink)]">{{ $proker->nama_pembuat_snapshot }}</p>
                    </div>
                    <div class="rounded-xl border border-[var(--line)] bg-[var(--surface-muted)]/50 p-3.5">
                        <p class="text-[11px] font-semibold text-[var(--ink-muted)]">Jadwal Pelaksanaan</p>
                        <p class="font-mono-num mt-1 text-xs font-bold text-[var(--ink)]">
                            {{ $proker->tanggal_mulai?->translatedFormat('d M Y') }} – {{ $proker->tanggal_selesai?->translatedFormat('d M Y') }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-[var(--line)] bg-[var(--surface-muted)]/50 p-3.5">
                        <p class="text-[11px] font-semibold text-[var(--ink-muted)]">Rencana Anggaran</p>
                        <p class="font-mono-num mt-1 text-xs font-bold text-[var(--ink)]">
                            Rp {{ number_format((int) $proker->anggaran_rencana, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                        Deskripsi Program Kerja
                    </h2>
                    <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-[var(--ink)]">
                        {{ $proker->deskripsi }}
                    </p>
                </div>

                {{-- Aksi Ketua Divisi saat Draf / Perlu Revisi --}}
                @if ($bisaUbahProker)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] pt-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="bukaEditProker = !bukaEditProker"
                                class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-bold text-[var(--ink)] hover:bg-[var(--surface-muted)]"
                            >
                                <span x-text="bukaEditProker ? 'Tutup Form Ubah' : 'Ubah Data / Proposal'"></span>
                            </button>

                            <form
                                method="POST"
                                action="{{ route('proker.ajukan', $proker) }}"
                                onsubmit="return confirm('Ajukan program kerja ini ke tahap {{ $tahapTujuanProker['label'] }}?')"
                            >
                                @csrf
                                <button type="submit" class="btn-primary inline-flex h-10 cursor-pointer items-center px-4 text-xs font-semibold shadow-sm">
                                    {{ $proker->status === \App\Models\Proker::STATUS_PERLU_REVISI ? 'Ajukan Ulang ke '.$tahapTujuanProker['label'] : 'Ajukan ke '.$tahapTujuanProker['label'] }}
                                </button>
                            </form>
                        </div>

                        @if ($bisaHapusProker)
                            <form
                                method="POST"
                                action="{{ route('proker.destroy', $proker) }}"
                                onsubmit="return confirm('Hapus draf program kerja ini secara permanen?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="cursor-pointer rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100"
                                >
                                    Hapus Draf
                                </button>
                            </form>
                        @endif
                    </div>

                    <form
                        x-show="bukaEditProker"
                        x-cloak
                        method="POST"
                        action="{{ route('proker.update', $proker) }}"
                        enctype="multipart/form-data"
                        class="grid grid-cols-1 gap-4 rounded-xl border border-[#0082FF]/30 bg-[#0082FF]/[0.03] p-4 md:grid-cols-2"
                    >
                        @csrf
                        @method('PUT')

                        <div class="md:col-span-2">
                            <label class="field-label" for="edit_judul">Judul Program Kerja</label>
                            <input id="edit_judul" name="judul" type="text" required maxlength="200" value="{{ old('judul', $proker->judul) }}" class="field-input mt-1">
                        </div>

                        <div>
                            <label class="field-label" for="edit_periode">Periode</label>
                            <input id="edit_periode" name="periode" type="text" required maxlength="20" value="{{ old('periode', $proker->periode) }}" class="field-input mt-1">
                        </div>

                        <div>
                            <label class="field-label" for="edit_anggaran">Rencana Anggaran (Rp)</label>
                            <input id="edit_anggaran" name="anggaran_rencana" type="number" min="0" step="1000" required value="{{ old('anggaran_rencana', $proker->anggaran_rencana) }}" class="field-input font-mono-num mt-1">
                        </div>

                        <div>
                            <label class="field-label" for="edit_mulai">Tanggal Mulai</label>
                            <input id="edit_mulai" name="tanggal_mulai" type="date" required value="{{ old('tanggal_mulai', $proker->tanggal_mulai?->format('Y-m-d')) }}" class="field-input mt-1">
                        </div>

                        <div>
                            <label class="field-label" for="edit_selesai">Tanggal Selesai</label>
                            <input id="edit_selesai" name="tanggal_selesai" type="date" required value="{{ old('tanggal_selesai', $proker->tanggal_selesai?->format('Y-m-d')) }}" class="field-input mt-1">
                        </div>

                        <div class="md:col-span-2">
                            <label class="field-label" for="edit_deskripsi">Deskripsi</label>
                            <textarea id="edit_deskripsi" name="deskripsi" rows="4" required maxlength="4000" class="field-textarea mt-1">{{ old('deskripsi', $proker->deskripsi) }}</textarea>
                        </div>

                        <div class="md:col-span-2">
                            @include('proker.partials.input-proposal', [
                                'idInput' => 'edit_proposal',
                                'judulLabel' => 'Ganti Berkas Proposal',
                                'keteranganLabel' => '(Opsional — maks 3 berkas; biarkan kosong jika tidak mengganti)',
                            ])
                        </div>

                        <div class="flex justify-end gap-2 md:col-span-2">
                            <button type="button" @click="bukaEditProker = false" class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-bold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]">
                                Batal
                            </button>
                            <button type="submit" class="btn-primary inline-flex h-10 cursor-pointer items-center px-4 text-xs font-semibold shadow-sm">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </section>

        {{-- Panel Keputusan Proker --}}
        @if ($bisaPutuskanProker && $tahapAktifProker !== null)
            @include('proker.partials.panel-keputusan', [
                'actionUrl' => route('proker.keputusan', $proker),
                'tahapAktif' => $tahapAktifProker,
                'labelDokumen' => 'Proker',
            ])
        @endif

        {{-- Linimasa Persetujuan Proker --}}
        @include('proker.partials.linimasa', [
            'persetujuanCollection' => $proker->persetujuan,
            'statusSaatIni' => $proker->status,
            'judulLinimasa' => 'Linimasa Persetujuan Proker',
            'daftarTahap' => \App\Services\PersetujuanBerjenjangService::TAHAP_PROKER,
        ])

        {{-- Bagian LPJ (Laporan Pertanggungjawaban) --}}
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] px-5 py-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#FF6600]">
                        Laporan Pertanggungjawaban (LPJ)
                    </p>
                    <h2 class="mt-0.5 text-base font-bold text-[var(--ink)]">
                        Realisasi &amp; Persetujuan LPJ
                    </h2>
                </div>

                @if ($lpj !== null)
                    <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold {{ $lpj->kelasBadgeStatus() }}">
                        {{ $lpj->labelStatus() }}
                    </span>
                @elseif ($lpjDalamProses)
                    <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-bold text-sky-700">
                        Dalam Proses Persetujuan
                    </span>
                @elseif ($proker->sudahFinal())
                    <span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">
                        Siap Diajukan
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">
                        Terkunci
                    </span>
                @endif
            </div>

            <div class="space-y-5 p-5">
                @if (! $proker->sudahFinal())
                    <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-700">
                        <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-slate-500" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                        </svg>
                        <div>
                            <p class="font-bold text-slate-900">Pengajuan LPJ Belum Dibuka</p>
                            <p class="mt-1 leading-relaxed">
                                LPJ hanya dapat diunggah dan diajukan setelah Program Kerja mencapai status <strong>Disetujui Kaprodi (Final)</strong>. Status Proker saat ini: <strong>{{ $proker->labelStatus() }}</strong>.
                            </p>
                        </div>
                    </div>
                @elseif ($lpjDalamProses)
                    <div class="rounded-xl border border-sky-200 bg-sky-50 p-4 text-xs leading-relaxed text-sky-900">
                        <p class="font-bold">LPJ Sedang Dalam Proses Persetujuan</p>
                        <p class="mt-1">
                            Laporan pertanggungjawaban program kerja ini sudah diunggah oleh Ketua Divisi dan akan dapat dilihat setelah mendapat persetujuan final Ketua.
                        </p>
                    </div>
                @elseif ($lpj === null)
                    @if ($bisaUnggahLpj)
                        <form
                            method="POST"
                            action="{{ route('proker.lpj.store', $proker) }}"
                            enctype="multipart/form-data"
                            class="grid grid-cols-1 gap-4 md:grid-cols-2"
                        >
                            @csrf

                            <div>
                                <label class="field-label" for="realisasi_anggaran">Realisasi Anggaran (Rp)</label>
                                <input
                                    id="realisasi_anggaran"
                                    name="realisasi_anggaran"
                                    type="number"
                                    min="0"
                                    step="1000"
                                    required
                                    value="{{ old('realisasi_anggaran', $proker->anggaran_rencana) }}"
                                    class="field-input font-mono-num mt-1"
                                >
                                @error('realisasi_anggaran')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="field-label" for="berkas_lpj">Berkas LPJ (PDF/DOC/DOCX/XLS/XLSX, maks 10 MB)</label>
                                <input
                                    id="berkas_lpj"
                                    name="berkas_lpj"
                                    type="file"
                                    required
                                    accept=".pdf,.doc,.docx,.xls,.xlsx"
                                    class="field-input mt-1 h-auto py-1.5 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#FF6600]/10 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-orange-700"
                                >
                                @error('berkas_lpj')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label class="field-label" for="ringkasan">Ringkasan Pelaksanaan &amp; Evaluasi</label>
                                <textarea
                                    id="ringkasan"
                                    name="ringkasan"
                                    rows="4"
                                    required
                                    maxlength="4000"
                                    placeholder="Tuliskan ringkasan capaian, jumlah peserta, kendala, dan rekomendasi pelaksanaan..."
                                    class="field-textarea mt-1"
                                >{{ old('ringkasan') }}</textarea>
                                @error('ringkasan')
                                    <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col gap-3 border-t border-[var(--line)] pt-4 sm:flex-row sm:items-center sm:justify-between md:col-span-2">
                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-[var(--ink)]">
                                    <input
                                        type="checkbox"
                                        name="langsung_ajukan"
                                        value="1"
                                        @checked(old('langsung_ajukan', true))
                                        class="h-4 w-4 rounded accent-[#0082FF]"
                                    >
                                    <span>Langsung ajukan LPJ ke tahap Verifikasi BHP</span>
                                </label>

                                <button type="submit" class="btn-primary inline-flex h-10 cursor-pointer items-center px-4 text-xs font-semibold shadow-sm">
                                    Unggah &amp; Simpan LPJ
                                </button>
                            </div>
                        </form>
                    @else
                        <p class="text-xs text-[var(--ink-muted)]">
                            Proker sudah disetujui final oleh Kaprodi. Menunggu Ketua Divisi <strong>{{ $proker->divisi?->nama }}</strong> mengunggah LPJ.
                        </p>
                    @endif
                @else
                    {{-- Detail LPJ yang sudah ada --}}
                    @if ($lpj->catatan_revisi)
                        <div @class([
                            'rounded-xl border px-4 py-3 text-xs leading-relaxed',
                            'border-rose-300 bg-rose-50 text-rose-900' => $lpj->status === \App\Models\Lpj::STATUS_DITOLAK,
                            'border-orange-300 bg-orange-50 text-orange-900' => $lpj->status !== \App\Models\Lpj::STATUS_DITOLAK,
                        ])>
                            <p class="font-bold">
                                {{ $lpj->status === \App\Models\Lpj::STATUS_DITOLAK ? 'Alasan Penolakan LPJ:' : 'Catatan Revisi LPJ:' }}
                            </p>
                            <p class="mt-1 whitespace-pre-line">{{ $lpj->catatan_revisi }}</p>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-xl border border-[var(--line)] bg-[var(--surface-muted)]/50 p-3.5">
                            <p class="text-[11px] font-semibold text-[var(--ink-muted)]">Pengunggah LPJ</p>
                            <p class="mt-1 text-xs font-bold text-[var(--ink)]">{{ $lpj->nama_pengunggah_snapshot }}</p>
                        </div>
                        <div class="rounded-xl border border-[var(--line)] bg-[var(--surface-muted)]/50 p-3.5">
                            <p class="text-[11px] font-semibold text-[var(--ink-muted)]">Realisasi Anggaran</p>
                            <p class="font-mono-num mt-1 text-xs font-bold text-[var(--ink)]">
                                Rp {{ number_format((int) $lpj->realisasi_anggaran, 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="flex items-center justify-between rounded-xl border border-[var(--line)] bg-[var(--surface-muted)]/50 p-3.5">
                            <div>
                                <p class="text-[11px] font-semibold text-[var(--ink-muted)]">Berkas LPJ</p>
                                <p class="mt-1 text-xs font-bold text-[var(--ink)]">Tersedia (Privat)</p>
                            </div>
                            <a
                                href="{{ route('proker.lpj.berkas', $lpj) }}"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-[#0082FF] px-3 py-1.5 text-xs font-bold text-white no-underline hover:bg-blue-600"
                            >
                                Unduh
                            </a>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                            Ringkasan Pelaksanaan
                        </h3>
                        <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-[var(--ink)]">
                            {{ $lpj->ringkasan }}
                        </p>
                    </div>

                    @if ($bisaUbahLpj)
                        <div class="flex flex-wrap items-center gap-2 border-t border-[var(--line)] pt-4">
                            <button
                                type="button"
                                @click="bukaEditLpj = !bukaEditLpj"
                                class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-bold text-[var(--ink)] hover:bg-[var(--surface-muted)]"
                            >
                                <span x-text="bukaEditLpj ? 'Tutup Form Ubah LPJ' : 'Ubah Data / Berkas LPJ'"></span>
                            </button>

                            <form
                                method="POST"
                                action="{{ route('proker.lpj.ajukan', $lpj) }}"
                                onsubmit="return confirm('Ajukan LPJ ini ke tahap {{ $tahapTujuanLpj['label'] ?? 'Verifikasi BHP' }}?')"
                            >
                                @csrf
                                <button type="submit" class="btn-primary inline-flex h-10 cursor-pointer items-center px-4 text-xs font-semibold shadow-sm">
                                    {{ $lpj->status === \App\Models\Lpj::STATUS_PERLU_REVISI ? 'Ajukan Ulang LPJ ke '.($tahapTujuanLpj['label'] ?? 'Verifikasi BHP') : 'Ajukan LPJ ke Verifikasi BHP' }}
                                </button>
                            </form>
                        </div>

                        <form
                            x-show="bukaEditLpj"
                            x-cloak
                            method="POST"
                            action="{{ route('proker.lpj.update', $lpj) }}"
                            enctype="multipart/form-data"
                            class="grid grid-cols-1 gap-4 rounded-xl border border-[#FF6600]/30 bg-orange-50/40 p-4 md:grid-cols-2"
                        >
                            @csrf
                            @method('PUT')

                            <div>
                                <label class="field-label" for="edit_realisasi">Realisasi Anggaran (Rp)</label>
                                <input id="edit_realisasi" name="realisasi_anggaran" type="number" min="0" step="1000" required value="{{ old('realisasi_anggaran', $lpj->realisasi_anggaran) }}" class="field-input font-mono-num mt-1">
                            </div>

                            <div>
                                <label class="field-label" for="edit_berkas_lpj">Ganti Berkas LPJ (Opsional)</label>
                                <input
                                    id="edit_berkas_lpj"
                                    name="berkas_lpj"
                                    type="file"
                                    accept=".pdf,.doc,.docx,.xls,.xlsx"
                                    class="field-input mt-1 h-auto py-1.5 file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-[#FF6600]/10 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-orange-700"
                                >
                            </div>

                            <div class="md:col-span-2">
                                <label class="field-label" for="edit_ringkasan">Ringkasan Pelaksanaan</label>
                                <textarea id="edit_ringkasan" name="ringkasan" rows="4" required maxlength="4000" class="field-textarea mt-1">{{ old('ringkasan', $lpj->ringkasan) }}</textarea>
                            </div>

                            <div class="flex justify-end gap-2 md:col-span-2">
                                <button type="button" @click="bukaEditLpj = false" class="inline-flex h-10 cursor-pointer items-center rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-bold text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]">
                                    Batal
                                </button>
                                <button type="submit" class="btn-primary inline-flex h-10 cursor-pointer items-center px-4 text-xs font-semibold shadow-sm">
                                    Simpan Perubahan LPJ
                                </button>
                            </div>
                        </form>
                    @endif
                @endif
            </div>
        </section>

        {{-- Panel Keputusan LPJ --}}
        @if ($lpj !== null && $bisaPutuskanLpj && $tahapAktifLpj !== null)
            @include('proker.partials.panel-keputusan', [
                'actionUrl' => route('proker.lpj.keputusan', $lpj),
                'tahapAktif' => $tahapAktifLpj,
                'labelDokumen' => 'LPJ',
            ])
        @endif

        {{-- Linimasa Persetujuan LPJ --}}
        @if ($lpj !== null)
            @include('proker.partials.linimasa', [
                'persetujuanCollection' => $lpj->persetujuan,
                'statusSaatIni' => $lpj->status,
                'judulLinimasa' => 'Linimasa Persetujuan LPJ',
                'daftarTahap' => \App\Services\PersetujuanBerjenjangService::TAHAP_LPJ,
            ])
        @endif
    </div>
@endsection
