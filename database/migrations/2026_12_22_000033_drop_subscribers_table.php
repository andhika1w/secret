<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('subscribers');
    }

    public function down(): void
    {
        Schema::create('subscribers', function (Blueprint $table): void {
            $table->id();
            $table->string('email', 160)->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamp('berlangganan_pada')->useCurrent();
            $table->timestamps();
        });
    }
};
