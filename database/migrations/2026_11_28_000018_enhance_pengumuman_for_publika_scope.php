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
            $table->timestamp('dipublikasikan_pada')->nullable()->change();
            $table->string('status', 20)->default('draft')->after('cakupan');
            $table->timestamp('dijadwalkan_pada')->nullable()->after('dipublikasikan_pada');
            $table->timestamp('diarsipkan_pada')->nullable()->after('dijadwalkan_pada');
            $table->foreignId('diterbitkan_oleh')
                ->nullable()
                ->after('nama_pembuat_snapshot')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('nama_penerbit_snapshot', 150)->nullable()->after('diterbitkan_oleh');
            $table->string('path_lampiran', 255)->nullable()->after('diarsipkan_pada');
            $table->string('nama_lampiran_asli', 255)->nullable()->after('path_lampiran');
            $table->string('mime_lampiran', 100)->nullable()->after('nama_lampiran_asli');
            $table->unsignedInteger('ukuran_lampiran_byte')->nullable()->after('mime_lampiran');
            $table->softDeletes();

            $table->index(['status', 'cakupan', 'divisi_id'], 'pengumuman_status_cakupan_divisi_idx');
        });

        Schema::create('pengumuman_dibaca', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pengumuman_id')
                ->constrained('pengumuman')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamp('dibaca_pada');

            $table->unique(['pengumuman_id', 'user_id'], 'pengumuman_dibaca_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman_dibaca');

        Schema::table('pengumuman', function (Blueprint $table): void {
            $table->dropIndex('pengumuman_status_cakupan_divisi_idx');
            $table->dropSoftDeletes();
            $table->dropConstrainedForeignId('diterbitkan_oleh');
            $table->dropColumn([
                'status',
                'dijadwalkan_pada',
                'diarsipkan_pada',
                'nama_penerbit_snapshot',
                'path_lampiran',
                'nama_lampiran_asli',
                'mime_lampiran',
                'ukuran_lampiran_byte',
            ]);
            $table->timestamp('dipublikasikan_pada')->nullable(false)->change();
        });
    }
};
