<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_pengadaan', function (Blueprint $table): void {
            // Keep the exact signature used when the approval was issued.
            $table->string('tanda_tangan_file', 255)->nullable()->after('diputuskan_pada');
        });
    }

    public function down(): void
    {
        Schema::table('approval_pengadaan', function (Blueprint $table): void {
            $table->dropColumn('tanda_tangan_file');
        });
    }
};
