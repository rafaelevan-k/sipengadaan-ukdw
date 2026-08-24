<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_pengadaan', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('approval_pengadaan')
            ->join(
                'permohonan_pengadaan',
                'permohonan_pengadaan.permohonan_id',
                '=',
                'approval_pengadaan.permohonan_id'
            )
            ->whereNull('approval_pengadaan.user_id')
            ->update([
                'approval_pengadaan.user_id' => DB::raw('permohonan_pengadaan.user_id'),
            ]);

        Schema::table('approval_pengadaan', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
