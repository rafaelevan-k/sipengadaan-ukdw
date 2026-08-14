<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice', function (Blueprint $table) {
            $table->id('invoice_id');
            $table->foreignId('pembelian_id')
                ->constrained('pembelian', 'pembelian_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('invoice_nomor')->unique();
            $table->date('tgl');
            $table->decimal('total', 18, 2);
            $table->string('invoice_file')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice');
    }
};
