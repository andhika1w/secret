@extends('layouts.base')

@section('sidebar-dot', 'bg-[#0082FF]')

@section('sidebar-nav')
    <div class="space-y-4">
        <div>
            <p class="px-2.5 text-[10px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                Pengawasan &amp; Kegiatan
            </p>
            <nav aria-label="Menu pengawasan dan kegiatan" class="mt-1.5 space-y-1">
                <a
                    href="{{ route('dashboard.superadmin') }}"
                    @class([
                        'flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('dashboard*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! request()->routeIs('dashboard*'),
                    ])
                >
                    <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M9.293 2.293a1 1 0 0 1 1.414 0l7 7A1 1 0 0 1 17 11h-1v6a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-6H3a1 1 0 0 1-.707-1.707l7-7Z" clip-rule="evenodd" />
                    </svg>
                    <span class="min-w-0 flex-1 truncate">Dashboard</span>
                </a>

                <a
                    href="{{ route('absensi.index') }}"
                    @class([
                        'flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('absensi.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! request()->routeIs('absensi.*'),
                    ])
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                        </svg>
                        <span class="truncate">Presensi</span>
                    </span>
                    <span @class([
                        'shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold',
                        'bg-white/15 text-sky-200' => request()->routeIs('absensi.*'),
                        'bg-[var(--surface-muted)] text-[var(--ink-muted)]' => ! request()->routeIs('absensi.*'),
                    ])>
                        Pantau
                    </span>
                </a>

                <a
                    href="{{ route('agenda.index') }}"
                    @class([
                        'flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('agenda.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! request()->routeIs('agenda.*'),
                    ])
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                        </svg>
                        <span class="truncate">Agenda</span>
                    </span>
                </a>

                <a
                    href="{{ route('proker.index') }}"
                    @class([
                        'flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('proker.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! request()->routeIs('proker.*'),
                    ])
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 0 0 3 3.5v13A1.5 1.5 0 0 0 4.5 18h11a1.5 1.5 0 0 0 1.5-1.5V7.621a1.5 1.5 0 0 0-.44-1.06l-4.12-4.122A1.5 1.5 0 0 0 11.378 2H4.5Zm2.25 8.5a.75.75 0 0 0 0 1.5h6.5a.75.75 0 0 0 0-1.5h-6.5Zm0 3a.75.75 0 0 0 0 1.5h6.5a.75.75 0 0 0 0-1.5h-6.5Z" clip-rule="evenodd" />
                        </svg>
                        <span class="truncate">Proker &amp; LPJ</span>
                    </span>

                    @if (($navProkerAntreanCount ?? 0) > 0)
                        <span class="font-mono-num inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-md bg-[#FF6600] px-1.5 text-[10px] font-bold text-white">
                            {{ $navProkerAntreanCount }}
                        </span>
                    @endif
                </a>
            </nav>
        </div>

        <div class="border-t border-[var(--line)] pt-3.5">
            <p class="px-2.5 text-[10px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                Organisasi &amp; Akun
            </p>
            <nav aria-label="Menu organisasi dan akun" class="mt-1.5 space-y-1">
                <a
                    href="{{ route('anggota-divisi.index') }}"
                    @class([
                        'flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('anggota-divisi.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! request()->routeIs('anggota-divisi.*'),
                    ])
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM1.49 15.326a.78.78 0 0 1-.358-.442 3 3 0 0 1 4.308-3.516 6.484 6.484 0 0 0-1.905 3.959c-.023.222-.014.442.025.654a4.97 4.97 0 0 1-2.07-.655ZM16.44 15.98a4.97 4.97 0 0 0 2.07-.654.78.78 0 0 0 .357-.442 3 3 0 0 0-4.308-3.517 6.484 6.484 0 0 1 1.907 3.96 2.32 2.32 0 0 1-.026.654ZM18 8a2 2 0 1 1-4 0 2 2 0 0 1 4 0ZM5.304 16.19a.844.844 0 0 1-.277-.71 5 5 0 0 1 9.947 0 .843.843 0 0 1-.277.71A6.975 6.975 0 0 1 10 18a6.974 6.974 0 0 1-4.696-1.81Z" />
                        </svg>
                        <span class="truncate">Data Anggota &amp; Divisi</span>
                    </span>

                    @if (($navHapusAnggotaPendingCount ?? 0) > 0)
                        <span class="font-mono-num inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-md bg-[#FF6600] px-1.5 text-[10px] font-bold text-white">
                            {{ $navHapusAnggotaPendingCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('pengumuman.index') }}"
                    @class([
                        'flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('pengumuman.*') && ! request()->routeIs('pengumuman.publik.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! (request()->routeIs('pengumuman.*') && ! request()->routeIs('pengumuman.publik.*')),
                    ])
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M13.92 3.845a1.936 1.936 0 0 1 3.46 1.19v9.93a1.936 1.936 0 0 1-3.46 1.19L10.95 12.5H7.25A3.25 3.25 0 0 1 4 9.25v-.5A3.25 3.25 0 0 1 7.25 5.5h3.7l2.97-1.655ZM6 14v1.75a1.75 1.75 0 1 0 3.5 0V14H6Z" />
                        </svg>
                        <span class="truncate">Pengumuman</span>
                    </span>

                    @if (($navPengumumanBelumDibacaCount ?? 0) > 0)
                        <span class="font-mono-num inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-md bg-[#FF6600] px-1.5 text-[10px] font-bold text-white">
                            {{ $navPengumumanBelumDibacaCount }}
                        </span>
                    @endif
                </a>

                <a
                    href="{{ route('arsip-dokumen.index') }}"
                    @class([
                        'flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('arsip-dokumen.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! request()->routeIs('arsip-dokumen.*'),
                    ])
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M2 3a1 1 0 0 0-1 1v1a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V4a1 1 0 0 0-1-1H2Z" />
                            <path fill-rule="evenodd" d="M2 7.5h16l-.811 7.71a2 2 0 0 1-1.99 1.79H4.802a2 2 0 0 1-1.99-1.79L2 7.5ZM7 11a1 1 0 0 1 1-1h4a1 1 0 1 1 0 2H8a1 1 0 0 1-1-1Z" clip-rule="evenodd" />
                        </svg>
                        <span class="truncate">Arsip Dokumen</span>
                    </span>
                </a>

                <a
                    href="{{ route('konten-publik.index') }}"
                    @class([
                        'flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('konten-publik.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! request()->routeIs('konten-publik.*'),
                    ])
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M2 4.25A2.25 2.25 0 0 1 4.25 2h11.5A2.25 2.25 0 0 1 18 4.25v11.5A2.25 2.25 0 0 1 15.75 18H4.25A2.25 2.25 0 0 1 2 15.75V4.25Zm4.03 6.28a.75.75 0 0 0-1.06-1.06L4.97 9.47a.75.75 0 0 0 0 1.06l2 2a.75.75 0 0 0 1.06-1.06l-2-2Zm2.97-1.78a.75.75 0 0 1 .75-.75h4.5a.75.75 0 0 1 0 1.5h-4.5a.75.75 0 0 1-.75-.75Zm0 3.5a.75.75 0 0 1 .75-.75h4.5a.75.75 0 0 1 0 1.5h-4.5a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
                        </svg>
                        <span class="truncate">Konten Publik</span>
                    </span>
                </a>

                <a
                    href="{{ route('profil.edit') }}"
                    @class([
                        'flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-xs font-semibold no-underline transition-colors',
                        'bg-[#0B1F3A] text-white shadow-2xs' => request()->routeIs('profil.*'),
                        'text-[var(--ink-muted)] hover:bg-[var(--bg)] hover:text-[var(--ink)]' => ! request()->routeIs('profil.*'),
                    ])
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-5.5-2.5a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0ZM10 12a5.99 5.99 0 0 0-4.793 2.39A6.483 6.483 0 0 0 10 16.5a6.483 6.483 0 0 0 4.793-2.11A5.99 5.99 0 0 0 10 12Z" clip-rule="evenodd" />
                        </svg>
                        <span class="truncate">Profil Saya</span>
                    </span>
                </a>
            </nav>
        </div>
    </div>
@endsection
