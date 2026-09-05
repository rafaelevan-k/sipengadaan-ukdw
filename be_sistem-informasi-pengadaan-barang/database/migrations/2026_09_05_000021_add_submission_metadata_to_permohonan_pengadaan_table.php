<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_pengadaan', function (Blueprint $table): void {
            $table->text('catatan')->nullable()->after('alasan');
            $table->string('lampiran_file', 2048)->nullable()->after('prioritas');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan_pengadaan', function (Blueprint $table): void {
            $table->dropColumn(['catatan', 'lampiran_file']);
        });
    }
};
