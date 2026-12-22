@extends('layouts.app')

@section('title', 'Pengaturan Situs Publik')

@section('content')
    <div x-data="{ bagian: {{ \Illuminate\Support\Js::from($bagianAktif) }} }" class="space-y-6">
        {{-- Header Modul --}}
        <header class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#0B1F3A] px-4 py-2.5 text-white sm:px-6">
                <div class="flex items-center gap-2">
                    <span class="rounded bg-[#0082FF]/25 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-sky-200 ring-1 ring-inset ring-sky-300/30">
                        Situs Publik
                    </span>
                    <span class="text-xs font-medium text-slate-300">Identitas, Hero, Statistik &amp; Kontak</span>
                </div>
                <a href="{{ route('beranda') }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-sky-200 no-underline hover:text-white">
                    Pratinjau Beranda &#8599;
                </a>
            </div>

            <div class="flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h1 class="text-xl font-bold tracking-tight text-[var(--navy)] sm:text-2xl">Pengaturan Situs Publik</h1>
                    <p class="mt-1 text-xs text-[var(--ink-muted)] sm:text-sm">
                        Perubahan langsung diperbarui di halaman Beranda, footer, dan halaman Profil Pengurus.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a href="{{ route('konten-publik.visi-misi.index') }}" class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]">
                        Visi &amp; Misi &rarr;
                    </a>
                    <a href="{{ route('konten-publik.galeri.index') }}" class="inline-flex h-9 items-center rounded-lg border border-[var(--line)] bg-white px-3.5 text-xs font-semibold text-[var(--ink)] no-underline hover:border-[#0082FF] hover:text-[#0060BF]">
                        Galeri Kegiatan &rarr;
                    </a>
                </div>
            </div>
        </header>

        {{-- Tab Bagian Pengaturan --}}
        <nav aria-label="Bagian pengaturan situs" class="flex flex-wrap gap-2 rounded-xl border border-[var(--line)] bg-white p-1.5 shadow-2xs">
            @foreach ([
                'hero' => 'Hero & Identitas',
                'tentang' => 'Tentang & Statistik',
                'kontak' => 'Kontak & Sosmed',
                'profil' => 'Hero Halaman Profil',
            ] as $key => $label)
                <button
                    type="button"
                    @click="bagian = '{{ $key }}'"
                    class="cursor-pointer rounded-lg px-3.5 py-2 text-xs font-bold transition-colors"
                    :class="bagian === '{{ $key }}' ? 'bg-[#0B1F3A] text-white' : 'text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]'"
                >
                    {{ $label }}
                </button>
            @endforeach
        </nav>

        {{-- 1. HERO & IDENTITAS --}}
        <section x-show="bagian === 'hero'" @if ($bagianAktif !== 'hero') x-cloak @endif class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
            <div class="border-b border-[var(--line)] px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-[var(--navy)]">Identitas Organisasi &amp; Hero Beranda</h2>
                <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Mengatur nama brand di navbar/footer, tagline, judul utama hero, teks berjalan (marquee), dan gambar latar.</p>
            </div>

            <form method="POST" action="{{ route('konten-publik.situs.update') }}" enctype="multipart/form-data" class="space-y-5 p-5 sm:p-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="bagian" value="hero">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="situs_nama" class="field-label">Nama Organisasi (Navbar &amp; Footer)</label>
                        <input id="situs_nama" name="situs_nama" type="text" maxlength="80" value="{{ old('situs_nama', $situs['situs_nama']) }}" class="field-input">
                    </div>
                    <div>
                        <label for="situs_tagline" class="field-label">Tagline Singkat</label>
                        <input id="situs_tagline" name="situs_tagline" type="text" maxlength="120" value="{{ old('situs_tagline', $situs['situs_tagline']) }}" class="field-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="situs_footer_deskripsi" class="field-label">Deskripsi Singkat di Footer</label>
                        <textarea id="situs_footer_deskripsi" name="situs_footer_deskripsi" rows="2" maxlength="400" class="field-textarea">{{ old('situs_footer_deskripsi', $situs['situs_footer_deskripsi']) }}</textarea>
                    </div>
                </div>

                <div class="grid gap-4 border-t border-[var(--line)] pt-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="situs_hero_badge" class="field-label">Teks Badge Atas Hero</label>
                        <input id="situs_hero_badge" name="situs_hero_badge" type="text" maxlength="100" value="{{ old('situs_hero_badge', $situs['situs_hero_badge']) }}" class="field-input">
                    </div>
                    <div>
                        <label for="situs_hero_judul_aksen" class="field-label">Judul Baris 1 (Warna Oranye)</label>
                        <input id="situs_hero_judul_aksen" name="situs_hero_judul_aksen" type="text" maxlength="80" value="{{ old('situs_hero_judul_aksen', $situs['situs_hero_judul_aksen']) }}" class="field-input">
                    </div>
                    <div>
                        <label for="situs_hero_judul_utama" class="field-label">Judul Baris 2 (Putih)</label>
                        <input id="situs_hero_judul_utama" name="situs_hero_judul_utama" type="text" maxlength="80" value="{{ old('situs_hero_judul_utama', $situs['situs_hero_judul_utama']) }}" class="field-input">
                    </div>
                    <div>
                        <label for="situs_hero_judul_italic" class="field-label">Kata Aksen Miring (Biru Muda)</label>
                        <input id="situs_hero_judul_italic" name="situs_hero_judul_italic" type="text" maxlength="80" value="{{ old('situs_hero_judul_italic', $situs['situs_hero_judul_italic']) }}" class="field-input">
                    </div>
                    <div>
                        <label for="situs_hero_judul_akhir" class="field-label">Judul Baris 3 (Putih)</label>
                        <input id="situs_hero_judul_akhir" name="situs_hero_judul_akhir" type="text" maxlength="80" value="{{ old('situs_hero_judul_akhir', $situs['situs_hero_judul_akhir']) }}" class="field-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="situs_hero_deskripsi" class="field-label">Paragraf Deskripsi Hero</label>
                        <textarea id="situs_hero_deskripsi" name="situs_hero_deskripsi" rows="3" maxlength="400" class="field-textarea">{{ old('situs_hero_deskripsi', $situs['situs_hero_deskripsi']) }}</textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="situs_hero_marquee" class="field-label">Teks Watermark Berjalan (Marquee)</label>
                        <input id="situs_hero_marquee" name="situs_hero_marquee" type="text" maxlength="200" value="{{ old('situs_hero_marquee', $situs['situs_hero_marquee']) }}" class="field-input font-mono-num">
                    </div>
                </div>

                <div class="grid gap-4 border-t border-[var(--line)] pt-5 md:grid-cols-[240px_minmax(0,1fr)] md:items-center">
                    <div class="overflow-hidden rounded-lg border border-[var(--line)] bg-[#0B1F3A]">
                        <img src="{{ $heroGambarUrl }}" alt="Pratinjau latar hero beranda" class="aspect-[16/9] w-full object-cover">
                    </div>
                    <div class="space-y-2.5">
                        <label for="hero_gambar" class="field-label">Ganti Gambar Latar Hero Beranda <span class="font-normal text-[var(--ink-muted)]">(JPG/PNG/WEBP, maks. 4 MB)</span></label>
                        <input id="hero_gambar" name="hero_gambar" type="file" accept="image/jpeg,image/png,image/webp" class="field-input py-1.5 text-xs file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-[#0B1F3A]/8 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[var(--navy)]">
                        <p class="text-[11px] text-[var(--ink-muted)]">
                            Status saat ini: <strong>{{ $heroGambarKustom ? 'Gambar kustom' : 'Gambar bawaan' }}</strong>. Rekomendasi rasio lanskap 16:9 (1600×900 px).
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-[var(--line)] pt-4">
                    <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#0082FF] px-5 text-xs font-semibold text-white hover:bg-[#006AD1]">
                        Simpan Pengaturan Hero
                    </button>
                </div>
            </form>

            @if ($heroGambarKustom)
                <form method="POST" action="{{ route('konten-publik.situs.gambar.destroy', 'hero') }}" class="border-t border-[var(--line)] bg-[var(--bg)]/50 px-5 py-3 text-right sm:px-6">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="cursor-pointer text-xs font-semibold text-rose-700 hover:underline">
                        Kembalikan gambar latar hero ke bawaan
                    </button>
                </form>
            @endif
        </section>

        {{-- 2. TENTANG KAMI & STATISTIK KUSTOM --}}
        <section x-show="bagian === 'tentang'" @if ($bagianAktif !== 'tentang') x-cloak @endif class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
            <div class="border-b border-[var(--line)] px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-[var(--navy)]">Bagian Tentang Kami &amp; Statistik</h2>
                <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Kosongkan kolom angka statistik agar otomatis mengikuti jumlah asli dari database.</p>
            </div>

            <form method="POST" action="{{ route('konten-publik.situs.update') }}" class="space-y-5 p-5 sm:p-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="bagian" value="tentang">

                <div>
                    <label for="situs_tentang_deskripsi" class="field-label">Deskripsi Tentang Biro TI</label>
                    <textarea id="situs_tentang_deskripsi" name="situs_tentang_deskripsi" rows="4" maxlength="600" class="field-textarea">{{ old('situs_tentang_deskripsi', $situs['situs_tentang_deskripsi']) }}</textarea>
                </div>

                <div class="grid gap-4 border-t border-[var(--line)] pt-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="situs_stat_anggota_override" class="field-label">Override Anggota Aktif</label>
                        <input id="situs_stat_anggota_override" name="situs_stat_anggota_override" type="number" min="0" max="99999" value="{{ old('situs_stat_anggota_override', $situs['situs_stat_anggota_override']) }}" placeholder="Otomatis" class="field-input font-mono-num">
                    </div>
                    <div>
                        <label for="situs_stat_divisi_override" class="field-label">Override Divisi Aktif</label>
                        <input id="situs_stat_divisi_override" name="situs_stat_divisi_override" type="number" min="0" max="999" value="{{ old('situs_stat_divisi_override', $situs['situs_stat_divisi_override']) }}" placeholder="Otomatis" class="field-input font-mono-num">
                    </div>
                    <div>
                        <label for="situs_stat_program_override" class="field-label">Override Program Kerja</label>
                        <input id="situs_stat_program_override" name="situs_stat_program_override" type="number" min="0" max="99999" value="{{ old('situs_stat_program_override', $situs['situs_stat_program_override']) }}" placeholder="Otomatis" class="field-input font-mono-num">
                    </div>
                    <div>
                        <label for="situs_stat_pengumuman_override" class="field-label">Override Rilis Publik</label>
                        <input id="situs_stat_pengumuman_override" name="situs_stat_pengumuman_override" type="number" min="0" max="99999" value="{{ old('situs_stat_pengumuman_override', $situs['situs_stat_pengumuman_override']) }}" placeholder="Otomatis" class="field-input font-mono-num">
                    </div>
                </div>

                <div class="flex justify-end border-t border-[var(--line)] pt-4">
                    <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#0082FF] px-5 text-xs font-semibold text-white hover:bg-[#006AD1]">
                        Simpan Tentang &amp; Statistik
                    </button>
                </div>
            </form>
        </section>

        {{-- 3. KONTAK & MEDIA SOSIAL --}}
        <section x-show="bagian === 'kontak'" @if ($bagianAktif !== 'kontak') x-cloak @endif class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
            <div class="border-b border-[var(--line)] px-5 py-4 sm:px-6">
                <h2 class="text-base font-bold text-[var(--navy)]">Kontak Sekretariat &amp; Media Sosial</h2>
                <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Digunakan pada footer publik, rel sosial hero beranda, dan halaman profil pengurus.</p>
            </div>

            <form method="POST" action="{{ route('konten-publik.situs.update') }}" class="space-y-4 p-5 sm:p-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="bagian" value="kontak">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="situs_alamat" class="field-label">Alamat Sekretariat</label>
                        <input id="situs_alamat" name="situs_alamat" type="text" maxlength="250" value="{{ old('situs_alamat', $situs['situs_alamat']) }}" class="field-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="situs_email" class="field-label">Surel Resmi</label>
                        <input id="situs_email" name="situs_email" type="email" maxlength="150" value="{{ old('situs_email', $situs['situs_email']) }}" class="field-input font-mono-num">
                    </div>
                    <div>
                        <label for="situs_instagram" class="field-label">URL Instagram</label>
                        <input id="situs_instagram" name="situs_instagram" type="url" maxlength="255" value="{{ old('situs_instagram', $situs['situs_instagram']) }}" placeholder="https://instagram.com/..." class="field-input">
                    </div>
                    <div>
                        <label for="situs_linkedin" class="field-label">URL LinkedIn</label>
                        <input id="situs_linkedin" name="situs_linkedin" type="url" maxlength="255" value="{{ old('situs_linkedin', $situs['situs_linkedin']) }}" placeholder="https://linkedin.com/..." class="field-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="situs_github" class="field-label">URL GitHub</label>
                        <input id="situs_github" name="situs_github" type="url" maxlength="255" value="{{ old('situs_github', $situs['situs_github']) }}" placeholder="https://github.com/..." class="field-input">
                    </div>
                </div>

                <div class="flex justify-end border-t border-[var(--line)] pt-4">
                    <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#0082FF] px-5 text-xs font-semibold text-white hover:bg-[#006AD1]">
                        Simpan Kontak &amp; Sosmed
                    </button>
                </div>
            </form>
        </section>

        {{-- 4. HERO HALAMAN PROFIL --}}
        <section x-show="bagian === 'profil'" @if ($bagianAktif !== 'profil') x-cloak @endif class="overflow-hidden rounded-xl border border-[var(--line)] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-base font-bold text-[var(--navy)]">Hero Halaman Profil Pengurus</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-muted)]">Mengatur badge kabinet/periode, judul besar, dan gambar latar pada halaman <code>/profil-biro</code>.</p>
                </div>
                <a href="{{ route('profil.publik') }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-[#0060BF] no-underline hover:underline">
                    Lihat /profil-biro &#8599;
                </a>
            </div>

            <form method="POST" action="{{ route('konten-publik.situs.update') }}" enctype="multipart/form-data" class="space-y-5 p-5 sm:p-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="bagian" value="profil">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="situs_profil_badge" class="field-label">Badge Kabinet / Periode</label>
                        <input id="situs_profil_badge" name="situs_profil_badge" type="text" maxlength="100" value="{{ old('situs_profil_badge', $situs['situs_profil_badge']) }}" class="field-input">
                    </div>
                    <div>
                        <label for="situs_profil_judul_aksen" class="field-label">Judul Baris 1 (Oranye)</label>
                        <input id="situs_profil_judul_aksen" name="situs_profil_judul_aksen" type="text" maxlength="80" value="{{ old('situs_profil_judul_aksen', $situs['situs_profil_judul_aksen']) }}" class="field-input">
                    </div>
                    <div>
                        <label for="situs_profil_judul_utama" class="field-label">Judul Baris 2 (Putih)</label>
                        <input id="situs_profil_judul_utama" name="situs_profil_judul_utama" type="text" maxlength="80" value="{{ old('situs_profil_judul_utama', $situs['situs_profil_judul_utama']) }}" class="field-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="situs_profil_deskripsi" class="field-label">Deskripsi Utama</label>
                        <input id="situs_profil_deskripsi" name="situs_profil_deskripsi" type="text" maxlength="300" value="{{ old('situs_profil_deskripsi', $situs['situs_profil_deskripsi']) }}" class="field-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="situs_profil_subdeskripsi" class="field-label">Kalimat Sorotan Oranye</label>
                        <input id="situs_profil_subdeskripsi" name="situs_profil_subdeskripsi" type="text" maxlength="300" value="{{ old('situs_profil_subdeskripsi', $situs['situs_profil_subdeskripsi']) }}" class="field-input">
                    </div>
                </div>

                <div class="grid gap-4 border-t border-[var(--line)] pt-5 md:grid-cols-[240px_minmax(0,1fr)] md:items-center">
                    <div class="overflow-hidden rounded-lg border border-[var(--line)] bg-[#0B1F3A]">
                        <img src="{{ $profilGambarUrl }}" alt="Pratinjau latar hero halaman profil" class="aspect-[16/9] w-full object-cover">
                    </div>
                    <div class="space-y-2">
                        <label for="profil_gambar" class="field-label">Ganti Gambar Latar Halaman Profil <span class="font-normal text-[var(--ink-muted)]">(JPG/PNG/WEBP, maks. 4 MB)</span></label>
                        <input id="profil_gambar" name="profil_gambar" type="file" accept="image/jpeg,image/png,image/webp" class="field-input py-1.5 text-xs file:mr-2 file:cursor-pointer file:rounded-md file:border-0 file:bg-[#0B1F3A]/8 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[var(--navy)]">
                        <p class="text-[11px] text-[var(--ink-muted)]">
                            Status: <strong>{{ $profilGambarKustom ? 'Gambar kustom' : 'Gambar bawaan' }}</strong>.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end border-t border-[var(--line)] pt-4">
                    <button type="submit" class="inline-flex h-10 cursor-pointer items-center rounded-lg bg-[#0082FF] px-5 text-xs font-semibold text-white hover:bg-[#006AD1]">
                        Simpan Hero Profil
                    </button>
                </div>
            </form>

            @if ($profilGambarKustom)
                <form method="POST" action="{{ route('konten-publik.situs.gambar.destroy', 'profil') }}" class="border-t border-[var(--line)] bg-[var(--bg)]/50 px-5 py-3 text-right sm:px-6">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="cursor-pointer text-xs font-semibold text-rose-700 hover:underline">
                        Kembalikan gambar latar profil ke bawaan
                    </button>
                </form>
            @endif
        </section>
    </div>
@endsection
