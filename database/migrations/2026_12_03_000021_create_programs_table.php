<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('divisi_id')->nullable()->constrained('divisi')->nullOnDelete();
            $table->string('judul', 180);
            $table->string('slug', 200)->unique();
            $table->string('kategori', 80);
            $table->text('ringkasan');
            $table->string('periode', 20)->default('2026/2027');
            $table->string('status', 30)->default('berjalan');
            $table->boolean('unggulan')->default(false);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'unggulan', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
