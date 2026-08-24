<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggaran_unit', function (Blueprint $table) {
            $table->id('anggaran_id');
            $table->string('nama_unit');
            $table->unsignedSmallInteger('tahun_anggaran');
            $table->unsignedInteger('total_anggaran');
            $table->unsignedInteger('total_permohonan');
            $table->unsignedInteger('total_disetujui');
            $table->unsignedInteger('realisasi_pembelian');
            $table->timestamps();

            $table->unique(['nama_unit', 'tahun_anggaran']);
            $table->index('tahun_anggaran');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggaran_unit');
    }
};
