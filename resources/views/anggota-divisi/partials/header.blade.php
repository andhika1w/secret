{{-- Header --}}
<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_12px_32px_-20px_rgba(0,130,255,0.22)]">
    <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
    <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">
                    Manajemen Organisasi
                </span>
                <span class="text-[var(--line)]">&bull;</span>
                @if ($isSuperadmin)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0060BF]">
                        Superadmin: CRUD Penuh &amp; Persetujuan Hapus Anggota
                    </span>
                @elseif ($bisaCrud)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#C2410C]">
                        Ketua: CRUD (Hapus Anggota Butuh Persetujuan Superadmin)
                    </span>
                @else
                    <span class="text-xs font-semibold text-[var(--ink-muted)]">
                        Mode Pantau ({{ $user->labelJabatan() }})
                    </span>
                @endif
            </div>

            <h1 class="mt-1 text-xl font-bold tracking-tight text-[var(--ink)] sm:text-2xl">
                Data Anggota &amp; Divisi
            </h1>
            <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                {{ $user->peran === \App\Enums\Peran::KetuaDivisi ? 'Menampilkan data anggota khusus pada divisi Anda.' : 'Pantau seluruh divisi, biodata pengurus, dan status keanggotaan aktif.' }}
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            @if ($user->peran === \App\Enums\Peran::KetuaDivisi)
                <span class="rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 py-1.5 text-xs font-semibold text-[var(--ink)]">
                    Divisi {{ $user->divisi?->nama ?? '-' }}
                </span>
            @else
                <span class="font-mono-num rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 py-1.5 text-xs font-semibold text-[var(--ink)]">
                    {{ $daftarDivisi->count() }} divisi
                </span>
            @endif
            <span class="font-mono-num rounded-xl bg-[#0082FF]/10 px-3 py-1.5 text-xs font-semibold text-[#0060BF]">
                {{ $totalSeluruhAnggota }} personel
            </span>
        </div>
    </div>
</section>
