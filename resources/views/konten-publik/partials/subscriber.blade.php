<section class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
        <div>
            <h2 class="text-base font-bold text-[var(--ink)]">Daftar Pelanggan Buletin (Newsletter)</h2>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Alamat surel pengunjung yang mendaftar melalui formulir buletin di halaman Beranda.
            </p>
        </div>

        <a
            href="{{ route('konten-publik.subscriber.ekspor') }}"
            class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[#0060BF] no-underline transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
        >
            <span>Ekspor Excel (.xlsx)</span>
        </a>
    </div>

    @if ($daftarSubscriber->isEmpty())
        <p class="py-10 text-center text-sm text-[var(--ink-muted)]">
            Belum ada alamat surel yang berlangganan buletin.
        </p>
    @else
        <div class="mt-5 overflow-x-auto">
            <table class="w-full min-w-[540px] text-left text-xs">
                <thead>
                    <tr class="border-b border-[var(--line)] text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                        <th class="px-3 py-3">No</th>
                        <th class="px-3 py-3">Alamat Surel</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Waktu Berlangganan</th>
                        <th class="px-3 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--line)]/70">
                    @foreach ($daftarSubscriber as $index => $subscriber)
                        <tr class="hover:bg-[var(--bg)]/50">
                            <td class="font-mono-num px-3 py-3 text-[var(--ink-muted)]">{{ $index + 1 }}</td>
                            <td class="font-mono-num px-3 py-3 font-semibold text-[var(--navy)]">{{ $subscriber->email }}</td>
                            <td class="px-3 py-3">
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $subscriber->aktif,
                                    'bg-slate-200 text-slate-700' => ! $subscriber->aktif,
                                ])>
                                    {{ $subscriber->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="font-mono-num px-3 py-3 text-[var(--ink-muted)]">
                                {{ $subscriber->berlangganan_pada?->format('d M Y, H:i') ?? '-' }}
                            </td>
                            <td class="px-3 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <form method="POST" action="{{ route('konten-publik.subscriber.toggle', $subscriber) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                                        >
                                            {{ $subscriber->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('konten-publik.subscriber.destroy', $subscriber) }}" onsubmit="return confirm('Hapus pelanggan buletin ini secara permanen?')">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 cursor-pointer items-center rounded-lg border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
