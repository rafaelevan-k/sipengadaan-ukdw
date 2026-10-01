<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('laporan_kerusakan')
            ->whereRaw('LOWER(laporan_status) = ?', ['ditutup'])
            ->update(['laporan_status' => 'tidak_rusak']);
    }

    public function down(): void
    {
        // The original status cannot be recovered safely after normalization.
    }
};
