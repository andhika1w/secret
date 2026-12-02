{{-- Tag Anggota yang Ditunjuk --}}
<div class="tag-picker rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 p-3.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="text-xs font-bold text-[var(--ink)]">Tag Anggota yang Ditunjuk</p>
            @if (! empty($subjudulTag))
                <p class="text-[11px] text-[var(--ink-muted)]">
                    {{ $subjudulTag }}
                </p>
            @endif
        </div>
        <span class="tag-counter font-mono-num rounded-md bg-[#0082FF]/10 px-2 py-0.5 text-[11px] font-bold text-[#0060BF]">
            {{ count($terpilihIds) }} dipilih
        </span>
    </div>

    <input
        type="search"
        placeholder="Cari nama atau divisi anggota..."
        class="tag-search mt-2.5 h-9 w-full rounded-lg border border-[var(--line)] bg-white px-3 text-xs focus:border-[#0082FF] focus:outline-none"
    >

    <div class="mt-2.5 grid max-h-44 gap-1.5 overflow-y-auto pr-1 sm:grid-cols-2">
        @foreach ($daftarKandidatTag as $kandidat)
            <label
                data-tag-label="{{ strtolower($kandidat->name.' '.($kandidat->divisi?->nama ?? 'inti').' '.$kandidat->labelJabatan()) }}"
                class="tag-option flex cursor-pointer items-center gap-2 rounded-lg border border-[var(--line)]/70 bg-white px-2.5 py-2 text-xs transition-colors hover:border-[#0082FF]"
            >
                <input
                    type="checkbox"
                    name="ditunjuk_ids[]"
                    value="{{ $kandidat->id }}"
                    @checked(in_array($kandidat->id, $terpilihIds, true))
                    class="tag-checkbox h-3.5 w-3.5 shrink-0 accent-[#0082FF]"
                >
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold text-[var(--ink)]">{{ $kandidat->name }}</span>
                    <span class="block truncate text-[10px] text-[var(--ink-muted)]">
                        {{ $kandidat->labelJabatan() }}{{ $kandidat->divisi ? ' · '.$kandidat->divisi->nama : '' }}
                    </span>
                </span>
            </label>
        @endforeach
    </div>
</div>
