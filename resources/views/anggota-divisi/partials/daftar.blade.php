@if (! $sudahFilterDivisi)
    <div class="mt-5 flex flex-col items-center justify-center rounded-2xl border border-dashed border-[var(--line)] bg-[var(--bg)]/50 px-6 py-12 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#0082FF]/10 text-[#0082FF]">
            <svg aria-hidden="true" class="h-6 w-6" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M2.628 1.601C5.028 1.206 7.49 1 10 1s4.973.206 7.372.601a.75.75 0 0 1 .628.74v2.288a2.25 2.25 0 0 1-.659 1.59l-4.682 4.683a2.25 2.25 0 0 0-.659 1.59v3.037c0 .684-.31 1.33-.844 1.757l-1.937 1.55A.75.75 0 0 1 8 18.25v-5.757a2.25 2.25 0 0 0-.659-1.591L2.659 6.22A2.25 2.25 0 0 1 2 4.629V2.34a.75.75 0 0 1 .628-.74Z" clip-rule="evenodd" />
            </svg>
        </span>
        <h3 class="mt-3 text-sm font-bold text-[var(--ink)]">Pilih Divisi Terlebih Dahulu</h3>
        <p class="mt-1 max-w-md text-xs leading-relaxed text-[var(--ink-muted)]">
            Silakan pilih minimal divisi yang ingin dilihat pada filter di atas @if ($bisaCrud)(atau klik <strong>Lihat Anggota</strong> pada kartu divisi) @endif untuk menampilkan kartu data anggota.
        </p>
    </div>
@elseif ($daftarAnggota->isEmpty())
    <p class="py-10 text-center text-sm text-[var(--ink-muted)]">
        Tidak ada data anggota yang sesuai dengan filter saat ini.
    </p>
@else
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($daftarAnggota as $anggota)
            @php
                $bisaEditBaris = $bisaCrud && in_array($anggota->peran, $peranDikelola, true);
                $bisaHapusBaris = $bisaCrud
                    && $anggota->id !== $user->id
                    && ! $anggota->peran->isSuperadmin()
                    && ! ($user->peran === \App\Enums\Peran::Ketua && $anggota->peran === \App\Enums\Peran::Ketua);
                $sedangMenungguHapus = $anggota->permintaanHapusMenunggu !== null;
            @endphp
            <article class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm transition-shadow hover:shadow-md">
                <div>
                    {{-- Card Header --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($anggota->urlFotoProfil())
                                <img
                                    src="{{ $anggota->urlFotoProfil() }}"
                                    alt="Foto {{ $anggota->name }}"
                                    width="44"
                                    height="44"
                                    loading="lazy"
                                    class="h-11 w-11 shrink-0 rounded-full border border-[var(--line)] object-cover object-top"
                                >
                            @else
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#0082FF]/10 text-xs font-bold text-[#0060BF]">
                                    {{ strtoupper(mb_substr($anggota->name, 0, 2)) }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-bold text-[var(--ink)]">{{ $anggota->name }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span @class([
                                        'rounded-full px-2 py-0.5 text-[10px] font-semibold',
                                        'bg-emerald-100 text-emerald-800' => $anggota->aktif,
                                        'bg-slate-100 text-slate-600' => ! $anggota->aktif,
                                    ])>
                                        {{ $anggota->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    @if ($sedangMenungguHapus)
                                        <span class="rounded-full bg-[#FF6600]/15 px-2 py-0.5 text-[10px] font-bold text-[#C2410C]">
                                            Menunggu Persetujuan Hapus
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Badges Row --}}
                    <div class="mt-3.5 flex flex-wrap items-center gap-1.5">
                        <span class="rounded-lg bg-[#0082FF]/10 px-2.5 py-1 text-xs font-semibold text-[#0060BF]">
                            {{ $anggota->labelJabatan() }}
                        </span>
                        @if ($anggota->divisi)
                            <span class="rounded-lg bg-[#FF6600]/10 px-2.5 py-1 text-xs font-semibold text-[#C2410C]">
                                {{ $anggota->divisi->nama }}
                            </span>
                        @else
                            <span class="rounded-lg bg-[var(--surface-muted)] px-2.5 py-1 text-xs font-medium text-[var(--ink-muted)]">
                                Pengurus Inti
                            </span>
                        @endif
                    </div>

                    {{-- Metadata Block --}}
                    <dl class="mt-3.5 space-y-1.5 rounded-xl border border-[var(--line)]/70 bg-[var(--bg)]/60 p-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[var(--ink-muted)]">Email</dt>
                            <dd class="font-mono-num truncate font-medium text-[var(--ink)]">{{ $anggota->email }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[var(--ink-muted)]">NIM</dt>
                            <dd class="font-mono-num font-medium text-[var(--ink)]">{{ $anggota->nim ?? '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <dt class="text-[var(--ink-muted)]">Angkatan</dt>
                            <dd class="font-mono-num font-medium text-[var(--ink)]">{{ $anggota->tahunAngkatan() ?? '-' }}</dd>
                        </div>
                        @if ($anggota->no_hp)
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-[var(--ink-muted)]">No. HP</dt>
                                <dd class="font-mono-num font-medium text-[var(--ink)]">{{ $anggota->no_hp }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                {{-- Tombol Pop-Up Ubah / Hapus --}}
                @if ($bisaEditBaris || $bisaHapusBaris)
                    <button
                        type="button"
                        data-modal-target="modal-anggota-{{ $anggota->id }}"
                        class="mt-4 inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/10"
                    >
                        <svg aria-hidden="true" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="m5.433 13.917 1.262-3.155A4 4 0 0 1 7.58 9.42l6.92-6.918a2.121 2.121 0 0 1 3 3l-6.92 6.918c-.383.383-.84.685-1.343.886l-3.154 1.262a.5.5 0 0 1-.65-.65Z" />
                            <path d="M3.5 5.75c0-.69.56-1.25 1.25-1.25H10A.75.75 0 0 0 10 3H4.75A2.75 2.75 0 0 0 2 5.75v9.5A2.75 2.75 0 0 0 4.75 18h9.5A2.75 2.75 0 0 0 17 15.25V10a.75.75 0 0 0-1.5 0v5.25c0 .69-.56 1.25-1.25 1.25h-9.5c-.69 0-1.25-.56-1.25-1.25v-9.5Z" />
                        </svg>
                        <span>Ubah / Hapus Data</span>
                    </button>

                    @include('anggota-divisi.partials.edit')
                @endif
            </article>
        @endforeach
    </div>
@endif
