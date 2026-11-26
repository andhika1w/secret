<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_absensi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agenda_id')
                ->constrained('agenda')
                ->restrictOnDelete();
            $table->foreignId('dibuka_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_pembuka_snapshot', 150);
            $table->string('judul_sesi', 150);
            $table->dateTime('waktu_buka');
            $table->dateTime('waktu_tutup');

            // Default false selama masa pengembangan; diaktifkan saat produksi di Wi-Fi kampus
            $table->boolean('wajib_wifi_kampus')->default(false);
            $table->string('kode_token', 20)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['agenda_id', 'aktif'], 'sesi_absensi_agenda_aktif_idx');
            $table->index(['waktu_buka', 'waktu_tutup'], 'sesi_absensi_rentang_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_absensi');
    }
};
