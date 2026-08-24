<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_pengadaan', function (Blueprint $table) {
            $table->string('unit_pemohon', 150)->nullable()->after('user_id');
            $table->unsignedBigInteger('estimasi_anggaran')->default(0)->after('alasan');
            $table->string('prioritas', 20)->default('rendah')->after('estimasi_anggaran');

            $table->index('unit_pemohon');
            $table->index('prioritas');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan_pengadaan', function (Blueprint $table) {
            $table->dropIndex(['unit_pemohon']);
            $table->dropIndex(['prioritas']);
            $table->dropColumn(['unit_pemohon', 'estimasi_anggaran', 'prioritas']);
        });
    }
};
