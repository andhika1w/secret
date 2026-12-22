@php
    $vmDefault = \App\Services\PengaturanSitusService::defaultVisiMisi();
    $poinVisi = $daftarVisi ?? $vmDefault['visi'];
    $poinMisi = $daftarMisi ?? $vmDefault['misi'];
@endphp
<section id="visi-misi" aria-labelledby="judul-visi-misi" class="scroll-mt-24">
    <h2 id="judul-visi-misi" class="sr-only">Visi dan Misi Kepengurusan Biro TI</h2>

    {{-- Kartu Split 50/50 Kontras Tinggi: Visi (Kiri) & Misi (Kanan) --}}
    <div class="overflow-hidden rounded-3xl border border-[var(--line)] shadow-md lg:grid lg:grid-cols-2">
        {{-- Kiri: Visi Kami (Electric Blue Kontras Tinggi) --}}
        <article class="relative bg-[#006AD1] p-7 text-white sm:p-9">
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="h-1 w-8 rounded-full bg-[#0B1F3A]"></span>
                <h3 class="text-xl font-extrabold tracking-tight text-white sm:text-2xl">Visi Kami</h3>
            </div>

            <ul class="mt-5 space-y-3 text-sm leading-relaxed text-sky-50">
                @foreach ($poinVisi as $poin)
                    <li class="flex items-start gap-3">
                        <span aria-hidden="true" class="mt-2 h-2 w-2 shrink-0 rounded-full bg-[#0B1F3A]"></span>
                        <span>{{ $poin }}</span>
                    </li>
                @endforeach
            </ul>
        </article>

        {{-- Kanan: Misi Kami (Executive Navy Solid) --}}
        <article class="relative bg-[#0B1F3A] p-7 text-white sm:p-9">
            <div class="flex items-center gap-3">
                <span aria-hidden="true" class="h-1 w-8 rounded-full bg-[#FF6600]"></span>
                <h3 class="text-xl font-extrabold tracking-tight text-[#FF7A1F] sm:text-2xl">Misi Kami</h3>
            </div>

            <ul class="mt-5 space-y-3 text-sm leading-relaxed text-sky-100/90">
                @foreach ($poinMisi as $poin)
                    <li class="flex items-start gap-3">
                        <span aria-hidden="true" class="mt-2 h-2 w-2 shrink-0 rounded-full bg-[#FF6600]"></span>
                        <span>{{ $poin }}</span>
                    </li>
                @endforeach
            </ul>
        </article>
    </div>
</section>
