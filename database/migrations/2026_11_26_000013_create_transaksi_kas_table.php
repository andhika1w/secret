<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_kas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('periode_kas_id')
                ->constrained('periode_kas')
                ->restrictOnDelete();
            $table->foreignId('dicatat_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_pencatat_snapshot', 150);

            // pemasukan, pengeluaran, penyesuaian
            $table->string('jenis', 20);
            $table->string('kategori', 100);
            $table->unsignedBigInteger('nominal');
            $table->date('tanggal_transaksi');
            $table->text('keterangan');
            $table->string('berkas_bukti', 255)->nullable();

            // Merujuk transaksi lama jika membuat entri penyesuaian setelah periode dikunci
            $table->foreignId('transaksi_koreksi_id')
                ->nullable()
                ->constrained('transaksi_kas')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['periode_kas_id', 'jenis'], 'transaksi_kas_periode_jenis_idx');
            $table->index('tanggal_transaksi', 'transaksi_kas_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_kas');
    }
};
