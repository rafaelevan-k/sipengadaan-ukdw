<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_pengadaan', function (Blueprint $table) {
            $table->text('catatan')->nullable()->after('approval_status');
            $table->boolean('perlu_approval_wr2')->default(false)->after('catatan');
            $table->timestamp('diputuskan_pada')->nullable()->after('perlu_approval_wr2');
        });
    }

    public function down(): void
    {
        Schema::table('approval_pengadaan', function (Blueprint $table) {
            $table->dropColumn(['catatan', 'perlu_approval_wr2', 'diputuskan_pada']);
        });
    }
};
