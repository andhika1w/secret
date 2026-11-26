<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda', function (Blueprint $table): void {
            $table->id();
            // Null jika agenda tingkat seluruh organisasi
            $table->foreignId('divisi_id')
                ->nullable()
                ->constrained('divisi')
                ->restrictOnDelete();
            $table->foreignId('proker_id')
                ->nullable()
                ->constrained('proker')
                ->nullOnDelete();
            $table->foreignId('dibuat_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_pembuat_snapshot', 150);
            $table->string('judul', 200);
            $table->text('deskripsi')->nullable();
            $table->string('lokasi', 200);
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai');
            $table->unsignedInteger('kuota_peserta')->nullable();
            $table->boolean('perlu_pendaftaran')->default(true);

            // draf, menunggu_verifikasi_bhp, menunggu_ketua, menunggu_pembimbing, menunggu_kaprodi, disetujui, perlu_revisi, ditolak
            $table->string('status', 30)->default('draf');
            $table->text('catatan_revisi')->nullable();
            $table->timestamps();

            $table->index(['status', 'waktu_mulai'], 'agenda_status_mulai_idx');
            $table->index(['divisi_id', 'status'], 'agenda_divisi_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda');
    }
};
