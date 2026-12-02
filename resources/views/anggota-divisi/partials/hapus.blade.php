<section class="rounded-2xl border border-[#FF6600]/35 bg-[#FFF7F0] p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#FF6600]/20 pb-3.5">
        <div>
            <h2 class="text-sm font-bold text-[#C2410C] sm:text-base">
                Persetujuan Penghapusan Anggota ({{ $permintaanHapusPending->count() }} Menunggu)
            </h2>
            <p class="text-xs text-[var(--ink-muted)]">
                Penghapusan data anggota yang diajukan oleh Ketua memerlukan persetujuan Superadmin sebelum dieksekusi.
            </p>
        </div>
    </div>

    <div class="mt-3.5 divide-y divide-[#FF6600]/15">
        @foreach ($permintaanHapusPending as $permintaan)
            @php
                $targetAnggota = $permintaan->persetujuanable;
            @endphp
            <div class="flex flex-col justify-between gap-3 py-3 sm:flex-row sm:items-center">
                <div class="min-w-0 space-y-0.5">
                    <p class="text-sm font-bold text-[var(--ink)]">
                        {{ $targetAnggota?->name ?? 'Akun tidak ditemukan' }}
                        @if ($targetAnggota)
                            <span class="ml-1.5 rounded-md bg-white px-2 py-0.5 text-[11px] font-semibold text-[#0060BF]">
                                {{ $targetAnggota->labelJabatan() }}
                                @if ($targetAnggota->divisi)
                                    &middot; {{ $targetAnggota->divisi->nama }}
                                @endif
                            </span>
                        @endif
                    </p>
                    @if ($targetAnggota)
                        <p class="font-mono-num text-xs text-[var(--ink-muted)]">
                            {{ $targetAnggota->email }} @if($targetAnggota->nim) &middot; NIM: {{ $targetAnggota->nim }} @endif
                        </p>
                    @endif
                    <p class="text-xs text-[var(--ink-muted)]">
                        Catatan: {{ $permintaan->catatan }}
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($isSuperadmin)
                        <form method="POST" action="{{ route('anggota-divisi.hapus.setujui', $permintaan) }}">
                            @csrf
                            <button
                                type="submit"
                                class="h-9 cursor-pointer rounded-xl bg-rose-600 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-rose-700"
                            >
                                Setujui &amp; Hapus
                            </button>
                        </form>
                        <form method="POST" action="{{ route('anggota-divisi.hapus.tolak', $permintaan) }}">
                            @csrf
                            <button
                                type="submit"
                                class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                            >
                                Tolak
                            </button>
                        </form>
                    @else
                        <span class="rounded-xl bg-white px-3 py-1.5 text-xs font-semibold text-[#C2410C]">
                            Menunggu Keputusan Superadmin
                        </span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</section>
