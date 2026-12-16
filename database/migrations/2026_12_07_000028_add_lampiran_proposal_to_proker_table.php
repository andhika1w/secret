<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proker', function (Blueprint $table): void {
            $table->json('lampiran_proposal')->nullable()->after('berkas_proposal');
        });
    }

    public function down(): void
    {
        Schema::table('proker', function (Blueprint $table): void {
            $table->dropColumn('lampiran_proposal');
        });
    }
};
