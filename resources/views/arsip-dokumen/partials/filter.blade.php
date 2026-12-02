<form method="GET" action="{{ route('arsip-dokumen.index') }}" class="grid gap-2.5 border-b border-[var(--line)] pb-4 sm:grid-cols-12">
    <select name="kategori" aria-label="Filter kategori" class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-2">
        <option value="">Semua Kategori</option>
        @foreach (\App\Models\ArsipDokumen::KATEGORI_OPTIONS as $kodeKategori => $namaKategori)
            <option value="{{ $kodeKategori }}" @selected($filterKategori === $kodeKategori)>{{ $namaKategori }}</option>
        @endforeach
    </select>

    <select name="visibilitas" aria-label="Filter visibilitas" class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-2">
        <option value="">Semua Visibilitas</option>
        @foreach ($opsiVisibilitasFilter as $kodeVis => $namaVis)
            <option value="{{ $kodeVis }}" @selected($filterVisibilitas === $kodeVis)>{{ $namaVis }}</option>
        @endforeach
    </select>

    <select name="divisi_id" aria-label="Filter divisi" class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-2">
        <option value="">Semua Divisi</option>
        <option value="global" @selected($rawDivisi === 'global')>Tingkat Biro</option>
        @foreach ($daftarDivisi as $divisi)
            <option value="{{ $divisi->id }}" @selected($rawDivisi === (string) $divisi->id)>
                Divisi {{ $divisi->nama }}
            </option>
        @endforeach
    </select>

    <select name="periode" aria-label="Filter periode" class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3 text-xs font-medium focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-2">
        <option value="">Semua Periode</option>
        @foreach ($daftarPeriode as $periodeItem)
            <option value="{{ $periodeItem }}" @selected($filterPeriode === $periodeItem)>{{ $periodeItem }}</option>
        @endforeach
    </select>

    <input
        type="text"
        name="cari"
        value="{{ $cari }}"
        placeholder="Cari judul / nama berkas..."
        aria-label="Cari dokumen"
        class="h-10 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3.5 text-xs focus:border-[#0082FF] focus:bg-white focus:outline-none sm:col-span-2"
    >

    <button type="submit" class="h-10 w-full cursor-pointer rounded-xl bg-[#0082FF] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#006AD1] sm:col-span-2">
        Filter
    </button>
</form>
