<?php

declare(strict_types=1);

namespace App\Http\Controllers\KontenPublik;

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\PengaturanSistem;
use App\Services\PengaturanSitusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mengelola pengaturan teks, identitas, kontak, media sosial, dan gambar hero situs publik.
 */
class PengaturanSitusController extends Controller
{
    public function edit(Request $request): View
    {
        if (! $request->user()->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengelola pengaturan situs publik.');
        }

        $bagian = (string) $request->query('bagian', 'hero');
        if (! in_array($bagian, ['hero', 'tentang', 'kontak', 'profil'], true)) {
            $bagian = 'hero';
        }

        return view('konten-publik.situs', [
            'situs' => PengaturanSitusService::semua(),
            'bagianAktif' => $bagian,
            'heroGambarKustom' => PengaturanSitusService::gambarKustomAda('situs_hero_gambar'),
            'heroGambarUrl' => PengaturanSitusService::urlGambar('situs_hero_gambar'),
            'profilGambarKustom' => PengaturanSitusService::gambarKustomAda('situs_profil_gambar'),
            'profilGambarUrl' => PengaturanSitusService::urlGambar('situs_profil_gambar'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang mengubah pengaturan situs publik.');
        }

        $bagian = (string) $request->input('bagian', 'hero');
        if (! in_array($bagian, ['hero', 'tentang', 'kontak', 'profil'], true)) {
            $bagian = 'hero';
        }

        $validated = $request->validate([
            // Identitas & Hero Beranda
            'situs_nama' => ['nullable', 'string', 'max:80'],
            'situs_tagline' => ['nullable', 'string', 'max:120'],
            'situs_footer_deskripsi' => ['nullable', 'string', 'max:400'],
            'situs_hero_badge' => ['nullable', 'string', 'max:100'],
            'situs_hero_judul_aksen' => ['nullable', 'string', 'max:80'],
            'situs_hero_judul_utama' => ['nullable', 'string', 'max:80'],
            'situs_hero_judul_italic' => ['nullable', 'string', 'max:80'],
            'situs_hero_judul_akhir' => ['nullable', 'string', 'max:80'],
            'situs_hero_deskripsi' => ['nullable', 'string', 'max:400'],
            'situs_hero_marquee' => ['nullable', 'string', 'max:200'],
            'hero_gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],

            // Tentang Kami & Statistik Kustom
            'situs_tentang_deskripsi' => ['nullable', 'string', 'max:600'],
            'situs_stat_anggota_override' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'situs_stat_divisi_override' => ['nullable', 'integer', 'min:0', 'max:999'],
            'situs_stat_program_override' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'situs_stat_pengumuman_override' => ['nullable', 'integer', 'min:0', 'max:99999'],

            // Kontak & Media Sosial
            'situs_alamat' => ['nullable', 'string', 'max:250'],
            'situs_email' => ['nullable', 'email', 'max:150'],
            'situs_instagram' => ['nullable', 'url:http,https', 'max:255'],
            'situs_linkedin' => ['nullable', 'url:http,https', 'max:255'],
            'situs_github' => ['nullable', 'url:http,https', 'max:255'],

            // Hero Halaman Profil
            'situs_profil_badge' => ['nullable', 'string', 'max:100'],
            'situs_profil_judul_aksen' => ['nullable', 'string', 'max:80'],
            'situs_profil_judul_utama' => ['nullable', 'string', 'max:80'],
            'situs_profil_deskripsi' => ['nullable', 'string', 'max:300'],
            'situs_profil_subdeskripsi' => ['nullable', 'string', 'max:300'],
            'profil_gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'situs_instagram.url' => 'Tautan Instagram harus diawali http:// atau https://.',
            'situs_linkedin.url' => 'Tautan LinkedIn harus diawali http:// atau https://.',
            'situs_github.url' => 'Tautan GitHub harus diawali http:// atau https://.',
            'hero_gambar.max' => 'Ukuran gambar latar beranda maksimal 4 MB.',
            'profil_gambar.max' => 'Ukuran gambar latar halaman profil maksimal 4 MB.',
            'situs_email.email' => 'Format alamat surel resmi tidak valid.',
        ]);

        $kunciTeks = array_keys(PengaturanSitusService::DEFAULTS);
        $perubahan = [];

        foreach ($kunciTeks as $kunci) {
            if (in_array($kunci, ['situs_hero_gambar', 'situs_profil_gambar'], true)) {
                continue;
            }

            if ($request->has($kunci)) {
                $nilai = $validated[$kunci] ?? null;
                $perubahan[$kunci] = $nilai === null ? '' : trim((string) $nilai);
            }
        }

        $gambarBaru = [];
        $gambarLamaUntukHapus = [];

        try {
            if ($request->hasFile('hero_gambar')) {
                $pathLama = trim((string) PengaturanSistem::nilai('situs_hero_gambar', ''));
                $pathBaru = $request->file('hero_gambar')->store('situs', 'public');
                $gambarBaru[] = $pathBaru;
                $perubahan['situs_hero_gambar'] = $pathBaru;
                if ($pathLama !== '') {
                    $gambarLamaUntukHapus[] = $pathLama;
                }
            }

            if ($request->hasFile('profil_gambar')) {
                $pathLama = trim((string) PengaturanSistem::nilai('situs_profil_gambar', ''));
                $pathBaru = $request->file('profil_gambar')->store('situs', 'public');
                $gambarBaru[] = $pathBaru;
                $perubahan['situs_profil_gambar'] = $pathBaru;
                if ($pathLama !== '') {
                    $gambarLamaUntukHapus[] = $pathLama;
                }
            }

            DB::transaction(function () use ($perubahan, $user): void {
                foreach ($perubahan as $kunci => $nilai) {
                    PengaturanSistem::query()->updateOrCreate(
                        ['kunci' => $kunci],
                        [
                            'nilai' => $nilai,
                            'diperbarui_oleh' => $user->id,
                        ],
                    );
                }
            });
        } catch (Throwable $e) {
            foreach ($gambarBaru as $pathGagal) {
                Storage::disk('public')->delete($pathGagal);
            }

            throw $e;
        }

        foreach ($gambarLamaUntukHapus as $pathLama) {
            if (Storage::disk('public')->exists($pathLama)) {
                Storage::disk('public')->delete($pathLama);
            }
        }

        BerandaController::hapusCachePublik();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_site_settings_updated',
            modul: 'konten_publik',
            ringkasan: "Memperbarui pengaturan situs publik (bagian: {$bagian}).",
            dataBaru: ['bagian' => $bagian, 'jumlah_kunci' => count($perubahan)],
            request: $request,
        );

        return redirect()
            ->route('konten-publik.situs.edit', ['bagian' => $bagian])
            ->with('status', 'Pengaturan situs publik berhasil disimpan dan langsung diterapkan.');
    }

    public function hapusGambar(Request $request, string $slot): RedirectResponse
    {
        $user = $request->user();

        if (! $user->bisaKelolaKontenPublik()) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki wewenang menghapus gambar latar situs.');
        }

        $kunci = PengaturanSitusService::SLOT_GAMBAR[$slot] ?? null;
        if ($kunci === null) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $pathLama = trim((string) PengaturanSistem::nilai($kunci, ''));

        PengaturanSistem::query()->updateOrCreate(
            ['kunci' => $kunci],
            [
                'nilai' => '',
                'diperbarui_oleh' => $user->id,
            ],
        );

        if ($pathLama !== '' && Storage::disk('public')->exists($pathLama)) {
            Storage::disk('public')->delete($pathLama);
        }

        BerandaController::hapusCachePublik();

        LogAktivitas::catat(
            pelaku: $user,
            aksi: 'public_site_image_reset',
            modul: 'konten_publik',
            ringkasan: "Mengembalikan gambar latar {$slot} ke gambar bawaan.",
            request: $request,
        );

        return redirect()
            ->route('konten-publik.situs.edit', ['bagian' => $slot])
            ->with('status', 'Gambar latar berhasil dikembalikan ke gambar bawaan.');
    }
}
