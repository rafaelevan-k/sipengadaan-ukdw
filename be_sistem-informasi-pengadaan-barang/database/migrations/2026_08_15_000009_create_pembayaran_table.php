<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('pembayaran_id');
            $table->foreignId('invoice_id')
                ->constrained('invoice', 'invoice_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('pembayaran_jenis');
            $table->decimal('pembayaran_jumlah', 18, 2);
            $table->date('pembayaran_tgl');
            $table->string('pembayaran_status')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
