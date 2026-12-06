@php
    $opsiBagianDivisi = collect(['Badan Pengurus Harian'])
        ->merge($daftarDivisi->map(static fn ($d): string => 'Divisi '.$d->nama))
        ->push('Pembina & Penasihat')
        ->unique()
        ->values();

    $petaAkunJs = $daftarAkunPilihan->mapWithKeys(static function (\App\Models\User $u): array {
        $isPembina = $u->peran->isSuperadmin();
        $isBph = in_array($u->peran, [\App\Enums\Peran::Ketua, \App\Enums\Peran::BhpSekretaris, \App\Enums\Peran::BhpBendahara], true);

        if ($isPembina) {
            $divisiLabel = 'Pembina & Penasihat';
            $ket = 'Pembimbing dan pengawas akademik yang membina arah kelembagaan Biro TI.';
        } elseif ($isBph || $u->divisi === null) {
            $divisiLabel = 'Badan Pengurus Harian';
            $ket = 'Jajaran pengurus harian yang memimpin koordinasi dan tata kelola Biro TI.';
        } else {
            $divisiLabel = 'Divisi '.$u->divisi->nama;
            $ket = $u->divisi->deskripsi ?: "Unit kerja fungsional Divisi {$u->divisi->nama} Biro TI.";
        }

        return [
            (string) $u->id => [
                'nama' => $u->name,
                'jabatan' => $u->labelJabatan(),
                'divisi' => $divisiLabel,
                'angkatan' => $u->tahunAngkatan() ?? '',
                'email' => $u->email ?? '',
                'keterangan' => $ket,
            ],
        ];
    })->all();
@endphp

<section
    x-data="{
        tambahBukuTerbuka: {{ $errors->hasAny(['judul', 'periode']) ? 'true' : 'false' }},
        bukuTerbuka: {{ (int) $bukuTerbukaId }},
        editBuku: null,
        editAnggota: null,
        petaAkun: {{ \Illuminate\Support\Js::from($petaAkunJs) }}
    }"
    @keydown.escape.window="editBuku = null; editAnggota = null"
    class="rounded-2xl border border-[var(--line)] bg-white p-5 shadow-sm sm:p-6"
