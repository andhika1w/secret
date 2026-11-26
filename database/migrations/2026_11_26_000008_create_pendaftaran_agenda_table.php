<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran_agenda', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('agenda_id')
                ->constrained('agenda')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('status', 20)->default('terdaftar'); // terdaftar, batal
            $table->timestamp('didaftar_pada');
            $table->timestamps();

            $table->unique(['agenda_id', 'user_id'], 'pendaftaran_agenda_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_agenda');
    }
};
