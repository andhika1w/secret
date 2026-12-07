<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menjamin satu Proker hanya memiliki satu LPJ di tingkat database
 * (pertahanan terakhir terhadap pengiriman ganda / race condition).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lpj', function (Blueprint $table): void {
            $table->unique('proker_id', 'lpj_proker_unik');
        });
    }

    public function down(): void
    {
        Schema::table('lpj', function (Blueprint $table): void {
            $table->dropUnique('lpj_proker_unik');
        });
    }
};
