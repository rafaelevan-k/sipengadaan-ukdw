<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_barang_pengadaan', function (Blueprint $table): void {
            $table->string('satuan', 30)->default('Unit')->after('detail_jumlah');
            $table->unsignedBigInteger('harga_satuan')->default(0)->after('satuan');
            $table->text('catatan')->nullable()->after('spesifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('detail_barang_pengadaan', function (Blueprint $table): void {
            $table->dropColumn(['satuan', 'harga_satuan', 'catatan']);
        });
    }
};
