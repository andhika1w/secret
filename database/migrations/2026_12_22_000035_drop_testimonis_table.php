<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('testimonis');
    }

    public function down(): void
    {
        Schema::create('testimonis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 120);
            $table->string('peran_tampil', 120);
            $table->string('angkatan', 12)->nullable();
            $table->text('kutipan');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'urutan']);
        });
    }
};
