@if ($daftarArsip->isEmpty())
    <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-[var(--line)] bg-[var(--bg)]/50 px-6 py-12 text-center">
        <p class="text-sm font-bold text-[var(--ink)]">Belum ada dokumen arsip</p>
        <p class="mt-1 text-xs text-[var(--ink-muted)]">
            {{ $bisaUnggah ? 'Klik Unggah Dokumen untuk menyimpan arsip surat, notulensi, atau laporan resmi.' : 'Belum ada berkas arsip yang sesuai filter saat ini.' }}
        </p>
    </div>
@else
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($daftarArsip as $arsip)
            @php
                $bolehHapus = $bisaKelolaSemua
                    || ($user->peran === \App\Enums\Peran::KetuaDivisi && $arsip->divisi_id === $user->divisi_id)
                    || ($user->peran === \App\Enums\Peran::BhpBendahara && $arsip->diunggah_oleh === $user->id);
            @endphp
            <article class="flex min-w-0 flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                        <span class="rounded-full bg-[#0082FF]/10 px-2.5 py-0.5 text-[10px] font-bold text-[#0060BF]">
                            {{ $arsip->labelKategori() }}
                        </span>

                        <span @class([
                            'rounded-full px-2.5 py-0.5 text-[10px] font-bold',
                            'bg-emerald-100 text-emerald-800' => $arsip->visibilitas === \App\Models\ArsipDokumen::VISIBILITAS_PUBLIK,
                            'bg-[#FF6600]/12 text-[#C2410C]' => $arsip->visibilitas === \App\Models\ArsipDokumen::VISIBILITAS_DIVISI,
                            'bg-slate-100 text-slate-700' => $arsip->visibilitas === \App\Models\ArsipDokumen::VISIBILITAS_INTERNAL,
                        ])>
                            {{ $arsip->labelVisibilitas() }}
                        </span>
                    </div>

                    <h2 class="mt-3 break-words text-sm font-bold leading-snug text-[var(--ink)]">
                        {{ $arsip->judul }}
                    </h2>

                    <p class="font-mono-num mt-1 truncate text-[11px] text-[var(--ink-muted)]" title="{{ $arsip->nama_berkas_asli }}">
                        {{ $arsip->nama_berkas_asli }} &middot; {{ $arsip->ukuranTerformat() }}
                    </p>

                    <dl class="mt-3 space-y-1.5 rounded-xl border border-[var(--line)]/70 bg-[var(--bg)]/60 p-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[var(--ink-muted)]">Cakupan</dt>
                            <dd class="truncate font-semibold text-[var(--ink)]">
                                {{ $arsip->divisi ? 'Divisi '.$arsip->divisi->nama : 'Tingkat Biro' }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[var(--ink-muted)]">Periode</dt>
                            <dd class="font-mono-num font-medium text-[var(--ink)]">{{ $arsip->periode }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[var(--ink-muted)]">Pengunggah</dt>
                            <dd class="truncate font-medium text-[var(--ink)]">{{ $arsip->nama_pengunggah_snapshot }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-[var(--line)]/70 pt-3">
                    <a
                        href="{{ route('arsip-dokumen.unduh', $arsip) }}"
                        class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl bg-[#0082FF]/10 px-3 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:bg-[#0082FF] hover:text-white"
                    >
                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z" />
                            <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                        </svg>
                        <span>Unduh</span>
                    </a>

                    @if ($bolehHapus)
                        <form method="POST" action="{{ route('arsip-dokumen.destroy', $arsip) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                            >
                                Hapus
                            </button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endif
