<?php

namespace Tests\Feature;

use App\Models\ApprovalPengadaan;
use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\LaporanKerusakan;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VerifikasiKerusakan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_procurement_entities_can_be_persisted_with_their_erd_relationships(): void
    {
        $role = Role::query()->create(['role_name' => 'Unit Pemohon']);
        $user = User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Pemohon FTI',
            'email' => 'pemohon@example.test',
            'password' => 'password',
        ]);

        $permohonan = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'tgl_pengajuan' => '2026-08-15',
            'alasan' => 'Kebutuhan operasional',
            'permohonan_status' => 'Diajukan',
        ]);
        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $permohonan->permohonan_id,
            'nama_barang' => 'Komputer',
            'detail_jumlah' => 2,
            'spesifikasi' => 'RAM 16 GB',
        ]);
        ApprovalPengadaan::query()->create([
            'permohonan_id' => $permohonan->permohonan_id,
            'user_id' => $user->user_id,
            'approval_level' => 1,
            'approval_status' => 'Disetujui',
        ]);

        $laporan = LaporanKerusakan::query()->create([
            'user_id' => $user->user_id,
            'nama_barang' => 'Komputer lama',
            'deskripsi' => 'Tidak dapat dinyalakan',
            'tgl_lapor' => '2026-08-14',
            'laporan_status' => 'Menunggu Verifikasi',
        ]);
        VerifikasiKerusakan::query()->create([
            'user_id' => $user->user_id,
            'laporan_id' => $laporan->laporan_id,
            'hasil' => 'Rusak',
            'catatan' => 'Perlu diganti',
            'verifikasi_tgl' => '2026-08-15',
        ]);

        $supplier = Supplier::query()->create([
            'supplier_name' => 'PT Supplier UKDW',
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
        ]);
        $pembelian = Pembelian::query()->create([
            'permohonan_id' => $permohonan->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2026-08-16',
            'pembelian_status' => 'Dipesan',
        ]);
        $invoice = Invoice::query()->create([
            'pembelian_id' => $pembelian->pembelian_id,
            'invoice_nomor' => 'INV-2026-001',
            'tgl' => '2026-08-16',
            'total' => 20_000_000,
            'invoice_file' => 'invoice/INV-2026-001.pdf',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'DP',
            'pembayaran_jumlah' => 10_000_000,
            'pembayaran_tgl' => '2026-08-17',
            'pembayaran_status' => 'Berhasil',
        ]);
        DistribusiBarang::query()->create([
            'pembelian_id' => $pembelian->pembelian_id,
            'distribusi_tgl' => '2026-08-20',
            'penerima' => 'FTI',
            'distribusi_status' => 'Diterima',
        ]);

        $this->assertTrue($user->role->is($role));
        $this->assertCount(1, $permohonan->detailBarangPengadaan);
        $this->assertCount(1, $permohonan->approvalPengadaan);
        $this->assertCount(1, $laporan->verifikasiKerusakan);
        $this->assertTrue($pembelian->supplier->is($supplier));
        $this->assertCount(1, $pembelian->invoice);
        $this->assertCount(1, $invoice->pembayaran);
        $this->assertCount(1, $pembelian->distribusiBarang);
    }
}
