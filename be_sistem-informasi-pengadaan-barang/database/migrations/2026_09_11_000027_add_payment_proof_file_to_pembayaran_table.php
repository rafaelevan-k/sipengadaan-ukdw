<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table): void {
            // The database stores the generated storage path, not the PDF binary.
            $table->string('pembayaran_file', 2048)->nullable()->after('pembayaran_status');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table): void {
            $table->dropColumn('pembayaran_file');
        });
    }
};
