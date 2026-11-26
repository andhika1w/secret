<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iuran_anggota', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('periode_kas_id')
                ->constrained('periode_kas')
                ->restrictOnDelete();
            $table->foreignId('transaksi_kas_id')
                ->nullable()
                ->constrained('transaksi_kas')
                ->nullOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->string('status', 20)->default('belum_lunas'); // belum_lunas, lunas
            $table->date('tanggal_bayar')->nullable();
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('nama_verifikator_snapshot', 150)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'periode_kas_id'], 'iuran_user_periode_unik');
            $table->index(['periode_kas_id', 'status'], 'iuran_periode_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iuran_anggota');
    }
};
