<!DOCTYPE html>
<html lang="id" class="publik-site">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk Portal &mdash; Biro TI</title>
    <meta name="description" content="Masuk ke portal internal Biro TI menggunakan email resmi atau NIM terdaftar.">
    <meta name="theme-color" content="#0B1F3A">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-biro-ti.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    </noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        (function () {
            const pref = localStorage.getItem('biro_tema');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const useDark = pref === 'dark' || (pref === null && prefersDark);
            document.documentElement.classList.toggle('dark', useDark);
            document.documentElement.classList.toggle('light', !useDark);
        })();
    </script>
</head>
<body class="flex min-h-dvh flex-col bg-[var(--bg)] text-[var(--ink)] antialiased">
    <a
        href="#form-masuk"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-[#0082FF] focus:px-4 focus:py-2 focus:text-xs focus:font-semibold focus:text-white"
    >
        Lewati ke formulir masuk
    </a>

    {{-- Konten Utama Terpusat --}}
    <main id="form-masuk" class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6 sm:py-14">
        <div class="w-full max-w-[420px]">
            <section
                aria-labelledby="judul-masuk"
                class="overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--surface)] shadow-[0_1px_2px_rgba(11,31,58,0.04),0_14px_34px_-16px_rgba(11,31,58,0.12)]"
            >
                <div class="p-7 sm:p-8">
                    <div class="flex flex-col items-center text-center">
                        <img
                            src="{{ asset('images/logo-biro-ti.png') }}"
                            alt="Logo Biro TI"
                            width="56"
                            height="56"
                            decoding="async"
                            class="h-14 w-14 object-contain"
                        >
                        <h1 id="judul-masuk" class="mt-4 text-xl font-bold tracking-[-0.02em] text-[var(--navy)]">
                            BIRO TI
                        </h1>
                        <p class="mt-1 text-xs text-[var(--ink-muted)]">
                            Masuk dengan email atau NIM terdaftar.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div
                            id="ringkasan-galat"
                            role="alert"
                            tabindex="-1"
                            aria-labelledby="judul-galat-masuk"
                            class="mt-5 rounded-xl border border-[var(--danger)]/25 bg-[var(--danger-soft)] px-3.5 py-3 text-xs text-[var(--danger)]"
                        >
                            <p id="judul-galat-masuk" class="font-semibold">
                                Tidak dapat masuk. Periksa kembali data berikut:
                            </p>
                            <ul class="mt-1.5 list-disc space-y-1 pl-4">
                                @foreach ($errors->keys() as $field)
                                    @foreach ($errors->get($field) as $pesan)
                                        <li>
                                            <a href="#{{ $field === 'password' ? 'password' : 'identitas' }}" class="underline hover:no-underline">
                                                {{ $pesan }}
                                            </a>
                                        </li>
                                    @endforeach
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('login.store') }}"
                        x-data="{ tampilSandi: false, memproses: false }"
                        @submit="memproses = true"
                        class="mt-6 space-y-4"
                    >
                        @csrf

                        <div>
                            <label for="identitas" class="block text-[13px] font-semibold text-[var(--ink)]">
                                Email atau NIM
                            </label>
                            <input
                                id="identitas"
                                name="identitas"
                                type="text"
                                value="{{ old('identitas') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Contoh: nama@biro.ac.id atau f11.2024.00012"
                                @if ($errors->has('identitas'))
                                    aria-invalid="true"
                                    aria-describedby="identitas-error"
                                @endif
                                @class([
                                    'mt-1.5 block h-11 w-full rounded-xl border bg-[var(--surface)] px-3.5 text-sm text-[var(--ink)] placeholder:text-[var(--ink-muted)]/55 transition-colors focus:outline-none focus:ring-3',
                                    'border-[var(--danger)] focus:border-[var(--danger)] focus:ring-[var(--danger)]/15' => $errors->has('identitas'),
                                    'border-[var(--line)] focus:border-[#0082FF] focus:ring-[#0082FF]/15' => ! $errors->has('identitas'),
                                ])
                            >
                            @error('identitas')
                                <p id="identitas-error" class="mt-1.5 text-xs font-medium text-[var(--danger)]">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-[13px] font-semibold text-[var(--ink)]">
                                Kata Sandi
                            </label>
                            <div class="relative mt-1.5">
                                <input
                                    id="password"
                                    name="password"
                                    :type="tampilSandi ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    @if ($errors->has('password'))
                                        aria-invalid="true"
                                        aria-describedby="password-error"
                                    @endif
                                    @class([
                                        'block h-11 w-full rounded-xl border bg-[var(--surface)] pr-12 pl-3.5 text-sm text-[var(--ink)] placeholder:text-[var(--ink-muted)]/55 transition-colors focus:outline-none focus:ring-3',
                                        'border-[var(--danger)] focus:border-[var(--danger)] focus:ring-[var(--danger)]/15' => $errors->has('password'),
                                        'border-[var(--line)] focus:border-[#0082FF] focus:ring-[#0082FF]/15' => ! $errors->has('password'),
                                    ])
                                >
                                <button
                                    type="button"
                                    @click="tampilSandi = ! tampilSandi"
                                    :aria-pressed="tampilSandi.toString()"
                                    :aria-label="tampilSandi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    class="absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-r-xl text-[var(--ink-muted)] transition-colors hover:text-[var(--ink)]"
                                >
                                    <svg x-show="!tampilSandi" aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />
                                        <path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd" />
                                    </svg>
                                    <svg x-show="tampilSandi" x-cloak aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l14.5 14.5a.75.75 0 1 0 1.06-1.06l-1.745-1.745a10.029 10.029 0 0 0 3.3-4.38 1.651 1.651 0 0 0 0-1.185A10.004 10.004 0 0 0 9.999 3a9.956 9.956 0 0 0-4.744 1.194L3.28 2.22ZM7.752 6.69l1.092 1.092a2.5 2.5 0 0 1 3.374 3.373l1.091 1.092a4 4 0 0 0-5.557-5.557Z" clip-rule="evenodd" />
                                        <path d="m10.748 13.93 2.523 2.523a9.987 9.987 0 0 1-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 0 1 0-1.186A10.007 10.007 0 0 1 2.839 6.02L6.07 9.252a4 4 0 0 0 4.678 4.678Z" />
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" class="mt-1.5 text-xs font-medium text-[var(--danger)]">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <div class="pt-0.5">
                            <label for="remember" class="inline-flex min-h-10 cursor-pointer items-center gap-2 text-[13px] text-[var(--ink-muted)] select-none">
                                <input
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    @checked(old('remember'))
                                    class="h-4 w-4 rounded border-[var(--line)] accent-[#0B1F3A] dark:accent-[#0082FF]"
                                >
                                <span>Ingat sesi saya</span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            :disabled="memproses"
                            class="inline-flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#0B1F3A] px-4 text-sm font-semibold text-white shadow-[0_1px_2px_rgba(11,31,58,0.2)] transition-colors hover:bg-[#132E52] disabled:cursor-not-allowed disabled:opacity-70 dark:bg-[#0082FF] dark:hover:bg-[#006AD1]"
                        >
                            <span x-text="memproses ? 'Memproses...' : 'Masuk'">Masuk</span>
                            <svg x-show="memproses" x-cloak aria-hidden="true" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                            </svg>
                        </button>
                    </form>
                </div>

                {{-- Bilah Bantuan Terintegrasi di Dasar Kartu --}}
                <div class="border-t border-[var(--line)] bg-[var(--bg)]/65 px-7 py-4 text-xs leading-relaxed text-[var(--ink-muted)] sm:px-8">
                    Lupa kata sandi atau baru serah terima jabatan? Hubungi
                    <span class="font-semibold text-[var(--ink)]">Ketua</span> atau
                    <span class="font-semibold text-[var(--ink)]">Sekretaris BHP</span>.
                </div>
            </section>
        </div>
    </main>

    {{-- Footer Tipis Penjangkar Bawah --}}
    <footer class="border-t border-[var(--line)] bg-[var(--surface)]/70">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4 text-xs text-[var(--ink-muted)] sm:px-6">
            <span>&copy; {{ now()->year }} Biro TI &mdash; Fakultas Ilmu Komputer</span>
            <nav aria-label="Tautan publik" class="flex items-center gap-5">
                <a href="{{ route('beranda') }}" class="no-underline transition-colors hover:text-[var(--ink)]">Beranda</a>
                <a href="{{ route('program.index') }}" class="no-underline transition-colors hover:text-[var(--ink)]">Program Kerja</a>
                <a href="{{ route('pengumuman.publik.index') }}" class="no-underline transition-colors hover:text-[var(--ink)]">Pengumuman Publik</a>
            </nav>
        </div>
    </footer>

    @if ($errors->any())
        <script>
            document.getElementById('ringkasan-galat')?.focus();
        </script>
    @endif
</body>
</html>
