<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku_periode', function (Blueprint $table): void {
            $table->id();
            $table->string('judul', 120);
            $table->string('periode', 30);
            $table->string('subjudul', 160)->default('Edisi Lengkap Pengurus & Anggota');
            $table->text('deskripsi')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['aktif', 'urutan']);
        });

        Schema::create('buku_periode_anggota', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('buku_periode_id')->constrained('buku_periode')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama', 150);
            $table->string('jabatan', 120);
            $table->string('divisi', 120);
            $table->string('angkatan', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('foto_profil', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();

            $table->index(['buku_periode_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku_periode_anggota');
        Schema::dropIfExists('buku_periode');
    }
};
