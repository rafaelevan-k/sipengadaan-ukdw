<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembelian', function (Blueprint $table) {
            $table->id('pembelian_id');
            $table->foreignId('permohonan_id')
                ->constrained('permohonan_pengadaan', 'permohonan_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('supplier_id')
                ->constrained('supplier', 'supplier_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('tgl_pesan');
            $table->string('pembelian_status')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembelian');
    }
};
