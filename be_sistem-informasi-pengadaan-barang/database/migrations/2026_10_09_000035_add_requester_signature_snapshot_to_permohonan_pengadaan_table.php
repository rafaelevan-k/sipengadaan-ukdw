<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_pengadaan', function (Blueprint $table): void {
            $table->string('tanda_tangan_pemohon_file', 255)
                ->nullable()
                ->after('surat_permintaan_pembelian_file');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan_pengadaan', function (Blueprint $table): void {
            $table->dropColumn('tanda_tangan_pemohon_file');
        });
    }
};
