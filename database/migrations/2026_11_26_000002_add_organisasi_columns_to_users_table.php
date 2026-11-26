<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('divisi_id')
                ->nullable()
                ->after('id')
                ->constrained('divisi')
                ->restrictOnDelete();

            $table->string('nim', 30)->nullable()->unique()->after('email');

            // superadmin_pembimbing, superadmin_kaprodi, ketua, bhp_sekretaris, bhp_bendahara, ketua_divisi, anggota
            $table->string('peran', 30)->default('anggota')->after('password');

            // Label tampil: Ketua, Pembimbing Biro, Kaprodi, Sekretaris, Bendahara, Ketua Divisi, Anggota
            $table->string('jabatan', 100)->nullable()->after('peran');
            $table->string('periode_aktif', 20)->nullable()->after('jabatan');
            $table->string('no_hp', 20)->nullable()->after('periode_aktif');
            $table->text('alamat')->nullable()->after('no_hp');

            // True untuk akun jabatan yang diwariskan lintas periode
            $table->boolean('akun_jabatan')->default(false)->after('alamat');
            $table->boolean('aktif')->default(true)->after('akun_jabatan');

            $table->index(['peran', 'aktif'], 'users_peran_aktif_idx');
            $table->index(['divisi_id', 'aktif'], 'users_divisi_aktif_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('users_peran_aktif_idx');
            $table->dropIndex('users_divisi_aktif_idx');
            $table->dropConstrainedForeignId('divisi_id');
            $table->dropUnique(['nim']);
            $table->dropColumn([
                'nim',
                'peran',
                'jabatan',
                'periode_aktif',
                'no_hp',
                'alamat',
                'akun_jabatan',
                'aktif',
            ]);
        });
    }
};
