<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->string('gambar', 255)->nullable()->after('ringkasan');
            $table->string('tautan', 255)->nullable()->after('gambar');
        });

        // Pastikan data bawaan awal menampilkan 3 program unggulan di Beranda (admin tetap bebas menambah kapan saja).
        if (DB::table('programs')->where('unggulan', true)->count() > 3) {
            DB::table('programs')
                ->where('slug', 'desa-binaan-literasi-digital')
                ->update(['unggulan' => false]);
        }
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table): void {
            $table->dropColumn(['gambar', 'tautan']);
        });
    }
};
