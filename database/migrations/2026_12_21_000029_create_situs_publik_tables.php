<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visi_misi_publik', function (Blueprint $table): void {
            $table->id();
            $table->string('jenis', 10)->index(); // 'visi' | 'misi'
            $table->text('isi');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('galeri_kegiatan', function (Blueprint $table): void {
            $table->id();
            $table->string('judul', 150);
            $table->string('kategori', 60)->nullable();
            $table->string('keterangan', 400)->nullable();
            $table->date('tanggal_kegiatan')->nullable();
            $table->string('path_foto');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true)->index();
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galeri_kegiatan');
        Schema::dropIfExists('visi_misi_publik');
    }
};
