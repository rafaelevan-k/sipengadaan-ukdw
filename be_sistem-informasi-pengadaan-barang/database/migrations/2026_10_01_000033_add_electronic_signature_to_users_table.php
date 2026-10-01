<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('tanda_tangan_file', 255)->nullable()->after('password');
            $table->timestamp('tanda_tangan_diperbarui_pada')->nullable()->after('tanda_tangan_file');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'tanda_tangan_file',
                'tanda_tangan_diperbarui_pada',
            ]);
        });
    }
};
