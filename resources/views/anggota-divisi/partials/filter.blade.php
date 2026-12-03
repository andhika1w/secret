<div class="border-b border-[var(--line)] pb-4">
    <div class="flex items-start justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-[var(--ink)]">
                @if (in_array($user->peran, [\App\Enums\Peran::KetuaDivisi, \App\Enums\Peran::Anggota], true))
                    Daftar Anggota
                @else
                    Data Anggota &amp; Pengurus
                @endif
            </h2>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                @if ($isSuperadmin)
                    kaprodi atau pembimbing biro dapat merubah data dan menghapus data secara langsung.
                @elseif ($bisaCrud)
                    Ketua dapat merubah data anggota. Penghapusan anggota memerlukan izin kaprodi atau pembimbing biro.
                @else
                    Data personel organisasi sesuai hak visibilitas peran Anda.
                @endif
            </p>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @if ($sudahFilterDivisi && $user->peran->bisaEksporLaporan())
                <a
                    href="{{ route('anggota-divisi.ekspor', array_filter(['divisi_id' => $rawDivisi, 'angkatan' => $filterAngkatan, 'cari' => $cari], fn ($v) => $v !== null && $v !== '')) }}"
                    class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline shadow-sm transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z" />
                        <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                    </svg>
                    Ekspor Excel
                </a>
            @endif
            @if ($bisaCrud)
                @php
                    $tambahAnggotaTerbuka = $errors->hasAny(['name', 'email', 'nim', 'password', 'peran']);
                @endphp
                <button
                    type="button"
                    id="toggle-tambah-anggota"
                    title="Tambah Anggota / Pengurus Baru"
                    aria-label="Tambah Anggota / Pengurus Baru"
                    aria-controls="panel-tambah-anggota"
                    aria-expanded="{{ $tambahAnggotaTerbuka ? 'true' : 'false' }}"
                    class="inline-flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-[#0082FF] text-white shadow-sm transition-colors hover:bg-[#006AD1]"
                >
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M11 5a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM2.615 16.428a1.224 1.224 0 0 1-.569-1.175 6.002 6.002 0 0 1 11.908 0c.058.467-.172.92-.57 1.174A9.953 9.953 0 0 1 8 18a9.953 9.953 0 0 1-5.385-1.572ZM16.25 5.75a.75.75 0 0 0-1.5 0v2h-2a.75.75 0 0 0 0 1.5h2v2a.75.75 0 0 0 1.5 0v-2h2a.75.75 0 0 0 0-1.5h-2v-2Z" />
                    </svg>
                </button>
            @endif
        </div>
    </div>

    @php
        $isKetuaDivisi = $user->peran === \App\Enums\Peran::KetuaDivisi;
    @endphp
    <form method="GET" action="{{ route('anggota-divisi.index') }}" class="mt-4 grid gap-2.5 sm:grid-cols-12">
        @if (! $isKetuaDivisi)
            <select name="divisi_id" required aria-label="Pilih divisi wajib" class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-4">
                <option value="" disabled @selected(! $sudahFilterDivisi)>-- Pilih Divisi (Wajib) --</option>
                @foreach ($daftarDivisi as $divisi)
                    <option value="{{ $divisi->id }}" @selected($filterDivisiId === $divisi->id)>Divisi {{ $divisi->nama }}</option>
                @endforeach
                <option value="inti" @selected($rawDivisi === 'inti')>Pengurus Inti (Tanpa Divisi)</option>
            </select>
        @endif

        <select name="angkatan" aria-label="Filter tahun angkatan" @class([
            'h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs focus:border-[#0082FF] focus:bg-white focus:outline-none',
            'sm:col-span-5' => $isKetuaDivisi,
            'sm:col-span-3' => ! $isKetuaDivisi,
        ])>
            <option value="">Semua Angkatan</option>
            @foreach ($daftarAngkatan as $tahun)
                <option value="{{ $tahun }}" @selected($filterAngkatan === (string) $tahun)>Angkatan {{ $tahun }}</option>
            @endforeach
        </select>

        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari nama / NIM / email"
            aria-label="Cari anggota"
            @class([
                'h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3.5 text-xs focus:border-[#0082FF] focus:bg-white focus:outline-none',
                'sm:col-span-5' => $isKetuaDivisi,
                'sm:col-span-3' => ! $isKetuaDivisi,
            ])
        >

        <button type="submit" class="h-10 w-full cursor-pointer rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1] sm:col-span-2">
            Filter
        </button>
    </form>
</div>
