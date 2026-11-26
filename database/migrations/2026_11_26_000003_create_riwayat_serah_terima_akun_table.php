<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_serah_terima_akun', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('jabatan_snapshot', 100);
            $table->string('nama_lama', 150);
            $table->string('nim_lama', 30)->nullable();
            $table->string('periode_lama', 20)->nullable();
            $table->string('nama_baru', 150);
            $table->string('nim_baru', 30)->nullable();
            $table->string('periode_baru', 20);
            // serah_terima_rutin, masa_jabatan_habis, pelanggaran
            $table->string('alasan', 40)->default('serah_terima_rutin');
            $table->text('catatan')->nullable();
            $table->foreignId('diproses_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('diserahterimakan_pada');
            $table->timestamps();

            $table->index(['user_id', 'diserahterimakan_pada'], 'serah_terima_user_waktu_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_serah_terima_akun');
    }
};
