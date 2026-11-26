<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('divisi_id')
                ->nullable()
                ->constrained('divisi')
                ->restrictOnDelete();
            $table->foreignId('dibuat_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('nama_pembuat_snapshot', 150);
            $table->string('judul', 200);
            $table->text('isi');
            $table->string('cakupan', 20)->default('global'); // global, divisi
            $table->boolean('disematkan')->default(false);
            $table->timestamp('dipublikasikan_pada');
            $table->timestamps();

            $table->index(['cakupan', 'divisi_id', 'disematkan'], 'pengumuman_filter_idx');
            $table->index('dipublikasikan_pada', 'pengumuman_publikasi_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
