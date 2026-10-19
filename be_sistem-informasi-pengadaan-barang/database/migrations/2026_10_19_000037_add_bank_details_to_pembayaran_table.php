<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table): void {
            // Existing payments can be completed through Edit Pembayaran.
            $table->string('nama_bank', 100)->nullable();
            $table->string('no_rekening', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table): void {
            $table->dropColumn(['nama_bank', 'no_rekening']);
        });
    }
};
