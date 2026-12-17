<?php

use App\Http\Controllers\Api\V1\AnggaranUnitController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DistribusiBarangController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\KasirDashboardController;
use App\Http\Controllers\Api\V1\KepalaBiro2DashboardController;
use App\Http\Controllers\Api\V1\LaporanKerusakanController;
use App\Http\Controllers\Api\V1\LaporanPengadaanController;
use App\Http\Controllers\Api\V1\PembayaranController;
use App\Http\Controllers\Api\V1\PembelianController;
use App\Http\Controllers\Api\V1\PermohonanPengadaanController;
use App\Http\Controllers\Api\V1\RiwayatPengadaanController;
use App\Http\Controllers\Api\V1\SuperAdminController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\UnitKerjaController;
use App\Http\Controllers\Api\V1\UnitPemohonDashboardController;
use App\Http\Controllers\Api\V1\VerifikasiKerusakanController;
use App\Http\Controllers\Api\V1\Wr2DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/unit-kerja', [UnitKerjaController::class, 'index'])
        ->name('api.v1.unit-kerja.index');

    Route::prefix('auth')->middleware('web')->group(function (): void {
        Route::get('/csrf-cookie', [AuthController::class, 'csrfCookie'])
            ->name('api.v1.auth.csrf-cookie');
        Route::post('/register', [AuthController::class, 'register'])
            ->name('api.v1.auth.register');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:auth-login')
            ->name('api.v1.auth.login');
        Route::middleware('auth')->group(function (): void {
            Route::put('/password', [AuthController::class, 'updatePassword'])
                ->middleware('throttle:10,1')
                ->name('api.v1.auth.password.update');
            Route::get('/me', [AuthController::class, 'me'])
                ->name('api.v1.auth.me');
            Route::post('/logout', [AuthController::class, 'logout'])
                ->name('api.v1.auth.logout');
        });

        Route::middleware(['auth', 'role:kepala_biro_2,wakil_rektor_2,unit_pemohon'])->group(function (): void {
            Route::get('/signature', [AuthController::class, 'signature'])
                ->name('api.v1.auth.signature.show');
            Route::post('/signature', [AuthController::class, 'updateSignature'])
                ->name('api.v1.auth.signature.update');
            Route::delete('/signature', [AuthController::class, 'destroySignature'])
                ->name('api.v1.auth.signature.destroy');
        });
    });

    Route::middleware(['web', 'auth'])->group(function (): void {
        Route::prefix('super-admin')->middleware('role:super_admin')->group(function (): void {
            Route::get('/directory', [SuperAdminController::class, 'directory']);
            Route::post('/accounts/{userId}/reset-password', [SuperAdminController::class, 'resetPassword'])
                ->whereNumber('userId')->middleware('throttle:super-admin-reset');
            Route::post('/units', [SuperAdminController::class, 'createUnit']);
            Route::post('/units/merge', [SuperAdminController::class, 'mergeUnits']);
            Route::patch('/units/{unitId}', [SuperAdminController::class, 'renameUnit'])->whereNumber('unitId');
        });
        Route::get('/dashboard/kepala-biro-2', KepalaBiro2DashboardController::class)
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.dashboard.kepala-biro-2');
        Route::get('/dashboard/unit-pemohon', UnitPemohonDashboardController::class)
            ->middleware('role:unit_pemohon')
            ->name('api.v1.dashboard.unit-pemohon');
        Route::get('/dashboard/krt', [LaporanKerusakanController::class, 'dashboard'])
            ->middleware('role:unit_krt')
            ->name('api.v1.dashboard.krt');
        Route::get('/dashboard/kasir', KasirDashboardController::class)
            ->middleware('role:kepala_biro_2,unit_kasir')
            ->name('api.v1.dashboard.kasir');
        Route::get('/dashboard/wr2', Wr2DashboardController::class)
            ->middleware('role:wakil_rektor_2')
            ->name('api.v1.dashboard.wr2');
        Route::get('/krt/laporan-masuk', [LaporanKerusakanController::class, 'incomingForKrt'])
            ->middleware('role:unit_krt')
            ->name('api.v1.krt.laporan-masuk.index');
        Route::get('/krt/laporan-masuk/{laporanKerusakan}', [LaporanKerusakanController::class, 'incomingDetailForKrt'])
            ->middleware('role:unit_krt')
            ->name('api.v1.krt.laporan-masuk.show');
        Route::get('/audit-log', [AuditLogController::class, 'index'])
            ->middleware('role:kepala_biro_2')
            ->name('api.v1.audit-log.index');
        Route::get('/laporan/pengadaan', [LaporanPengadaanController::class, 'index'])
            ->middleware('role:kepala_biro_2,wakil_rektor_2')
            ->name('api.v1.laporan.pengadaan.index');
        Route::get('/laporan/rekapitulasi', [LaporanPengadaanController::class, 'rekapitulasi'])
            ->middleware('role:kepala_biro_2')
            ->name('api.v1.laporan.rekapitulasi');
        Route::get('/laporan/pengadaan/export', [LaporanPengadaanController::class, 'export'])
            ->middleware('role:kepala_biro_2,wakil_rektor_2')
            ->name('api.v1.laporan.pengadaan.export');
        Route::get('/riwayat-pengadaan', [RiwayatPengadaanController::class, 'index'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,wakil_rektor_2')
            ->name('api.v1.riwayat-pengadaan.index');

        Route::get('/permohonan-pengadaan', [PermohonanPengadaanController::class, 'index'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.index');
        Route::post('/permohonan-pengadaan', [PermohonanPengadaanController::class, 'store'])
            ->middleware('role:unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.store');
        Route::get('/permohonan-pengadaan/penomoran-otomatis', [PermohonanPengadaanController::class, 'numberingPreview'])
            ->middleware('role:unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.numbering-preview');
        Route::get('/permohonan-pengadaan/barang-rutin', [PermohonanPengadaanController::class, 'routineItems'])
            ->middleware('role:unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.barang-rutin');
        Route::put('/permohonan-pengadaan/{permohonanPengadaan}/revisi', [PermohonanPengadaanController::class, 'revise'])
            ->middleware('role:unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.revisi');
        Route::get('/permohonan-pengadaan/pending-counts', [PermohonanPengadaanController::class, 'pendingCounts'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.permohonan-pengadaan.pending-counts');
        Route::get('/permohonan-pengadaan/pipeline', [PermohonanPengadaanController::class, 'pipeline'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.permohonan-pengadaan.pipeline');
        Route::get('/permohonan-pengadaan/{permohonanPengadaan}/timeline', [PermohonanPengadaanController::class, 'timeline'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.timeline');
        Route::get('/permohonan-pengadaan/{permohonanPengadaan}/lampiran', [PermohonanPengadaanController::class, 'attachment'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.attachment');
        Route::get('/permohonan-pengadaan/{permohonanPengadaan}/surat-permintaan-pembelian', [PermohonanPengadaanController::class, 'suratPermintaanPembelian'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.surat-permintaan-pembelian');
        Route::get('/permohonan-pengadaan/{permohonanPengadaan}', [PermohonanPengadaanController::class, 'show'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_pemohon,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.show');
        Route::post('/permohonan-pengadaan/{permohonanPengadaan}/approval', [PermohonanPengadaanController::class, 'approval'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,wakil_rektor_2')
            ->name('api.v1.permohonan-pengadaan.approval');

        Route::get('/laporan-kerusakan', [LaporanKerusakanController::class, 'index'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_krt')
            ->name('api.v1.laporan-kerusakan.index');
        Route::post('/laporan-kerusakan', [LaporanKerusakanController::class, 'store'])
            ->middleware('role:unit_pemohon,wakil_rektor_2')
            ->name('api.v1.laporan-kerusakan.store');
        Route::get('/laporan-kerusakan/{laporanKerusakan}', [LaporanKerusakanController::class, 'show'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_krt')
            ->name('api.v1.laporan-kerusakan.show');
        Route::get('/laporan-kerusakan/{laporanKerusakan}/foto', [LaporanKerusakanController::class, 'file'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_krt')
            ->name('api.v1.laporan-kerusakan.file');
        Route::post('/laporan-kerusakan/{laporanKerusakan}/teruskan-krt', [LaporanKerusakanController::class, 'forwardToKrt'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.laporan-kerusakan.forward-krt');
        Route::post('/laporan-kerusakan/{laporanKerusakan}/verifikasi', [LaporanKerusakanController::class, 'verify'])
            ->middleware('role:unit_krt')
            ->name('api.v1.laporan-kerusakan.verify');
        Route::post('/laporan-kerusakan/{laporanKerusakan}/konversi-permohonan', [LaporanKerusakanController::class, 'convertToProcurementRequest'])
            ->middleware('role:kepala_biro_2')
            ->name('api.v1.laporan-kerusakan.convert-permohonan');
        Route::get('/verifikasi-kerusakan', [VerifikasiKerusakanController::class, 'index'])
            ->middleware('role:unit_krt')
            ->name('api.v1.verifikasi-kerusakan.index');

        Route::get('/pembelian', [PembelianController::class, 'index'])
            ->middleware('role:unit_logistik_inventaris,unit_kasir')
            ->name('api.v1.pembelian.index');
        Route::post('/pembelian', [PembelianController::class, 'store'])
            ->middleware('role:unit_logistik_inventaris')
            ->name('api.v1.pembelian.store');
        Route::put('/pembelian/{pembelian}', [PembelianController::class, 'update'])
            ->middleware('role:unit_logistik_inventaris')
            ->name('api.v1.pembelian.update');
        Route::delete('/pembelian/{pembelian}', [PembelianController::class, 'destroy'])
            ->middleware('role:unit_logistik_inventaris')
            ->name('api.v1.pembelian.destroy');
        Route::get('/distribusi-barang', [DistribusiBarangController::class, 'index'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_pemohon')
            ->name('api.v1.distribusi-barang.index');
        Route::patch('/distribusi-barang/{distribusiBarang}/status', [DistribusiBarangController::class, 'updateStatus'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.distribusi-barang.update-status');
        Route::patch('/distribusi-barang/{distribusiBarang}/terima', [DistribusiBarangController::class, 'confirmReceipt'])
            ->middleware('role:unit_pemohon')
            ->name('api.v1.distribusi-barang.confirm-receipt');

        Route::get('/invoice', [InvoiceController::class, 'index'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_kasir')
            ->name('api.v1.invoice.index');
        Route::get('/invoice/pembelian-options', [PembelianController::class, 'index'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_kasir')
            ->name('api.v1.invoice.pembelian-options');
        Route::get('/invoice/{invoice}/file', [InvoiceController::class, 'file'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_kasir')
            ->name('api.v1.invoice.file');
        Route::post('/invoice', [InvoiceController::class, 'store'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris,unit_kasir')
            ->name('api.v1.invoice.store');
        Route::put('/invoice/{invoice}', [InvoiceController::class, 'update'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.invoice.update');
        Route::delete('/invoice/{invoice}', [InvoiceController::class, 'destroy'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.invoice.destroy');
        Route::get('/pembayaran', [PembayaranController::class, 'index'])
            ->middleware('role:kepala_biro_2,unit_kasir')
            ->name('api.v1.pembayaran.index');
        Route::get('/pembayaran/banks', [PembayaranController::class, 'banks'])
            ->middleware('role:kepala_biro_2,unit_kasir')
            ->name('api.v1.pembayaran.banks');
        Route::get('/pembayaran/{pembayaran}/file', [PembayaranController::class, 'file'])
            ->middleware('role:kepala_biro_2,unit_kasir')
            ->name('api.v1.pembayaran.file');
        Route::post('/pembayaran', [PembayaranController::class, 'store'])
            ->middleware('role:kepala_biro_2,unit_kasir')
            ->name('api.v1.pembayaran.store');
        Route::put('/pembayaran/{pembayaran}', [PembayaranController::class, 'update'])
            ->middleware('role:kepala_biro_2,unit_kasir')
            ->name('api.v1.pembayaran.update');
        Route::delete('/pembayaran/{pembayaran}', [PembayaranController::class, 'destroy'])
            ->middleware('role:kepala_biro_2,unit_kasir')
            ->name('api.v1.pembayaran.destroy');

        Route::get('/anggaran', [AnggaranUnitController::class, 'index'])
            ->middleware('role:kepala_biro_2')
            ->name('api.v1.anggaran.index');
        Route::post('/anggaran', [AnggaranUnitController::class, 'store'])
            ->middleware('role:kepala_biro_2')
            ->name('api.v1.anggaran.store');
        Route::put('/anggaran/{anggaranUnit}', [AnggaranUnitController::class, 'update'])
            ->middleware('role:kepala_biro_2')
            ->name('api.v1.anggaran.update');

        Route::get('/supplier/options', [SupplierController::class, 'options'])
            ->middleware('role:unit_pemohon,wakil_rektor_2')
            ->name('api.v1.supplier.options');
        Route::get('/supplier', [SupplierController::class, 'index'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.supplier.index');
        Route::post('/supplier', [SupplierController::class, 'store'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.supplier.store');
        Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.supplier.update');
        Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])
            ->middleware('role:kepala_biro_2,unit_logistik_inventaris')
            ->name('api.v1.supplier.destroy');
    });
});
