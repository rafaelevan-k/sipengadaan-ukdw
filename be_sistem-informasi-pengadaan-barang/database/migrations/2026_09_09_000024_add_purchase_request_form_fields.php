<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permohonan_pengadaan', function (Blueprint $table): void {
            $table->string('nama_pengaju', 255)
                ->nullable()
                ->after('user_id');
            $table->string('nomor_tor_kas_bon_permintaan', 150)
                ->nullable()
                ->after('alasan');
            $table->date('tanggal_tor_kas_bon_permintaan')
                ->nullable()
                ->after('nomor_tor_kas_bon_permintaan');
            $table->string('kode_budget_coa', 100)
                ->nullable()
                ->after('tanggal_tor_kas_bon_permintaan');
            $table->string('nama_kegiatan', 255)
                ->nullable()
                ->after('kode_budget_coa');
            $table->date('tanggal_dibutuhkan')
                ->nullable()
                ->after('nama_kegiatan');
            $table->string('tujuan_pengiriman', 255)
                ->nullable()
                ->after('tanggal_dibutuhkan');
            $table->string('surat_permintaan_pembelian_file', 2048)
                ->nullable()
                ->after('lampiran_file');
        });
    }

    public function down(): void
    {
        Schema::table('permohonan_pengadaan', function (Blueprint $table): void {
            $table->dropColumn([
                'nama_pengaju',
                'nomor_tor_kas_bon_permintaan',
                'tanggal_tor_kas_bon_permintaan',
                'kode_budget_coa',
                'nama_kegiatan',
                'tanggal_dibutuhkan',
                'tujuan_pengiriman',
                'surat_permintaan_pembelian_file',
            ]);
        });
    }
};
