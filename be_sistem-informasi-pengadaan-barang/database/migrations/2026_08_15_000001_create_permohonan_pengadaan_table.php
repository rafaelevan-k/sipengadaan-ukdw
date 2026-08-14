<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan_pengadaan', function (Blueprint $table) {
            $table->id('permohonan_id');
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->date('tgl_pengajuan');
            $table->text('alasan');
            $table->string('permohonan_status')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan_pengadaan');
    }
};
