{{-- Modal Detail Agenda (shadcn/ui Dialog) --}}
@foreach ($kumpulanAgendaModal as $agendaModal)
    @php
        $warnaModal = $gayaJenis($agendaModal->jenis);
        $statusModal = $agendaModal->statusJadwal();
        $sayaDitunjukModal = $agendaModal->anggotaDitunjuk->contains('id', $user->id);
        $sayaTerdaftarModal = $agendaModal->pendaftarAktif->contains('user_id', $user->id);
        $kuotaPenuhModal = $agendaModal->kuota_peserta !== null && ($agendaModal->pendaftar_aktif_count ?? 0) >= $agendaModal->kuota_peserta;
        $bisaEditModal = $bisaKelolaAgenda && ($bisaLintasDivisi || $agendaModal->divisi_id === $user->divisi_id);
    @endphp

    <div
        id="modal-detail-agenda-{{ $agendaModal->id }}"
        class="agenda-modal fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/55 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-detail-judul-{{ $agendaModal->id }}"
    >
        <div class="max-h-[92dvh] w-full max-w-lg overflow-y-auto rounded-xl border border-[var(--line)] bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-3 border-b border-[var(--line)] px-5 py-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $warnaModal['badge'] }}">
                            {{ $agendaModal->labelJenis() }}
                        </span>
                        <span class="rounded-md border border-[var(--line)] bg-[var(--bg)] px-2 py-0.5 text-[10px] font-semibold text-[var(--ink-muted)]">
                            {{ $agendaModal->divisi ? 'Divisi '.$agendaModal->divisi->nama : 'Seluruh Biro' }}
                        </span>
                        @if ($sayaDitunjukModal)
                            <span class="rounded-md bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold text-white">
                                Anda Ditunjuk
                            </span>
                        @endif
                    </div>
                    <h3 id="modal-detail-judul-{{ $agendaModal->id }}" class="mt-2 break-words text-base font-bold text-[var(--ink)] sm:text-lg">
                        {{ $agendaModal->judul }}
                    </h3>
                </div>

                <button
                    type="button"
                    data-modal-close
                    aria-label="Tutup dialog detail"
                    class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] transition-colors hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4 p-5">
                <dl class="divide-y divide-[var(--line)] rounded-lg border border-[var(--line)] bg-[var(--bg)]/60 text-xs">
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <dt class="text-[var(--ink-muted)]">Tanggal &amp; Jam</dt>
                        <dd class="font-mono-num font-bold text-[var(--ink)]">
                            {{ $agendaModal->waktu_mulai?->format('d M Y, H:i') }} &ndash; {{ $agendaModal->waktu_selesai?->format('H:i') }} WIB
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <dt class="text-[var(--ink-muted)]">Ruangan / Lokasi</dt>
                        <dd class="font-semibold text-[var(--ink)]">{{ $agendaModal->lokasi }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <dt class="text-[var(--ink-muted)]">Status Jadwal</dt>
                        <dd class="font-semibold text-[var(--ink)]">
                            {{ match ($statusModal) {
                                'berlangsung' => 'Sedang Berlangsung',
                                'mendatang' => 'Akan Datang',
                                default => 'Selesai',
                            } }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <dt class="text-[var(--ink-muted)]">Dibuat Oleh</dt>
                        <dd class="font-medium text-[var(--ink)]">{{ $agendaModal->nama_pembuat_snapshot ?? $agendaModal->pembuat?->name ?? '-' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                        <dt class="text-[var(--ink-muted)]">Sesi Presensi Terhubung</dt>
                        <dd class="font-mono-num font-semibold text-[#0060BF]">{{ $agendaModal->sesi_absensi_count }} sesi</dd>
                    </div>
                    @if ($agendaModal->perlu_pendaftaran)
                        <div class="flex items-center justify-between gap-2 px-3.5 py-2.5">
                            <dt class="text-[var(--ink-muted)]">Pendaftar / Kuota</dt>
                            <dd class="font-mono-num font-semibold text-[var(--ink)]">
                                {{ $agendaModal->pendaftar_aktif_count ?? 0 }}
                                @if ($agendaModal->kuota_peserta)
                                    / {{ $agendaModal->kuota_peserta }} orang
                                @else
                                    orang (Tanpa batas)
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>

                @if ($agendaModal->deskripsi)
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Catatan / Deskripsi</p>
                        <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-[var(--ink)]">{{ $agendaModal->deskripsi }}</p>
                    </div>
                @endif

                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                        Anggota yang Ditunjuk ({{ $agendaModal->anggotaDitunjuk->count() }})
                    </p>
                    @if ($agendaModal->anggotaDitunjuk->isEmpty())
                        <p class="mt-1.5 text-xs text-[var(--ink-muted)]">Belum ada anggota ditunjuk secara khusus.</p>
                    @else
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($agendaModal->anggotaDitunjuk as $pesertaModal)
                                <span @class([
                                    'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold',
                                    'border-[#FF6600]/30 bg-[#FFF1E6] text-[#C2410C]' => $pesertaModal->id === $user->id,
                                    'border-[#0082FF]/20 bg-[#E6F2FF] text-[#0060BF]' => $pesertaModal->id !== $user->id,
                                ])>
                                    {{ '@' . $pesertaModal->name }}
                                    @if ($pesertaModal->divisi)
                                        <span class="opacity-75">({{ $pesertaModal->divisi->kode }})</span>
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($agendaModal->perlu_pendaftaran)
                    <div class="rounded-lg border border-[var(--line)] bg-[var(--bg)]/45 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                                Peserta Terdaftar ({{ $agendaModal->pendaftar_aktif_count ?? 0 }})
                            </p>
                            @if ($bisaEksporLaporan)
                                <a
                                    href="{{ route('agenda.pendaftar.ekspor', $agendaModal) }}"
                                    class="text-xs font-semibold text-[#0060BF] no-underline hover:underline"
                                >
                                    Ekspor Pendaftar Excel &rarr;
                                </a>
                            @endif
                        </div>

                        @if ($agendaModal->pendaftarAktif->isEmpty())
                            <p class="mt-1.5 text-xs text-[var(--ink-muted)]">Belum ada peserta yang mendaftar.</p>
                        @else
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($agendaModal->pendaftarAktif as $pendaftar)
                                    <span @class([
                                        'inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold',
                                        'border-emerald-200 bg-emerald-50 text-emerald-800' => $pendaftar->user_id === $user->id,
                                        'border-[var(--line)] bg-white text-[var(--ink)]' => $pendaftar->user_id !== $user->id,
                                    ])>
                                        {{ $pendaftar->user?->name ?? '-' }}
                                        @if ($pendaftar->user?->divisi)
                                            <span class="opacity-75">({{ $pendaftar->user->divisi->kode }})</span>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] bg-[var(--bg)]/45 px-5 py-3.5">
                @if ($agendaModal->perlu_pendaftaran && $statusModal !== 'selesai')
                    @if ($sayaTerdaftarModal)
                        <form method="POST" action="{{ route('agenda.batal-daftar', $agendaModal) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="inline-flex h-9 cursor-pointer items-center rounded-lg border border-rose-200 bg-rose-50 px-3.5 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                            >
                                Batal Daftar
                            </button>
                        </form>
                    @elseif ($kuotaPenuhModal)
                        <span class="inline-flex h-9 items-center rounded-lg border border-slate-200 bg-slate-100 px-3.5 text-xs font-semibold text-slate-500">
                            Kuota Penuh
                        </span>
                    @else
                        <form method="POST" action="{{ route('agenda.daftar', $agendaModal) }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-emerald-600 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                            >
                                Daftar Agenda
                            </button>
                        </form>
                    @endif
                @endif

                @if ($bisaKelolaAbsensi)
                    <a
                        href="{{ route('absensi.index', ['agenda_id' => $agendaModal->id]) }}"
                        class="inline-flex h-9 items-center rounded-lg border border-[#0082FF]/25 bg-[#E6F2FF] px-3.5 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:bg-[#0082FF] hover:text-white"
                    >
                        Buka Presensi &rarr;
                    </a>
                @endif

                @if ($bisaEditModal)
                    <button
                        type="button"
                        data-switch-to-modal="modal-edit-agenda-{{ $agendaModal->id }}"
                        class="inline-flex h-9 cursor-pointer items-center rounded-lg bg-[#0082FF] px-4 text-xs font-semibold text-white shadow-2xs transition-colors hover:bg-[#006AD1]"
                    >
                        Ubah Agenda
                    </button>
                @endif
            </div>
        </div>
    </div>
@endforeach
