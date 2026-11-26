<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('persetujuan', function (Blueprint $table): void {
            $table->id();
            $table->morphs('persetujuanable');

            // Putaran pengajuan: naik 1 setiap kali diajukan ulang setelah perlu_revisi, agar riwayat lama tidak tertimpa
            $table->unsignedSmallInteger('putaran')->default(1);

            // Tahap berjenjang: verifikasi_bhp (1), ketua (2), pembimbing (3), kaprodi (4)
            $table->string('tahap', 30);
            $table->unsignedTinyInteger('urutan');

            $table->foreignId('penyetuju_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('nama_penyetuju_snapshot', 150)->nullable();
            $table->string('jabatan_penyetuju_snapshot', 100)->nullable();

            // menunggu, disetujui, revisi, ditolak
            $table->string('keputusan', 20)->default('menunggu');
            $table->text('catatan')->nullable();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->timestamps();

            $table->unique(
                ['persetujuanable_type', 'persetujuanable_id', 'putaran', 'tahap'],
                'persetujuan_entitas_putaran_tahap_unik'
            );
            $table->index(['tahap', 'keputusan', 'created_at'], 'persetujuan_antrean_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persetujuan');
    }
};
