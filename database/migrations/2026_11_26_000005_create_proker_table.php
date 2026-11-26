<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proker', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('divisi_id')
                ->constrained('divisi')
                ->restrictOnDelete();
            $table->foreignId('dibuat_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_pembuat_snapshot', 150);
            $table->string('periode', 20);
            $table->string('judul', 200);
            $table->text('deskripsi');
            $table->unsignedBigInteger('anggaran_rencana')->default(0);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('berkas_proposal', 255)->nullable();

            // draf, diajukan, diverifikasi_bhp, disetujui_ketua, disetujui_pembimbing, disetujui_kaprodi, perlu_revisi, ditolak
            $table->string('status', 30)->default('draf');
            $table->text('catatan_revisi')->nullable();
            $table->timestamps();

            $table->index(['divisi_id', 'status'], 'proker_divisi_status_idx');
            $table->index(['periode', 'status'], 'proker_periode_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proker');
    }
};
