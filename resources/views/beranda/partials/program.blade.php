<section id="program" aria-labelledby="judul-program" class="scroll-mt-24 space-y-8">
    <x-section-heading
        badge="Program Kerja"
        accent-word="Program"
        title="Unggulan"
        heading-id="judul-program"
        description="Rangkaian agenda strategis tiap divisi untuk pengembangan keilmuan, kaderisasi, dan pengabdian mahasiswa."
    />

    @if ($daftarProgram->isEmpty())
        <div class="rounded-2xl border border-dashed border-[var(--line)] bg-white p-10 text-center text-sm text-[var(--ink-muted)] dark:bg-[var(--surface)]">
            Belum ada program kerja yang ditampilkan saat ini.
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($daftarProgram as $program)
                <x-card tag="article" :gradient="true" class="flex flex-col justify-between">
                    <div class="p-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge variant="biru">{{ $program->kategori }}</x-badge>
                            @if ($program->divisi)
                                <x-badge variant="oranye">{{ $program->divisi->nama }}</x-badge>
                            @endif
                            <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">
                                {{ $program->periode }}
                            </span>
                        </div>

                        <h3 class="mt-3 text-base font-bold text-[var(--ink)]">
                            {{ $program->judul }}
                        </h3>

                        <p class="mt-1.5 line-clamp-3 text-xs leading-relaxed text-[var(--ink-muted)] sm:text-sm">
                            {{ $program->ringkasan }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-2 border-t border-[var(--line)] bg-[var(--bg)]/45 px-5 py-3 text-xs">
                        <span @class([
                            'inline-flex items-center gap-1.5 font-semibold',
                            'text-emerald-700 dark:text-emerald-400' => $program->status === 'berjalan',
                            'text-[var(--accent-text)]' => $program->status === 'terjadwal',
                            'text-[var(--ink-muted)]' => $program->status === 'selesai',
                        ])>
                            <span aria-hidden="true" @class([
                                'h-2 w-2 rounded-full',
                                'bg-emerald-500' => $program->status === 'berjalan',
                                'bg-[#0082FF]' => $program->status === 'terjadwal',
                                'bg-slate-400' => $program->status === 'selesai',
                            ])></span>
                            {{ $program->labelStatus() }}
                        </span>

                        <a href="{{ route('program.index', ['kategori' => $program->kategori]) }}" class="font-semibold text-[var(--accent-text)] no-underline hover:underline">
                            Detail Program &rarr;
                        </a>
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="flex justify-center">
            <x-btn-primary :href="route('program.index')" class="h-11 px-6">
                Lihat Semua Program Kerja &rarr;
            </x-btn-primary>
        </div>
    @endif
</section>
