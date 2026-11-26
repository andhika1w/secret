<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk &mdash; Portal Organisasi &amp; Biro</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-biro-ti.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative flex min-h-dvh flex-col justify-center overflow-x-hidden bg-[var(--bg)] px-4 py-10 sm:px-6">
    {{-- Latar halus beraksen biru kampus --}}
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute -top-36 left-1/2 h-[28rem] w-[48rem] -translate-x-1/2 rounded-full bg-[var(--accent)]/10 blur-3xl"></div>
        <div class="absolute -bottom-32 right-0 h-72 w-72 rounded-full bg-[var(--navy)]/6 blur-3xl"></div>
    </div>

    <main class="mx-auto w-full max-w-[420px]">
        <section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--surface)] shadow-[0_24px_60px_-24px_rgba(11,31,58,0.22)]">
            <div class="h-1.5 w-full bg-gradient-to-r from-[var(--navy)] via-[var(--accent)] to-[#38bdf8]"></div>

            <div class="p-7 sm:p-9">
                <div class="text-center">
                    <div class="mx-auto inline-flex rounded-full p-1 ring-4 ring-[var(--accent-soft)]">
                        <img
                            src="{{ asset('images/logo-biro-ti.jpg') }}"
                            alt="Logo Biro TI"
                            class="h-32 w-32 rounded-full border border-[var(--line)] bg-white object-cover"
                        >
                    </div>
                    <h1 class="mt-5 text-2xl font-bold tracking-tight text-[var(--navy)]">
                        LOGIN
                    </h1>
                </div>

                @if ($errors->any())
                    <div role="alert" class="mt-5 flex items-start gap-2.5 rounded-xl border border-[var(--danger)]/25 bg-[var(--danger-soft)] px-3.5 py-3 text-sm text-[var(--danger)]">
                        <svg aria-hidden="true" class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                        </svg>
                        <div>
                            <p class="font-semibold leading-snug">Gagal masuk</p>
                            <ul class="mt-0.5 space-y-0.5 text-xs">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form id="login-form" method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                    @csrf

                    <div>
                        <label for="identitas" class="block text-sm font-semibold text-[var(--ink)]">
                            Email atau NIM
                        </label>
                        <div class="relative mt-1.5">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[var(--ink-muted)]">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3.465 14.493a1.23 1.23 0 0 0 .41 1.412A9.957 9.957 0 0 0 10 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 0 0-13.074.003Z" />
                                </svg>
                            </span>
                            <input
                                id="identitas"
                                name="identitas"
                                type="text"
                                value="{{ old('identitas') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Gmail Atau NIM"
                                @class([
                                    'block h-11 w-full rounded-xl border bg-[var(--bg)]/55 pr-4 pl-10 text-sm text-[var(--ink)] placeholder:text-[var(--ink-muted)]/60 transition-colors focus:bg-white focus:ring-2 focus:ring-[var(--accent)]/25 focus:outline-none',
                                    'border-[var(--danger)] focus:border-[var(--danger)]' => $errors->has('identitas'),
                                    'border-[var(--line)] focus:border-[var(--accent)]' => ! $errors->has('identitas'),
                                ])
                            >
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-semibold text-[var(--ink)]">
                            Kata Sandi
                        </label>
                        <div class="relative mt-1.5">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[var(--ink-muted)]">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                                </svg>
                            </span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="block h-11 w-full rounded-xl border border-[var(--line)] bg-[var(--bg)]/55 pr-11 pl-10 text-sm text-[var(--ink)] placeholder:text-[var(--ink-muted)]/60 transition-colors focus:border-[var(--accent)] focus:bg-white focus:ring-2 focus:ring-[var(--accent)]/25 focus:outline-none"
                            >
                            <button
                                type="button"
                                id="toggle-password"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex w-11 cursor-pointer items-center justify-center rounded-r-xl text-[var(--ink-muted)] transition-colors hover:text-[var(--accent-text)]"
                            >
                                <svg id="icon-eye" aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z" />
                                    <path fill-rule="evenodd" d="M.664 10.59a1.651 1.651 0 0 1 0-1.186A10.004 10.004 0 0 1 10 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0 1 10 17c-4.257 0-7.893-2.66-9.336-6.41ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd" />
                                </svg>
                                <svg id="icon-eye-off" aria-hidden="true" class="hidden h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M3.28 2.22a.75.75 0 0 0-1.06 1.06l14.5 14.5a.75.75 0 1 0 1.06-1.06l-1.745-1.745a10.029 10.029 0 0 0 3.3-4.38 1.651 1.651 0 0 0 0-1.185A10.004 10.004 0 0 0 9.999 3a9.956 9.956 0 0 0-4.744 1.194L3.28 2.22ZM7.752 6.69l1.092 1.092a2.5 2.5 0 0 1 3.374 3.373l1.091 1.092a4 4 0 0 0-5.557-5.557Z" clip-rule="evenodd" />
                                    <path d="m10.748 13.93 2.523 2.523a9.987 9.987 0 0 1-3.27.547c-4.258 0-7.894-2.66-9.337-6.41a1.651 1.651 0 0 1 0-1.186A10.007 10.007 0 0 1 2.839 6.02L6.07 9.252a4 4 0 0 0 4.678 4.678Z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label for="remember" class="flex cursor-pointer items-center gap-2 text-sm text-[var(--ink-muted)] select-none">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                class="h-4 w-4 rounded border-[var(--line)] accent-[var(--accent)]"
                            >
                            <span>Ingat sesi saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        id="submit-btn"
                        class="btn-primary flex h-11 w-full cursor-pointer items-center justify-center gap-2 px-4 text-sm font-semibold shadow-[0_10px_24px_-8px_rgba(0,130,255,0.55)] disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <span id="submit-label">Masuk ke Portal</span>
                        <svg id="submit-arrow" aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                        </svg>
                        <svg id="submit-spinner" aria-hidden="true" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8V0C5.373 0 0 5.373 0 12h4Z"></path>
                        </svg>
                    </button>
                </form>

                <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-[var(--line)]/70 bg-[var(--surface-muted)]/75 px-3.5 py-3 text-xs leading-relaxed text-[var(--ink-muted)]">
                    <svg aria-hidden="true" class="mt-0.5 h-4 w-4 shrink-0 text-[var(--accent-text)]" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-7-4a1 1 0 1 1-2 0 1 1 0 0 1 2 0ZM9 9a.75.75 0 0 0 0 1.5h.253a.25.25 0 0 1 .244.304l-.459 2.066A1.75 1.75 0 0 0 10.747 15H11a.75.75 0 0 0 0-1.5h-.253a.25.25 0 0 1-.244-.304l.459-2.066A1.75 1.75 0 0 0 9.253 9H9Z" clip-rule="evenodd" />
                    </svg>
                    <p>
                        <span class="font-semibold text-[var(--navy)]">Lupa sandi atau baru serah terima jabatan?</span>
                        Hubungi Ketua atau Sekretaris BHP untuk pemulihan akun.
                    </p>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('password');
            const toggleButton = document.getElementById('toggle-password');
            const eyeIcon = document.getElementById('icon-eye');
            const eyeOffIcon = document.getElementById('icon-eye-off');
            const loginForm = document.getElementById('login-form');
            const submitButton = document.getElementById('submit-btn');
            const submitLabel = document.getElementById('submit-label');
            const submitArrow = document.getElementById('submit-arrow');
            const submitSpinner = document.getElementById('submit-spinner');

            if (toggleButton && passwordInput) {
                toggleButton.addEventListener('click', function () {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    toggleButton.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                    toggleButton.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                    eyeIcon?.classList.toggle('hidden', isHidden);
                    eyeOffIcon?.classList.toggle('hidden', !isHidden);
                });
            }

            if (loginForm && submitButton) {
                loginForm.addEventListener('submit', function () {
                    submitButton.disabled = true;
                    if (submitLabel) {
                        submitLabel.textContent = 'Memproses...';
                    }
                    submitArrow?.classList.add('hidden');
                    submitSpinner?.classList.remove('hidden');
                });
            }
        });
    </script>
</body>
</html>
