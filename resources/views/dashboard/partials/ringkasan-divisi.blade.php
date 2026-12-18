@php
    $koleksiDivisi = $daftarDivisiRingkas ?? collect();
    $maksPersonelDivisi = max(1, (int) $koleksiDivisi->max('users_count'));
@endphp

<section
    aria-labelledby="judul-struktur-divisi"
    class="flex h-full min-w-0 flex-col justify-between overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-2xs"
>
    <div class="min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] px-4 py-3.5 sm:px-5">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#FFF1E6] text-[#C2410C]">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M2 4.25A2.25 2.25 0 0 1 4.25 2h3.5A2.25 2.25 0 0 1 10 4.25v3.5A2.25 2.25 0 0 1 7.75 10h-3.5A2.25 2.25 0 0 1 2 7.75v-3.5Zm10 0A2.25 2.25 0 0 1 14.25 2h1.5A2.25 2.25 0 0 1 18 4.25v3.5A2.25 2.25 0 0 1 15.75 10h-1.5A2.25 2.25 0 0 1 12 7.75v-3.5ZM2 14.25A2.25 2.25 0 0 1 4.25 12h1.5A2.25 2.25 0 0 1 8 14.25v1.5A2.25 2.25 0 0 1 5.75 18h-1.5A2.25 2.25 0 0 1 2 15.75v-1.5Zm10 0A2.25 2.25 0 0 1 14.25 12h1.5A2.25 2.25 0 0 1 18 14.25v1.5A2.25 2.25 0 0 1 15.75 18h-1.5A2.25 2.25 0 0 1 12 15.75v-1.5Z" clip-rule="evenodd" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <h2 id="judul-struktur-divisi" class="text-sm font-bold text-[var(--ink)] sm:text-base">
                        Struktur Divisi Aktif
                    </h2>
                    <p class="text-xs text-[var(--ink-muted)]">Sebaran personel per unit divisi operasional.</p>
                </div>
            </div>

            <a
                href="{{ route('anggota-divisi.index') }}"
                class="inline-flex h-8 shrink-0 items-center gap-1 rounded-lg border border-[var(--line)] bg-white px-2.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-2xs transition-colors hover:border-[#0082FF] hover:text-[#0060BF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0082FF]"
            >
                <span>Kelola</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        @if ($koleksiDivisi->isEmpty())
            <div class="px-4 py-12 text-center">
                <p class="text-sm font-semibold text-[var(--ink)]">Belum ada divisi aktif</p>
                <p class="mt-1 text-xs text-[var(--ink-muted)]">Tambahkan unit divisi melalui halaman Anggota &amp; Divisi.</p>
            </div>
        @else
            <div class="divide-y divide-[var(--line)]">
                @foreach ($koleksiDivisi as $divisi)
                    @php
                        $persenBar = min(100, (int) round(((int) $divisi->users_count / $maksPersonelDivisi) * 100));
                    @endphp
                    <a
                        href="{{ route('anggota-divisi.index', ['divisi_id' => $divisi->id]) }}"
                        class="group block px-4 py-3 no-underline transition-colors hover:bg-[var(--bg)]/70 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#0082FF] sm:px-5"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="font-mono-num shrink-0 rounded-md border border-[#0082FF]/20 bg-[#E6F2FF] px-2 py-0.5 text-[11px] font-bold text-[#0060BF]">
                                    {{ $divisi->kode }}
                                </span>
                                <span class="truncate text-sm font-semibold text-[var(--ink)] transition-colors group-hover:text-[#0060BF]">
                                    {{ $divisi->nama }}
                                </span>
                            </div>

                            <span class="font-mono-num inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-[var(--ink-muted)] group-hover:text-[#0060BF]">
                                <span>{{ $divisi->users_count }} personel</span>
                                <span aria-hidden="true">&rarr;</span>
                            </span>
                        </div>

                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-[var(--surface-muted)]">
                            <div
                                class="h-full rounded-full bg-[#0082FF] transition-colors group-hover:bg-[#0B1F3A]"
                                style="width: {{ max(6, $persenBar) }}%"
                            ></div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
