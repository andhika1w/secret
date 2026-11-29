<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesi_absensi', function (Blueprint $table): void {
            $table->dropForeign(['agenda_id']);
        });

        Schema::table('sesi_absensi', function (Blueprint $table): void {
            $table->unsignedBigInteger('agenda_id')->nullable()->change();
            $table->foreign('agenda_id')
                ->references('id')
                ->on('agenda')
                ->nullOnDelete();

            $table->foreignId('divisi_id')
                ->nullable()
                ->after('agenda_id')
                ->constrained('divisi')
                ->restrictOnDelete();

            $table->string('lokasi', 200)
                ->nullable()
                ->after('judul_sesi');
        });

        $agendaMap = DB::table('agenda')
            ->select(['id', 'divisi_id', 'lokasi'])
            ->get()
            ->keyBy('id');

        DB::table('sesi_absensi')
            ->whereNotNull('agenda_id')
            ->orderBy('id')
            ->chunkById(100, function ($sesiRows) use ($agendaMap): void {
                foreach ($sesiRows as $sesi) {
                    $agenda = $agendaMap->get($sesi->agenda_id);

                    if ($agenda === null) {
                        continue;
                    }

                    $updates = [];

                    if ($sesi->divisi_id === null && $agenda->divisi_id !== null) {
                        $updates['divisi_id'] = $agenda->divisi_id;
                    }

                    if ($sesi->lokasi === null && $agenda->lokasi !== null) {
                        $updates['lokasi'] = $agenda->lokasi;
                    }

                    if ($updates !== []) {
                        DB::table('sesi_absensi')
                            ->where('id', $sesi->id)
                            ->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('sesi_absensi', function (Blueprint $table): void {
            $table->dropForeign(['divisi_id']);
            $table->dropColumn(['divisi_id', 'lokasi']);
        });
    }
};
