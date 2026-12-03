{{-- Kartu Buletin Tertanam di Bagian Atas Footer Deep Navy (khas hmifunsri.com) --}}
<section id="newsletter" aria-labelledby="judul-newsletter" class="scroll-mt-24 rounded-2xl border border-white/15 bg-white/8 p-6 text-center backdrop-blur-xs sm:p-8">
    <h2 id="judul-newsletter" class="text-xl font-extrabold tracking-tight text-[#FF7A1F] sm:text-2xl">
        Tetap Terhubung dengan Biro TI
    </h2>
    <p class="mx-auto mt-1.5 max-w-xl text-xs leading-relaxed text-sky-100/85 sm:text-sm">
        Daftarkan alamat surel Anda untuk menerima kabar pengumuman terbaru, pembukaan program kerja, dan informasi rekrutmen pengurus.
    </p>

    @if (session('status_langganan'))
        <div role="status" class="mx-auto mt-4 max-w-lg rounded-xl border border-emerald-400/40 bg-emerald-500/15 px-4 py-2.5 text-xs font-semibold text-emerald-200">
            {{ session('status_langganan') }}
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('subscribe.store') }}"
        aria-label="Formulir berlangganan buletin organisasi"
        class="mx-auto mt-5 flex max-w-lg flex-col gap-2.5 sm:flex-row sm:items-start"
    >
        @csrf
        <div class="w-full text-left">
            <input
                id="email_langganan"
                name="email"
                type="email"
                required
                autocomplete="email"
                value="{{ old('email') }}"
                placeholder="Masukkan alamat surel kamu"
                aria-label="Alamat surel untuk berlangganan"
                @if ($errors->has('email')) aria-invalid="true" @endif
                @class([
                    'h-11 w-full rounded-xl border bg-white/10 px-4 text-sm text-white placeholder:text-sky-200/60 focus:bg-white/15 focus:outline-none',
                    'border-rose-400 focus:border-rose-300' => $errors->has('email'),
                    'border-[#FF6600]/40 focus:border-[#FF7A1F]' => ! $errors->has('email'),
                ])
            >
            @error('email')
                <p role="alert" class="mt-1.5 text-xs font-medium text-rose-300">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <button
            type="submit"
            class="inline-flex h-11 shrink-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#FF6600] px-5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-[#E55B00] sm:text-sm"
        >
            <span>Berlangganan</span>
            <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                <path d="M3.105 2.288a.75.75 0 0 0-.826.95l1.414 4.926A1.5 1.5 0 0 0 5.135 9.25h6.115a.75.75 0 0 1 0 1.5H5.135a1.5 1.5 0 0 0-1.442 1.086l-1.414 4.926a.75.75 0 0 0 .826.95 28.897 28.897 0 0 0 15.293-7.155.75.75 0 0 0 0-1.114A28.897 28.897 0 0 0 3.105 2.288Z" />
            </svg>
        </button>
    </form>
</section>
