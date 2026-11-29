<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda', function (Blueprint $table): void {
            $table->string('jenis', 30)->default('rapat')->after('judul');
        });

        Schema::create('agenda_ditunjuk', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agenda_id')
                ->constrained('agenda')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('catatan_tugas', 150)->nullable();
            $table->timestamps();

            $table->unique(['agenda_id', 'user_id'], 'agenda_ditunjuk_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_ditunjuk');

        Schema::table('agenda', function (Blueprint $table): void {
            $table->dropColumn('jenis');
        });
    }
};
