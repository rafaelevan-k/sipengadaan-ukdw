<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_pengadaan', function (Blueprint $table) {
            $table->id('approval_id');
            $table->foreignId('permohonan_id')
                ->constrained('permohonan_pengadaan', 'permohonan_id')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained('users', 'user_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->unsignedTinyInteger('approval_level');
            $table->string('approval_status')->index();

            $table->unique(['permohonan_id', 'approval_level']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_pengadaan');
    }
};
