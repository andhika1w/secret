<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sesi_absensi_id')
                ->constrained('sesi_absensi')
                ->restrictOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_peserta_snapshot', 150);
            $table->foreignId('divisi_id_snapshot')
                ->nullable()
                ->constrained('divisi')
                ->nullOnDelete();

            $table->string('status', 20)->default('hadir'); // hadir, izin, sakit, alfa
            $table->string('metode', 20)->default('mandiri'); // mandiri, manual_bhp
            $table->timestamp('waktu_absen');
            $table->string('alamat_ip', 45)->nullable();
            $table->boolean('terverifikasi_wifi_kampus')->default(false);
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('dicatat_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['sesi_absensi_id', 'user_id'], 'absensi_sesi_user_unik');
            $table->index(['divisi_id_snapshot', 'status'], 'absensi_divisi_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
