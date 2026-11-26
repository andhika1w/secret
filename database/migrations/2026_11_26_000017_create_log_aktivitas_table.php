<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('nama_pelaku_snapshot', 150);
            $table->string('peran_pelaku_snapshot', 30);
            $table->string('periode_label', 20)->nullable();
            $table->string('aksi', 60);
            $table->string('modul', 40);
            $table->string('entitas_tipe', 120)->nullable();
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->string('ringkasan', 255);
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->string('alamat_ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();

            $table->index(['modul', 'dibuat_pada'], 'log_modul_waktu_idx');
            $table->index(['entitas_tipe', 'entitas_id'], 'log_entitas_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
