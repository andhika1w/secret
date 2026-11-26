<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arsip_dokumen', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('divisi_id')
                ->nullable()
                ->constrained('divisi')
                ->restrictOnDelete();
            $table->foreignId('diunggah_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_pengunggah_snapshot', 150);
            $table->string('periode', 20);
            $table->string('judul', 200);

            // surat_masuk, surat_keluar, notulensi, keuangan, lpj, lainnya
            $table->string('kategori', 30);

            // publik_anggota, khusus_divisi, internal_pengurus
            $table->string('visibilitas', 30)->default('internal_pengurus');
            $table->string('path_berkas', 255);
            $table->string('nama_berkas_asli', 255);
            $table->string('tipe_mime', 100);
            $table->unsignedInteger('ukuran_byte');
            $table->timestamps();

            $table->index(['visibilitas', 'divisi_id'], 'arsip_visibilitas_divisi_idx');
            $table->index(['periode', 'kategori'], 'arsip_periode_kategori_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arsip_dokumen');
    }
};
