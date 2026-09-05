<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('unit_pemohon', 150)->nullable()->after('user_name');
            $table->unique('unit_pemohon');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['unit_pemohon']);
            $table->dropColumn('unit_pemohon');
        });
    }
};
