{{-- 3 Kartu Ringkasan --}}
<section class="grid gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
        <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">Total Arsip Terlihat</p>
        <p class="font-mono-num mt-2 text-3xl font-bold text-[var(--ink)]">{{ $ringkasan['total'] }}</p>
    </div>
    <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
        <p class="text-[11px] font-bold uppercase tracking-wider text-[#0060BF]">Publik Anggota</p>
        <p class="font-mono-num mt-2 text-3xl font-bold text-[#0060BF]">{{ $ringkasan['publik'] }}</p>
    </div>
    <div class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm">
        <p class="text-[11px] font-bold uppercase tracking-wider text-[#C2410C]">
            {{ $user->peran === \App\Enums\Peran::Anggota ? 'Khusus Divisi Anda' : 'Divisi & Internal' }}
        </p>
        <p class="font-mono-num mt-2 text-3xl font-bold text-[#C2410C]">
            {{ $user->peran === \App\Enums\Peran::Anggota ? $ringkasan['divisi'] : ($ringkasan['divisi'] + $ringkasan['internal']) }}
        </p>
    </div>
</section>
