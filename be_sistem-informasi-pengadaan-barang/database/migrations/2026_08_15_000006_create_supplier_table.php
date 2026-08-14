<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier', function (Blueprint $table) {
            $table->id('supplier_id');
            $table->string('supplier_name');
            $table->text('alamat');
            $table->string('no_telp', 30);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier');
    }
};
