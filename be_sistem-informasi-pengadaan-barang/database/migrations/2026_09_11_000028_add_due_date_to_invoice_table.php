<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice', function (Blueprint $table): void {
            // Nullable keeps existing invoices readable until their due date is completed.
            $table->date('tgl_jatuh_tempo')->nullable()->after('tgl');
        });
    }

    public function down(): void
    {
        Schema::table('invoice', function (Blueprint $table): void {
            $table->dropColumn('tgl_jatuh_tempo');
        });
    }
};
