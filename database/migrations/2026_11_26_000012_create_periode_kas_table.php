<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_kas', function (Blueprint $table): void {
            $table->id();
            $table->string('periode_kepengurusan', 20);
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->bigInteger('saldo_awal')->default(0);
            $table->unsignedBigInteger('total_masuk')->default(0);
            $table->unsignedBigInteger('total_keluar')->default(0);
            $table->bigInteger('saldo_akhir')->default(0);

            // terbuka, menunggu_ketua, menunggu_pembimbing, menunggu_kaprodi, disetujui
            $table->string('status', 30)->default('terbuka');
            $table->boolean('terkunci')->default(false);
            $table->timestamp('disetujui_pada')->nullable();
            $table->timestamps();

            $table->unique(['bulan', 'tahun'], 'periode_kas_bulan_tahun_unik');
            $table->index(['periode_kepengurusan', 'status'], 'periode_kas_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_kas');
    }
};
