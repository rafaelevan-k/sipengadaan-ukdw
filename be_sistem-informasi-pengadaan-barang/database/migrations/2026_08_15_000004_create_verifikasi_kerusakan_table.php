<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verifikasi_kerusakan', function (Blueprint $table) {
            $table->id('verifikasi_id');
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('laporan_id')
                ->constrained('laporan_kerusakan', 'laporan_id')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('hasil');
            $table->text('catatan')->nullable();
            $table->date('verifikasi_tgl');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_kerusakan');
    }
};
