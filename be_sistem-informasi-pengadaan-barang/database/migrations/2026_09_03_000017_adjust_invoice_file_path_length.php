<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice', function (Blueprint $table): void {
            // The database stores the generated storage path, not the PDF binary.
            $table->string('invoice_file', 2048)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('invoice', function (Blueprint $table): void {
            $table->string('invoice_file')->nullable()->change();
        });
    }
};
