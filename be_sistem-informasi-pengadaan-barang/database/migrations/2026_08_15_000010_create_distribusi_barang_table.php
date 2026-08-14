<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distribusi_barang', function (Blueprint $table) {
            $table->id('distribusi_id');
            $table->foreignId('pembelian_id')
                ->constrained('pembelian', 'pembelian_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('distribusi_tgl');
            $table->string('penerima');
            $table->string('distribusi_status')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distribusi_barang');
    }
};
