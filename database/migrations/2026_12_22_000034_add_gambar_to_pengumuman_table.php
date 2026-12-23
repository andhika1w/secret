<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengumuman', function (Blueprint $table): void {
            $table->string('gambar', 255)->nullable()->after('isi');
        });
    }

    public function down(): void
    {
        Schema::table('pengumuman', function (Blueprint $table): void {
            $table->dropColumn('gambar');
        });
    }
};
