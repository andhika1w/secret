@php
    $diKontenPublik = request()->routeIs('konten-publik.*');
    $subItems = [
        ['label' => 'Ringkasan Konten', 'route' => 'konten-publik.index', 'aktif' => request()->routeIs('konten-publik.index')],
        ['label' => 'Kelola Buku', 'route' => 'konten-publik.buku.index', 'aktif' => request()->routeIs('konten-publik.buku.*')],
        ['label' => 'Pengaturan Situs', 'route' => 'konten-publik.situs.edit', 'aktif' => request()->routeIs('konten-publik.situs.*')],
        ['label' => 'Visi & Misi', 'route' => 'konten-publik.visi-misi.index', 'aktif' => request()->routeIs('konten-publik.visi-misi.*')],
        ['label' => 'Pengurus Inti', 'route' => 'konten-publik.pengurus-inti.index', 'aktif' => request()->routeIs('konten-publik.pengurus-inti.*')],
        ['label' => 'Galeri Kegiatan', 'route' => 'konten-publik.galeri.index', 'aktif' => request()->routeIs('konten-publik.galeri.*')],
    ];
@endphp

<div x-data="{ terbuka: {{ $diKontenPublik ? 'true' : 'false' }} }" class="space-y-1">
    <button
        type="button"
        @click="terbuka = ! terbuka"
        :aria-expanded="terbuka.toString()"
        @class([
            'flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-xs font-semibold transition-colors',
            'bg-[#0B1F3A] text-white shadow-2xs' => $diKontenPublik,
            'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! $diKontenPublik,
        ])
    >
        <span class="flex min-w-0 items-center gap-2.5">
            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M2 4.25A2.25 2.25 0 0 1 4.25 2h11.5A2.25 2.25 0 0 1 18 4.25v11.5A2.25 2.25 0 0 1 15.75 18H4.25A2.25 2.25 0 0 1 2 15.75V4.25Zm4.03 6.28a.75.75 0 0 0-1.06-1.06L4.97 9.47a.75.75 0 0 0 0 1.06l2 2a.75.75 0 0 0 1.06-1.06l-2-2Zm2.97-1.78a.75.75 0 0 1 .75-.75h4.5a.75.75 0 0 1 0 1.5h-4.5a.75.75 0 0 1-.75-.75Zm0 3.5a.75.75 0 0 1 .75-.75h4.5a.75.75 0 0 1 0 1.5h-4.5a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
            </svg>
            <span class="truncate">Konten Publik</span>
        </span>
        <svg
            aria-hidden="true"
            class="h-3.5 w-3.5 shrink-0 transition-transform duration-150"
            :class="terbuka ? 'rotate-180' : ''"
            viewBox="0 0 20 20"
            fill="currentColor"
        >
            <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
        </svg>
    </button>

    <div
        x-show="terbuka"
        @if (! $diKontenPublik) x-cloak @endif
        class="ml-3.5 space-y-0.5 border-l border-[var(--line)] pl-2.5"
    >
        @foreach ($subItems as $sub)
            <a
                href="{{ route($sub['route']) }}"
                @class([
                    'block rounded-md px-2.5 py-1.5 text-[11px] font-semibold no-underline transition-colors',
                    'bg-[#E6F2FF] text-[#0060BF]' => $sub['aktif'],
                    'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! $sub['aktif'],
                ])
            >
                {{ $sub['label'] }}
            </a>
        @endforeach
    </div>
</div>
