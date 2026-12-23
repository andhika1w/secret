<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buku_periode', function (Blueprint $table): void {
            $table->string('tema_sampul', 30)->default('navy')->after('deskripsi');
            $table->string('gambar_sampul', 255)->nullable()->after('tema_sampul');
            $table->json('konfigurasi_bab')->nullable()->after('gambar_sampul');
        });
    }

    public function down(): void
    {
        Schema::table('buku_periode', function (Blueprint $table): void {
            $table->dropColumn(['tema_sampul', 'gambar_sampul', 'konfigurasi_bab']);
        });
    }
};
