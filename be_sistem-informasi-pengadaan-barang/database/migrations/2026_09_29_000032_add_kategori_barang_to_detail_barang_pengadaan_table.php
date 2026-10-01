<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detail_barang_pengadaan', function (Blueprint $table): void {
            $table->string('kategori_barang', 50)
                ->nullable()
                ->after('nama_barang')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('detail_barang_pengadaan', function (Blueprint $table): void {
            $table->dropIndex(['kategori_barang']);
            $table->dropColumn('kategori_barang');
        });
    }
};
