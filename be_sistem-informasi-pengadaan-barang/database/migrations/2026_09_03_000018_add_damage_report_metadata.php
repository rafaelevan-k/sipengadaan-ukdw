<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table): void {
            $table->foreignId('permohonan_id')
                ->nullable()
                ->after('user_id')
                ->constrained('permohonan_pengadaan', 'permohonan_id')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('unit_pelapor', 150)->nullable()->after('permohonan_id');
            $table->string('lokasi', 255)->nullable()->after('nama_barang');
            $table->string('urgensi', 20)->default('normal')->after('tgl_lapor');
            $table->string('foto_file', 2048)->nullable()->after('urgensi');
            $table->dateTime('diteruskan_ke_krt_at')->nullable()->after('laporan_status');

            $table->index('urgensi');
            $table->index('diteruskan_ke_krt_at');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table): void {
            $table->dropForeign(['permohonan_id']);
            $table->dropIndex(['urgensi']);
            $table->dropIndex(['diteruskan_ke_krt_at']);
            $table->dropColumn([
                'permohonan_id',
                'unit_pelapor',
                'lokasi',
                'urgensi',
                'foto_file',
                'diteruskan_ke_krt_at',
            ]);
        });
    }
};
