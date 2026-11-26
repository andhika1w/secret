<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_sistem', function (Blueprint $table): void {
            $table->id();
            // Contoh kunci: absensi_wajib_wifi_kampus (0 saat dev), daftar_cidr_wifi_kampus, periode_kepengurusan_aktif
            $table->string('kunci', 80)->unique();
            $table->text('nilai')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('diperbarui_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_sistem');
    }
};
