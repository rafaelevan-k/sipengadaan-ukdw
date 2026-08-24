<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier', function (Blueprint $table) {
            $table->string('contact_person')->nullable()->after('supplier_name');
            $table->string('jenis_barang', 100)->default('Lainnya')->after('no_telp');
            $table->index('jenis_barang');
        });
    }

    public function down(): void
    {
        Schema::table('supplier', function (Blueprint $table) {
            $table->dropIndex(['jenis_barang']);
            $table->dropColumn(['contact_person', 'jenis_barang']);
        });
    }
};
