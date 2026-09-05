<?php

use App\Http\Controllers\Api\V1\AnggaranUnitController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\DistribusiBarangController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\KepalaBiro2DashboardController;
use App\Http\Controllers\Api\V1\LaporanKerusakanController;
use App\Http\Controllers\Api\V1\LaporanPengadaanController;
use App\Http\Controllers\Api\V1\PembayaranController;
use App\Http\Controllers\Api\V1\PembelianController;
use App\Http\Controllers\Api\V1\PermohonanPengadaanController;
use App\Http\Controllers\Api\V1\RiwayatPengadaanController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\UnitPemohonDashboardController;
use App\Http\Controllers\Api\V1\VerifikasiKerusakanController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/dashboard/kepala-biro-2', KepalaBiro2DashboardController::class)
        ->name('api.v1.dashboard.kepala-biro-2');
    Route::get('/dashboard/unit-pemohon', UnitPemohonDashboardController::class)
        ->name('api.v1.dashboard.unit-pemohon');
    Route::get('/dashboard/krt', [LaporanKerusakanController::class, 'dashboard'])
        ->name('api.v1.dashboard.krt');
    Route::get('/audit-log', [AuditLogController::class, 'index'])
        ->name('api.v1.audit-log.index');
    Route::get('/laporan/pengadaan', [LaporanPengadaanController::class, 'index'])
        ->name('api.v1.laporan.pengadaan.index');
    Route::get('/riwayat-pengadaan', [RiwayatPengadaanController::class, 'index'])
        ->name('api.v1.riwayat-pengadaan.index');

    Route::get('/permohonan-pengadaan', [PermohonanPengadaanController::class, 'index'])
        ->name('api.v1.permohonan-pengadaan.index');
    Route::post('/permohonan-pengadaan', [PermohonanPengadaanController::class, 'store'])
        ->name('api.v1.permohonan-pengadaan.store');
    Route::get('/permohonan-pengadaan/pipeline', [PermohonanPengadaanController::class, 'pipeline'])
        ->name('api.v1.permohonan-pengadaan.pipeline');
    Route::get('/permohonan-pengadaan/{permohonanPengadaan}/timeline', [PermohonanPengadaanController::class, 'timeline'])
        ->name('api.v1.permohonan-pengadaan.timeline');
    Route::get('/permohonan-pengadaan/{permohonanPengadaan}/lampiran', [PermohonanPengadaanController::class, 'attachment'])
        ->name('api.v1.permohonan-pengadaan.attachment');
    Route::get('/permohonan-pengadaan/{permohonanPengadaan}', [PermohonanPengadaanController::class, 'show'])
        ->name('api.v1.permohonan-pengadaan.show');
    Route::post('/permohonan-pengadaan/{permohonanPengadaan}/approval', [PermohonanPengadaanController::class, 'approval'])
        ->name('api.v1.permohonan-pengadaan.approval');

    Route::get('/laporan-kerusakan', [LaporanKerusakanController::class, 'index'])
        ->name('api.v1.laporan-kerusakan.index');
    Route::post('/laporan-kerusakan', [LaporanKerusakanController::class, 'store'])
        ->name('api.v1.laporan-kerusakan.store');
    Route::get('/laporan-kerusakan/{laporanKerusakan}', [LaporanKerusakanController::class, 'show'])
        ->name('api.v1.laporan-kerusakan.show');
    Route::get('/laporan-kerusakan/{laporanKerusakan}/foto', [LaporanKerusakanController::class, 'file'])
        ->name('api.v1.laporan-kerusakan.file');
    Route::post('/laporan-kerusakan/{laporanKerusakan}/teruskan-krt', [LaporanKerusakanController::class, 'forwardToKrt'])
        ->name('api.v1.laporan-kerusakan.forward-krt');
    Route::post('/laporan-kerusakan/{laporanKerusakan}/verifikasi', [LaporanKerusakanController::class, 'verify'])
        ->name('api.v1.laporan-kerusakan.verify');
    Route::get('/verifikasi-kerusakan', [VerifikasiKerusakanController::class, 'index'])
        ->name('api.v1.verifikasi-kerusakan.index');

    Route::get('/pembelian', [PembelianController::class, 'index'])
        ->name('api.v1.pembelian.index');
    Route::get('/distribusi-barang', [DistribusiBarangController::class, 'index'])
        ->name('api.v1.distribusi-barang.index');
    Route::patch('/distribusi-barang/{distribusiBarang}/terima', [DistribusiBarangController::class, 'confirmReceipt'])
        ->name('api.v1.distribusi-barang.confirm-receipt');
    Route::get('/invoice', [InvoiceController::class, 'index'])
        ->name('api.v1.invoice.index');
    Route::get('/invoice/{invoice}/file', [InvoiceController::class, 'file'])
        ->name('api.v1.invoice.file');
    Route::post('/invoice', [InvoiceController::class, 'store'])
        ->name('api.v1.invoice.store');
    Route::put('/invoice/{invoice}', [InvoiceController::class, 'update'])
        ->name('api.v1.invoice.update');
    Route::delete('/invoice/{invoice}', [InvoiceController::class, 'destroy'])
        ->name('api.v1.invoice.destroy');
    Route::get('/pembayaran', [PembayaranController::class, 'index'])
        ->name('api.v1.pembayaran.index');
    Route::post('/pembayaran', [PembayaranController::class, 'store'])
        ->name('api.v1.pembayaran.store');
    Route::put('/pembayaran/{pembayaran}', [PembayaranController::class, 'update'])
        ->name('api.v1.pembayaran.update');
    Route::delete('/pembayaran/{pembayaran}', [PembayaranController::class, 'destroy'])
        ->name('api.v1.pembayaran.destroy');

    Route::get('/anggaran', [AnggaranUnitController::class, 'index'])
        ->name('api.v1.anggaran.index');
    Route::post('/anggaran', [AnggaranUnitController::class, 'store'])
        ->name('api.v1.anggaran.store');
    Route::put('/anggaran/{anggaranUnit}', [AnggaranUnitController::class, 'update'])
        ->name('api.v1.anggaran.update');

    Route::get('/supplier', [SupplierController::class, 'index'])
        ->name('api.v1.supplier.index');
    Route::post('/supplier', [SupplierController::class, 'store'])
        ->name('api.v1.supplier.store');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])
        ->name('api.v1.supplier.update');
    Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])
        ->name('api.v1.supplier.destroy');
});