>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
        <div>
            <h2 class="text-base font-bold text-[var(--ink)]">Kelola Buku Periode (Arsip Pengurus)</h2>
            <p class="mt-0.5 text-xs text-[var(--ink-muted)]">
                Setiap edisi menyimpan snapshot anggota secara permanen sehingga arsip periode lama tetap terjaga meski akun dinonaktifkan atau ganti pengurus.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('profil.publik') }}#buku-angkatan"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-[var(--line)] bg-[var(--bg)] px-3.5 text-xs font-semibold text-[var(--ink)] no-underline transition-colors hover:border-[#0082FF] hover:bg-white hover:text-[#0060BF]"
            >
                <span>Lihat Rak Buku Publik</span>
                <span aria-hidden="true">&#8599;</span>
            </a>

            <button
                type="button"
                @click="tambahBukuTerbuka = ! tambahBukuTerbuka"
                class="btn-primary inline-flex h-10 cursor-pointer items-center gap-1.5 px-4 text-xs font-semibold"
            >
                <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
                </svg>
                <span x-text="tambahBukuTerbuka ? 'Tutup Formulir' : 'Tambah Edisi Buku'">Tambah Edisi Buku</span>
            </button>
        </div>
    </div>

    {{-- Formulir Tambah Edisi Buku Baru --}}
    <div x-show="tambahBukuTerbuka" x-cloak class="mt-5 rounded-xl border border-[var(--line)] bg-[var(--bg)]/60 p-4 sm:p-5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-[#0060BF]">Buat Edisi Buku Periode Baru</h3>
        <form method="POST" action="{{ route('konten-publik.buku.store') }}" class="mt-4 grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <div class="sm:col-span-2">
                <label for="buku_judul" class="field-label">Judul Edisi</label>
                <input id="buku_judul" name="judul" type="text" required maxlength="120" value="{{ old('judul') }}" placeholder="Contoh: Periode 2026/2027" class="field-input">
            </div>

            <div>
                <label for="buku_periode" class="field-label">Label Periode di Sampul</label>
                <input id="buku_periode" name="periode" type="text" required maxlength="30" value="{{ old('periode') }}" placeholder="Contoh: 2026/2027" class="field-input font-mono-num">
            </div>

            <div>
                <label for="buku_urutan" class="field-label">Urutan di Rak</label>
                <input id="buku_urutan" name="urutan" type="number" min="0" max="999" value="{{ old('urutan', 0) }}" class="field-input font-mono-num">
            </div>

            <div class="sm:col-span-2">
                <label for="buku_subjudul" class="field-label">Subjudul Sampul (Opsional)</label>
                <input id="buku_subjudul" name="subjudul" type="text" maxlength="160" value="{{ old('subjudul', 'Edisi Lengkap Pengurus & Anggota') }}" class="field-input">
            </div>

            <div class="sm:col-span-2">
                <label for="buku_deskripsi" class="field-label">Catatan Sampul Belakang (Opsional)</label>
                <input id="buku_deskripsi" name="deskripsi" type="text" maxlength="600" value="{{ old('deskripsi') }}" placeholder="Ringkasan singkat kepengurusan periode ini..." class="field-input">
            </div>

            <div class="flex flex-wrap items-center gap-5 sm:col-span-2 lg:col-span-3">
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink-muted)]">
                    <input type="checkbox" name="impor_anggota_aktif" value="1" @checked(old('impor_anggota_aktif')) class="h-4 w-4 accent-[#0082FF]">
                    <span>Otomatis salin seluruh pengurus &amp; anggota aktif saat ini (opsional)</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                    <input type="checkbox" name="aktif" value="1" checked class="h-4 w-4 accent-[#0082FF]">
                    <span>Tampilkan di Publik</span>
                </label>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                    Simpan Edisi Buku
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar Edisi Buku --}}
    @if ($daftarBukuPeriode->isEmpty())
        <div class="mt-6 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--bg)]/50 p-10 text-center">
            <p class="text-sm font-bold text-[var(--ink)]">Belum ada edisi buku periode manual.</p>
            <p class="mt-1 text-xs text-[var(--ink-muted)]">
                Klik <strong>Tambah Edisi Buku</strong> di atas untuk membuat arsip periode (misalnya 2026/2027) dan menyalin anggota aktif secara otomatis.
            </p>
        </div>
    @else
        <div class="mt-5 space-y-4">
            @foreach ($daftarBukuPeriode as $buku)
                @php
                    $payloadEditBuku = [
                        'action' => route('konten-publik.buku.update', $buku),
                        'judul' => $buku->judul,
                        'periode' => $buku->periode,
                        'subjudul' => $buku->subjudul,
                        'deskripsi' => $buku->deskripsi ?? '',
                        'urutan' => $buku->urutan,
                        'aktif' => (bool) $buku->aktif,
                    ];
                @endphp
                <article class="overflow-hidden rounded-2xl border border-[var(--line)] bg-[var(--bg)]/35">
                    {{-- Header Kartu Edisi Buku --}}
                    <div class="flex flex-col justify-between gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                        <div class="flex min-w-0 items-center gap-4">
                            {{-- Miniatur Sampul Navy --}}
                            <div class="flex h-16 w-12 shrink-0 flex-col items-center justify-center rounded-md border border-[#c8b48a]/40 bg-[#102037] p-1 text-center text-white shadow-xs">
                                <span class="text-[7px] font-bold tracking-wider text-[#c8b48a] uppercase">BTI</span>
                                <span class="font-mono-num mt-0.5 text-[9px] leading-tight font-extrabold">{{ $buku->periode }}</span>
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="truncate text-sm font-bold text-[var(--navy)] sm:text-base">{{ $buku->judul }}</h3>
                                    <span @class([
                                        'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                        'bg-emerald-100 text-emerald-800' => $buku->aktif,
                                        'bg-slate-200 text-slate-700' => ! $buku->aktif,
                                    ])>
                                        {{ $buku->aktif ? 'Tampil di Publik' : 'Disembunyikan' }}
                                    </span>
                                    <span class="font-mono-num rounded-full bg-[#0082FF]/10 px-2.5 py-0.5 text-[10px] font-bold text-[#0060BF]">
                                        {{ $buku->anggota->count() }} anggota
                                    </span>
                                    <span class="font-mono-num text-[11px] text-[var(--ink-muted)]">#{{ $buku->urutan }}</span>
                                </div>
                                <p class="mt-1 truncate text-xs text-[var(--ink-muted)]">{{ $buku->subjudul }}</p>
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="bukuTerbuka = (bukuTerbuka === {{ $buku->id }} ? 0 : {{ $buku->id }})"
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-xl bg-[#0082FF] px-3.5 text-xs font-semibold text-white shadow-xs transition-colors hover:bg-[#006AD1]"
                            >
                                <span x-text="bukuTerbuka === {{ $buku->id }} ? 'Tutup Isi Buku' : 'Kelola Anggota'">Kelola Anggota</span>
                            </button>

                            <form method="POST" action="{{ route('konten-publik.buku.impor-aktif', $buku) }}">
                                @csrf
                                <button
                                    type="submit"
                                    title="Salin pengurus & anggota aktif yang belum masuk ke buku ini"
                                    class="inline-flex h-9 cursor-pointer items-center rounded-xl border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[var(--ink)] transition-colors hover:border-[#0082FF] hover:text-[#0060BF]"
                                >
                                    Impor Aktif
                                </button>
                            </form>

                            <button
                                type="button"
                                @click="editBuku = {{ \Illuminate\Support\Js::from($payloadEditBuku) }}"
                                class="inline-flex h-9 cursor-pointer items-center rounded-xl border border-[var(--line)] bg-white px-3 text-xs font-semibold text-[#0060BF] transition-colors hover:border-[#0082FF] hover:bg-[#0082FF]/5"
                            >
                                Ubah
                            </button>

                            <form method="POST" action="{{ route('konten-publik.buku.destroy', $buku) }}" onsubmit="return confirm('Hapus edisi buku ini beserta seluruh daftar anggotanya secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex h-9 cursor-pointer items-center rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-semibold text-rose-700 transition-colors hover:bg-rose-100"
                                >
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Panel Kelola Anggota di Dalam Buku --}}
                    <div
                        x-show="bukuTerbuka === {{ $buku->id }}"
                        @if ((int) $bukuTerbukaId !== $buku->id) x-cloak @endif
                        class="border-t border-[var(--line)] bg-white p-4 sm:p-5"
                    >
                        {{-- Form Tambah Anggota Manual / Dari Akun --}}
                        <div
                            x-data="{
                                formAnggotaTerbuka: false,
                                pilihUserId: '',
                                nama: '',
                                jabatan: '',
                                divisi: 'Badan Pengurus Harian',
                                angkatan: '',
                                email: '',
                                keterangan: '',
                                isiDariAkun(id) {
                                    this.pilihUserId = id;
                                    const data = petaAkun[id];
                                    if (!data) return;
                                    this.nama = data.nama;
                                    this.jabatan = data.jabatan;
                                    this.divisi = data.divisi;
                                    this.angkatan = data.angkatan;
                                    this.email = data.email;
                                    this.keterangan = data.keterangan;
                                }
                            }"
                            class="rounded-xl border border-[var(--line)] bg-[var(--bg)]/50 p-4"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-xs font-bold text-[var(--navy)]">Isi Halaman Anggota ({{ $buku->anggota->count() }} orang)</h4>
                                    <p class="text-[11px] text-[var(--ink-muted)]">Anda dapat mengambil data dari akun terdaftar (termasuk nonaktif/alumni) atau mengetik manual.</p>
                                </div>
                                <button
                                    type="button"
                                    @click="formAnggotaTerbuka = ! formAnggotaTerbuka"
                                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-xl border border-[#0082FF]/40 bg-white px-3.5 text-xs font-semibold text-[#0060BF] transition-colors hover:bg-[#0082FF]/5"
                                >
                                    <span x-text="formAnggotaTerbuka ? 'Tutup Form Tambah' : '+ Tambah Anggota ke Buku'">+ Tambah Anggota ke Buku</span>
                                </button>
                            </div>

                            <form
                                x-show="formAnggotaTerbuka"
                                x-cloak
                                method="POST"
                                action="{{ route('konten-publik.buku.anggota.store', $buku) }}"
                                enctype="multipart/form-data"
                                class="mt-4 grid gap-3 border-t border-[var(--line)] pt-4 sm:grid-cols-2 lg:grid-cols-3"
                            >
                                @csrf
                                @php
                                    $userIdsSudahDiBuku = $buku->anggota->pluck('user_id')->filter()->all();
                                    $akunBelumMasuk = $daftarAkunPilihan->reject(
                                        static fn (\App\Models\User $akun): bool => in_array($akun->id, $userIdsSudahDiBuku, true)
                                    );
                                @endphp
                                <div class="sm:col-span-2 lg:col-span-3">
                                    <label class="field-label">Ambil Cepat dari Akun Terdaftar (Opsional — termasuk akun nonaktif/alumni)</label>
                                    <select
                                        name="user_id"
                                        x-model="pilihUserId"
                                        @change="isiDariAkun($event.target.value)"
                                        class="field-input"
                                    >
                                        <option value="">-- Input Manual (Tanpa Tautan Akun) --</option>
                                        @foreach ($akunBelumMasuk as $akun)
                                            <option value="{{ $akun->id }}">
                                                {{ $akun->name }} — {{ $akun->labelJabatan() }}
                                                ({{ $akun->divisi?->nama ?? 'Inti/Pembina' }}{{ $akun->aktif ? '' : ' · Nonaktif' }})
                                            </option>
                                        @endforeach
                                        @if ($akunBelumMasuk->isEmpty())
                                            <option value="" disabled>Semua akun terdaftar sudah dimasukkan ke buku ini</option>
                                        @endif
                                    </select>
                                </div>

                                <div>
                                    <label class="field-label">Nama Lengkap</label>
                                    <input name="nama" type="text" required maxlength="150" x-model="nama" placeholder="Nama lengkap anggota" class="field-input">
                                </div>

                                <div>
                                    <label class="field-label">Jabatan</label>
                                    <input name="jabatan" type="text" required maxlength="120" x-model="jabatan" placeholder="Contoh: Ketua Divisi Publika" class="field-input">
                                </div>

                                <div>
                                    <label class="field-label">Bagian / Divisi (Pembatas Bab)</label>
                                    <select name="divisi" required x-model="divisi" class="field-input">
                                        @foreach ($opsiBagianDivisi as $opsiDivisi)
                                            <option value="{{ $opsiDivisi }}">{{ $opsiDivisi }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="field-label">Angkatan (Opsional)</label>
                                    <input name="angkatan" type="text" maxlength="20" x-model="angkatan" placeholder="Contoh: 2024" class="field-input font-mono-num">
                                </div>

                                <div>
                                    <label class="field-label">Surel (Opsional)</label>
                                    <input name="email" type="text" maxlength="150" x-model="email" placeholder="nama@biro.ac.id" class="field-input">
                                </div>

                                <div>
                                    <label class="field-label">Urutan Halaman</label>
                                    <input name="urutan" type="number" min="0" max="999" placeholder="Otomatis" class="field-input font-mono-num">
                                </div>

                                <div class="sm:col-span-2">
                                    <label class="field-label">Keterangan / Moto (Tampil di Bagian Bawah Halaman)</label>
                                    <input name="keterangan" type="text" maxlength="600" x-model="keterangan" placeholder="Moto hidup atau deskripsi peran di divisi..." class="field-input">
                                </div>

                                <div>
                                    <label class="field-label">Foto Khusus Buku (Opsional, maks. 2 MB)</label>
                                    <input name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" class="field-input py-1.5 text-xs file:mr-2 file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#0060BF]">
                                </div>

                                <div class="flex justify-end sm:col-span-2 lg:col-span-3">
                                    <button type="submit" class="btn-primary h-10 cursor-pointer px-5 text-xs font-semibold">
                                        Tambahkan ke Buku
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Tabel Daftar Anggota dalam Buku --}}
                        @if ($buku->anggota->isEmpty())
                            <p class="py-8 text-center text-xs text-[var(--ink-muted)]">
                                Buku ini masih kosong. Klik <strong>Impor Aktif</strong> untuk menyalin otomatis seluruh anggota aktif, atau klik <strong>+ Tambah Anggota ke Buku</strong>.
                            </p>
                        @else
                            <div class="mt-4 overflow-x-auto">
                                <table class="w-full min-w-[640px] text-left text-xs">
                                    <thead>
                                        <tr class="border-b border-[var(--line)] text-[11px] font-bold uppercase tracking-wider text-[var(--ink-muted)]">
                                            <th class="px-3 py-2.5">Urutan</th>
                                            <th class="px-3 py-2.5">Anggota</th>
                                            <th class="px-3 py-2.5">Bagian / Divisi</th>
                                            <th class="px-3 py-2.5">Jabatan</th>
                                            <th class="px-3 py-2.5">Angkatan</th>
                                            <th class="px-3 py-2.5 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[var(--line)]/70">
                                        @foreach ($buku->anggota as $orang)
                                            @php
                                                $payloadEditAnggota = [
                                                    'action' => route('konten-publik.buku.anggota.update', [$buku, $orang]),
                                                    'nama' => $orang->nama,
                                                    'jabatan' => $orang->jabatan,
                                                    'divisi' => $orang->divisi,
                                                    'angkatan' => $orang->angkatan ?? '',
                                                    'email' => $orang->email ?? '',
                                                    'keterangan' => $orang->keterangan ?? '',
                                                    'urutan' => $orang->urutan,
                                                    'punya_foto' => $orang->urlFotoProfil() !== null,
                                                ];
                                            @endphp
                                            <tr class="hover:bg-[var(--bg)]/50">
                                                <td class="font-mono-num px-3 py-2.5 text-[var(--ink-muted)]">#{{ $orang->urutan }}</td>
                                                <td class="px-3 py-2.5">
                                                    <div class="flex items-center gap-2.5">
                                                        @if ($orang->urlFotoProfil())
                                                            <img src="{{ $orang->urlFotoProfil() }}" alt="Foto {{ $orang->nama }}" width="32" height="32" loading="lazy" class="h-8 w-8 shrink-0 rounded-full border border-[var(--line)] object-cover object-top">
                                                        @else
                                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#0082FF]/10 text-[10px] font-bold text-[#0060BF]">
                                                                {{ strtoupper(mb_substr($orang->nama, 0, 2)) }}
                                                            </span>
                                                        @endif
                                                        <div class="min-w-0">
                                                            <p class="truncate font-bold text-[var(--navy)]">{{ $orang->nama }}</p>
                                                            @if ($orang->email)
                                                                <p class="font-mono-num truncate text-[10px] text-[var(--ink-muted)]">{{ $orang->email }}</p>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-2.5 font-medium text-[var(--ink)]">{{ $orang->divisi }}</td>
                                                <td class="px-3 py-2.5 text-[var(--ink-muted)]">{{ $orang->jabatan }}</td>
                                                <td class="font-mono-num px-3 py-2.5 text-[var(--ink-muted)]">{{ $orang->angkatan ?: '-' }}</td>
                                                <td class="px-3 py-2.5">
                                                    <div class="flex items-center justify-end gap-1.5">
                                                        <button
                                                            type="button"
                                                            @click="editAnggota = {{ \Illuminate\Support\Js::from($payloadEditAnggota) }}"
                                                            class="inline-flex h-7 cursor-pointer items-center rounded-lg border border-[var(--line)] bg-white px-2.5 text-[11px] font-semibold text-[#0060BF] hover:border-[#0082FF]"
                                                        >
                                                            Ubah
                                                        </button>
                                                        <form method="POST" action="{{ route('konten-publik.buku.anggota.destroy', [$buku, $orang]) }}" onsubmit="return confirm('Keluarkan anggota ini dari buku periode?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button
                                                                type="submit"
                                                                class="inline-flex h-7 cursor-pointer items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 text-[11px] font-semibold text-rose-700 hover:bg-rose-100"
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
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Modal Ubah Edisi Buku --}}
    <div
        x-show="editBuku !== null"
        x-cloak
        @click.self="editBuku = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-buku-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex items-center justify-between border-b border-[var(--line)] px-6 py-4">
                <h3 id="modal-edit-buku-title" class="text-sm font-bold text-[var(--ink)]">Ubah Edisi Buku Periode</h3>
                <button type="button" @click="editBuku = null" aria-label="Tutup modal" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <template x-if="editBuku">
                <form method="POST" :action="editBuku.action" class="space-y-3.5 p-6">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="field-label">Judul Edisi</label>
                        <input name="judul" type="text" required maxlength="120" x-model="editBuku.judul" class="field-input">
                    </div>

                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div>
                            <label class="field-label">Label Periode di Sampul</label>
                            <input name="periode" type="text" required maxlength="30" x-model="editBuku.periode" class="field-input font-mono-num">
                        </div>
                        <div>
                            <label class="field-label">Urutan di Rak</label>
                            <input name="urutan" type="number" min="0" max="999" x-model="editBuku.urutan" class="field-input font-mono-num">
                        </div>
                    </div>

                    <div>
                        <label class="field-label">Subjudul Sampul</label>
                        <input name="subjudul" type="text" maxlength="160" x-model="editBuku.subjudul" class="field-input">
                    </div>

                    <div>
                        <label class="field-label">Catatan Sampul Belakang (Opsional)</label>
                        <textarea name="deskripsi" rows="3" maxlength="600" x-model="editBuku.deskripsi" class="field-textarea"></textarea>
                    </div>

                    <div>
                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-[var(--ink)]">
                            <input type="checkbox" name="aktif" value="1" x-model="editBuku.aktif" class="h-4 w-4 accent-[#0082FF]">
                            <span>Tampilkan di Halaman Profil Publik</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                        <button type="button" @click="editBuku = null" class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                            Batal
                        </button>
                        <button type="submit" class="btn-primary h-9 cursor-pointer px-4 text-xs font-semibold">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>

    {{-- Modal Ubah Anggota di Dalam Buku --}}
    <div
        x-show="editAnggota !== null"
        x-cloak
        @click.self="editAnggota = null"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-edit-buku-anggota-title"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-xs"
    >
        <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-2xl">
            <div class="h-1.5 w-full bg-gradient-to-r from-[#0082FF] via-[#38BDF8] to-[#FF6600]"></div>
            <div class="flex items-center justify-between border-b border-[var(--line)] px-6 py-4">
                <h3 id="modal-edit-buku-anggota-title" class="text-sm font-bold text-[var(--ink)]">Ubah Data Anggota Buku</h3>
                <button type="button" @click="editAnggota = null" aria-label="Tutup modal" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)]">
                    <svg aria-hidden="true" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>

            <template x-if="editAnggota">
                <form method="POST" :action="editAnggota.action" enctype="multipart/form-data" class="max-h-[80dvh] space-y-3.5 overflow-y-auto p-6">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="field-label">Nama Lengkap</label>
                        <input name="nama" type="text" required maxlength="150" x-model="editAnggota.nama" class="field-input">
                    </div>

                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div>
                            <label class="field-label">Jabatan</label>
                            <input name="jabatan" type="text" required maxlength="120" x-model="editAnggota.jabatan" class="field-input">
                        </div>
                        <div>
                            <label class="field-label">Bagian / Divisi</label>
                            <select name="divisi" required x-model="editAnggota.divisi" class="field-input">
                                @foreach ($opsiBagianDivisi as $opsiDivisi)
                                    <option value="{{ $opsiDivisi }}">{{ $opsiDivisi }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="field-label">Angkatan</label>
                            <input name="angkatan" type="text" maxlength="20" x-model="editAnggota.angkatan" class="field-input font-mono-num">
                        </div>
                        <div>
                            <label class="field-label">Urutan</label>
                            <input name="urutan" type="number" min="0" max="999" x-model="editAnggota.urutan" class="field-input font-mono-num">
                        </div>
                    </div>

                    <div>
                        <label class="field-label">Surel (Opsional)</label>
                        <input name="email" type="text" maxlength="150" x-model="editAnggota.email" class="field-input">
                    </div>

                    <div>
                        <label class="field-label">Keterangan / Moto</label>
                        <textarea name="keterangan" rows="3" maxlength="600" x-model="editAnggota.keterangan" class="field-textarea"></textarea>
                    </div>

                    <div>
                        <label class="field-label">Ganti Foto (Opsional, maks. 2 MB)</label>
                        <input name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" class="field-input py-1.5 text-xs file:mr-2 file:rounded-lg file:border-0 file:bg-[#0082FF]/10 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#0060BF]">
                        <label x-show="editAnggota.punya_foto" class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs text-rose-700">
                            <input type="checkbox" name="hapus_foto" value="1" class="h-3.5 w-3.5 accent-rose-600">
                            <span>Hapus foto saat ini</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-[var(--line)] pt-4">
                        <button type="button" @click="editAnggota = null" class="h-9 cursor-pointer rounded-xl border border-[var(--line)] bg-white px-4 text-xs font-semibold text-[var(--ink)]">
                            Batal
                        </button>
                        <button type="submit" class="btn-primary h-9 cursor-pointer px-4 text-xs font-semibold">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </template>
        </div>
    </div>
</section>
