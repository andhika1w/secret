<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lpj', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proker_id')
                ->constrained('proker')
                ->restrictOnDelete();
            $table->foreignId('diunggah_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_pengunggah_snapshot', 150);
            $table->unsignedBigInteger('realisasi_anggaran')->default(0);
            $table->text('ringkasan');
            $table->string('berkas_lpj', 255);

            // draf, diajukan, diverifikasi_bhp, disetujui_ketua, disetujui_pembimbing, disetujui_kaprodi, perlu_revisi, ditolak
            $table->string('status', 30)->default('draf');
            $table->text('catatan_revisi')->nullable();
            $table->timestamps();

            $table->index(['proker_id', 'status'], 'lpj_proker_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lpj');
    }
};
