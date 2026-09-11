<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_barang_pengadaan', function (Blueprint $table): void {
            $table->string('unit_desc', 255)
                ->nullable()
                ->after('detail_jumlah');
            $table->string('vendor_rekomendasi_user', 255)
                ->nullable()
                ->after('unit_desc');
        });
    }

    public function down(): void
    {
        Schema::table('detail_barang_pengadaan', function (Blueprint $table): void {
            $table->dropColumn(['unit_desc', 'vendor_rekomendasi_user']);
        });
    }
};
