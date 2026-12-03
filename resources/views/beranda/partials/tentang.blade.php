<section id="tentang" aria-labelledby="judul-tentang" class="relative scroll-mt-24 space-y-8">
    {{-- Bintang Dekoratif Halus di Margin Desktop --}}
    <svg aria-hidden="true" class="pointer-events-none absolute -top-2 -left-10 hidden h-8 w-8 text-[#FF6600]/45 lg:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
        <path d="M12 2L14.4 9.6L22 12L14.4 14.4L12 22L9.6 14.4L2 12L9.6 9.6L12 2Z" />
    </svg>
    <svg aria-hidden="true" class="pointer-events-none absolute top-10 -right-8 hidden h-6 w-6 text-[#0082FF]/45 lg:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
        <path d="M12 2L14.4 9.6L22 12L14.4 14.4L12 22L9.6 14.4L2 12L9.6 9.6L12 2Z" />
    </svg>

    <x-section-heading
        badge="Tentang Kami"
        accent-word="Tentang"
        title="Biro TI"
        heading-id="judul-tentang"
        description="Biro Teknologi Informasi (Biro TI) adalah organisasi mahasiswa tingkat program studi yang berfokus pada pengembangan kompetensi rekayasa perangkat lunak, kaderisasi pengurus, dan pelayanan informasi terbuka."
    />

    {{-- 4 Kartu Statistik Bergaya Bento Berselang-Seling (khas hmifunsri.com) --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm transition-shadow hover:shadow-md dark:bg-[var(--surface)]">
            <div aria-hidden="true" class="h-1 w-full bg-[#FF6600]"></div>
            <div class="p-5">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#0B1F3A] text-[#FF7A1F]">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                    </svg>
                </span>
                <p class="font-mono-num mt-4 text-2xl font-extrabold text-[var(--navy)]">{{ $statistik['anggota'] }}+</p>
                <h3 class="mt-0.5 text-sm font-bold text-[var(--ink)]">Anggota Aktif</h3>
                <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)]">Pengurus dan kader aktif lintas angkatan program studi.</p>
            </div>
        </article>

        <article class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm transition-shadow hover:shadow-md dark:bg-[var(--surface)]">
            <div aria-hidden="true" class="h-1 w-full bg-[#0082FF]"></div>
            <div class="p-5">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#FF6600] text-white">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M2.5 3A1.5 1.5 0 0 0 1 4.5v4A1.5 1.5 0 0 0 2.5 10h6A1.5 1.5 0 0 0 10 8.5v-4A1.5 1.5 0 0 0 8.5 3h-6Zm11 2A1.5 1.5 0 0 0 12 6.5v7a1.5 1.5 0 0 0 1.5 1.5h4a1.5 1.5 0 0 0 1.5-1.5v-7A1.5 1.5 0 0 0 17.5 5h-4Zm-10 7A1.5 1.5 0 0 0 2 13.5v2A1.5 1.5 0 0 0 3.5 17h6a1.5 1.5 0 0 0 1.5-1.5v-2A1.5 1.5 0 0 0 9.5 12h-6Z" clip-rule="evenodd" />
                    </svg>
                </span>
                <p class="font-mono-num mt-4 text-2xl font-extrabold text-[var(--navy)]">{{ $statistik['divisi'] }}</p>
                <h3 class="mt-0.5 text-sm font-bold text-[var(--ink)]">Divisi Aktif</h3>
                <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)]">Unit kerja fungsional dari riset hingga publikasi.</p>
            </div>
        </article>

        <article class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm transition-shadow hover:shadow-md dark:bg-[var(--surface)]">
            <div aria-hidden="true" class="h-1 w-full bg-[#FF6600]"></div>
            <div class="p-5">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#0B1F3A] text-[#38BDF8]">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                    </svg>
                </span>
                <p class="font-mono-num mt-4 text-2xl font-extrabold text-[var(--navy)]">{{ $statistik['program'] }}+</p>
                <h3 class="mt-0.5 text-sm font-bold text-[var(--ink)]">Program Kerja</h3>
                <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)]">Inisiatif pelatihan, seminar, dan pengabdian kampus.</p>
            </div>
        </article>

        <article class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-sm transition-shadow hover:shadow-md dark:bg-[var(--surface)]">
            <div aria-hidden="true" class="h-1 w-full bg-[#0082FF]"></div>
            <div class="p-5">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-[#0082FF] text-white">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M13.92 3.845a1.936 1.936 0 0 1 3.46 1.19v9.93a1.936 1.936 0 0 1-3.46 1.19L10.95 12.5H7.25A3.25 3.25 0 0 1 4 9.25v-.5A3.25 3.25 0 0 1 7.25 5.5h3.7l2.97-1.655ZM6 14v1.75a1.75 1.75 0 1 0 3.5 0V14H6Z" />
                    </svg>
                </span>
                <p class="font-mono-num mt-4 text-2xl font-extrabold text-[var(--navy)]">{{ $statistik['pengumuman'] }}</p>
                <h3 class="mt-0.5 text-sm font-bold text-[var(--ink)]">Rilis Publik</h3>
                <p class="mt-1 text-xs leading-relaxed text-[var(--ink-muted)]">Pengumuman resmi terbuka yang dapat diakses mahasiswa.</p>
            </div>
        </article>
    </div>
</section>
