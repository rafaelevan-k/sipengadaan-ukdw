<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_barang_pengadaan', function (Blueprint $table) {
            $table->id('detail_id');
            $table->foreignId('permohonan_id')
                ->constrained('permohonan_pengadaan', 'permohonan_id')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('nama_barang');
            $table->unsignedInteger('detail_jumlah');
            $table->text('spesifikasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_barang_pengadaan');
    }
};
