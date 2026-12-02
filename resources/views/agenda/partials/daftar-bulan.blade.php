{{-- Daftar Kronologis Agenda Bulan Ini --}}
<section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
        <div>
            <h2 class="text-base font-bold text-[var(--ink)]">Daftar Agenda {{ $labelBulan }}</h2>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Klik agenda pada kalender atau kartu di bawah untuk melihat detail ruangan, jam, dan anggota yang ditunjuk.
            </p>
        </div>
        <span class="font-mono-num rounded-lg bg-[var(--surface-muted)] px-2.5 py-1 text-xs font-semibold text-[var(--ink-muted)]">
            {{ $daftarAgendaBulan->count() }} agenda
        </span>
    </div>

    @if ($daftarAgendaBulan->isEmpty())
        <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-[var(--line)] bg-[var(--bg)]/50 px-6 py-10 text-center">
            <p class="text-sm font-bold text-[var(--ink)]">Belum ada agenda pada {{ $labelBulan }}</p>
            <p class="mt-1 text-xs text-[var(--ink-muted)]">
                {{ $bisaKelolaAgenda ? 'Klik tombol Tambah Agenda atau ikon + pada tanggal di kalender untuk membuat agenda rapat/kegiatan.' : 'Belum ada jadwal yang sesuai filter saat ini.' }}
            </p>
        </div>
    @else
        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($daftarAgendaBulan as $agenda)
                @php
                    $statusJadwal = $agenda->statusJadwal();
                    $warna = $gayaJenis($agenda->jenis);
                    $sayaDitunjuk = $agenda->anggotaDitunjuk->contains('id', $user->id);
                    $sayaTerdaftar = $agenda->pendaftarAktif->contains('user_id', $user->id);
                    $kuotaPenuh = $agenda->kuota_peserta !== null && ($agenda->pendaftar_aktif_count ?? 0) >= $agenda->kuota_peserta;
                    $bisaEditBaris = $bisaKelolaAgenda && ($bisaLintasDivisi || $agenda->divisi_id === $user->divisi_id);
                @endphp
                <article class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $warna['badge'] }}">
                                    {{ $agenda->labelJenis() }}
                                </span>
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $statusJadwal === 'berlangsung',
                                    'bg-slate-100 text-slate-700' => $statusJadwal === 'mendatang',
                                    'bg-slate-100 text-slate-500' => $statusJadwal === 'selesai',
                                ])>
                                    {{ match ($statusJadwal) {
                                        'berlangsung' => 'Berlangsung',
                                        'mendatang' => 'Akan Datang',
                                        default => 'Selesai',
                                    } }}
                                </span>
                            </div>

                            <span @class([
                                'rounded-lg px-2 py-0.5 text-[10px] font-semibold',
                                'bg-[#FF6600]/10 text-[#C2410C]' => $agenda->divisi !== null,
                                'bg-[var(--surface-muted)] text-[var(--ink-muted)]' => $agenda->divisi === null,
                            ])>
                                {{ $agenda->divisi ? 'Divisi '.$agenda->divisi->nama : 'Seluruh Biro' }}
                            </span>
                        </div>

                        <div class="mt-3 flex items-start justify-between gap-2">
                            <h3 class="text-sm font-bold leading-snug text-[var(--ink)]">
                                {{ $agenda->judul }}
                            </h3>
                            @if ($sayaDitunjuk)
                                <span class="shrink-0 rounded-full bg-[#FF6600] px-2 py-0.5 text-[10px] font-bold text-white">
                                    Anda Ditunjuk
                                </span>
                            @endif
                        </div>

                        <dl class="mt-3 space-y-1.5 rounded-xl border border-[var(--line)]/70 bg-[var(--bg)]/60 p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-[var(--ink-muted)]">Jadwal</dt>
                                <dd class="font-mono-num text-right font-medium text-[var(--ink)]">
                                    {{ $agenda->waktu_mulai?->format('d M Y, H:i') }}&ndash;{{ $agenda->waktu_selesai?->format('H:i') }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-[var(--ink-muted)]">Ruangan</dt>
                                <dd class="truncate font-medium text-[var(--ink)]">{{ $agenda->lokasi }}</dd>
                            </div>
                            @if ($agenda->perlu_pendaftaran)
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-[var(--ink-muted)]">Pendaftar</dt>
                                    <dd class="font-mono-num font-semibold text-[#0060BF]">
                                        {{ $agenda->pendaftar_aktif_count ?? 0 }}{{ $agenda->kuota_peserta ? ' / '.$agenda->kuota_peserta : ' orang' }}
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        {{-- Chip Anggota yang Ditunjuk --}}
                        <div class="mt-3">
                            <p class="text-[11px] font-semibold text-[var(--ink-muted)]">
                                Anggota Ditunjuk ({{ $agenda->anggotaDitunjuk->count() }})
                            </p>
                            @if ($agenda->anggotaDitunjuk->isEmpty())
                                <p class="mt-1 text-[11px] text-[var(--ink-muted)]">Tidak ada tag anggota khusus</p>
                            @else
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    @foreach ($agenda->anggotaDitunjuk->take(4) as $pesertaTag)
                                        <span @class([
                                            'rounded-md px-2 py-0.5 text-[11px] font-semibold',
                                            'bg-[#FF6600]/15 text-[#C2410C]' => $pesertaTag->id === $user->id,
                                            'bg-[#0082FF]/10 text-[#0060BF]' => $pesertaTag->id !== $user->id,
                                        ])>
                                            {{ '@' . $pesertaTag->name }}
                                        </span>
                                    @endforeach
                                    @if ($agenda->anggotaDitunjuk->count() > 4)
                                        <span class="rounded-md bg-[var(--surface-muted)] px-2 py-0.5 text-[11px] font-semibold text-[var(--ink-muted)]">
                                            +{{ $agenda->anggotaDitunjuk->count() - 4 }} lagi
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-[var(--line)]/70 pt-3">
                        <button
                            type="button"
                            data-modal-target="modal-detail-agenda-{{ $agenda->id }}"
                            class="inline-flex h-9 flex-1 cursor-pointer items-center justify-center rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 px-3 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                        >
                            Detail
                        </button>

                        @if ($agenda->perlu_pendaftaran && $statusJadwal !== 'selesai')
                            @if ($sayaTerdaftar)
                                <form method="POST" action="{{ route('agenda.batal-daftar', $agenda) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-3 text-xs font-semibold text-emerald-800 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700"
                                    >
                                        Terdaftar (Batal)
                                    </button>
                                </form>
                            @elseif ($kuotaPenuh)
                                <span class="inline-flex h-9 items-center rounded-xl bg-slate-100 px-3 text-xs font-semibold text-slate-500">
                                    Penuh
                                </span>
                            @else
                                <form method="POST" action="{{ route('agenda.daftar', $agenda) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-3 text-xs font-semibold text-white transition-colors hover:bg-emerald-700"
                                    >
                                        Daftar
                                    </button>
                                </form>
                            @endif
                        @endif

                        @if ($bisaKelolaAbsensi)
                            <a
                                href="{{ route('absensi.index', ['agenda_id' => $agenda->id]) }}"
                                class="inline-flex h-9 items-center justify-center rounded-xl bg-[#0082FF]/10 px-3 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:bg-[#0082FF] hover:text-white"
                            >
                                Presensi &rarr;
                            </a>
                        @endif

                        @if ($bisaEditBaris)
                            <button
                                type="button"
                                data-modal-target="modal-edit-agenda-{{ $agenda->id }}"
                                class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/10"
                            >
                                Ubah
                            </button>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
