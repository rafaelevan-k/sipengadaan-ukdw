<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\DetailBarangPengadaan;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KasirPaymentHistoryApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([
            Authenticate::class,
            EnsureUserHasRole::class,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_payment_history_is_limited_to_cashier_and_head_roles(): void
    {
        $cashier = $this->createAccount(Role::UNIT_KASIR, 'Kasir Payment History');
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Payment History');
        $logistics = $this->createAccount(Role::UNIT_LOGISTIK_INVENTARIS, 'Logistik Payment History');

        $this->getJson('/api/v1/pembayaran')->assertUnauthorized();

        $this->actingAs($cashier)
            ->getJson('/api/v1/pembayaran')
            ->assertOk();

        $this->actingAs($head)
            ->getJson('/api/v1/pembayaran')
            ->assertOk();

        $this->actingAs($logistics)
            ->getJson('/api/v1/pembayaran')
            ->assertForbidden();
    }

    public function test_history_returns_page_details_filters_and_period_metadata(): void
    {
        Carbon::setTestNow('2036-05-20 09:00:00');
        $cashier = $this->createAccount(Role::UNIT_KASIR, 'Kasir Payment History Data');
        $purchase = $this->createPurchase('disetujui', 'Printer History');
        $invoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-HISTORY-2036-001',
            'tgl' => '2036-05-10',
            'total' => 1_000_000,
            'invoice_file' => 'demo/history-invoice.pdf',
        ]);

        $dp = Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 500_000,
            'pembayaran_tgl' => '2036-05-11',
            'pembayaran_status' => 'berhasil',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'termin',
            'pembayaran_jumlah' => 100_000,
            'pembayaran_tgl' => '2036-05-12',
            'pembayaran_status' => 'diproses',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 500_000,
            'pembayaran_tgl' => '2036-04-30',
            'pembayaran_status' => 'menunggu',
        ]);

        $cancelledPurchase = $this->createPurchase('disetujui', 'Cancelled History');
        $cancelledPurchase->update(['pembelian_status' => 'dibatalkan']);
        $cancelledInvoice = Invoice::query()->create([
            'pembelian_id' => $cancelledPurchase->pembelian_id,
            'invoice_nomor' => 'INV-HISTORY-2036-CANCELLED',
            'tgl' => '2036-05-13',
            'total' => 99_000,
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $cancelledInvoice->invoice_id,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 99_000,
            'pembayaran_tgl' => '2036-05-13',
            'pembayaran_status' => 'berhasil',
        ]);

        $response = $this->actingAs($cashier)
            ->getJson('/api/v1/pembayaran?periode=bulan_ini')
            ->assertOk()
            ->assertJsonPath('meta.query.date_from', '2036-05-01')
            ->assertJsonPath('meta.query.date_to', '2036-05-31')
            ->assertJsonPath('meta.summary.termin', 1);

        $this->assertSame(2, $response->json('meta.total'));
        $this->assertCount(2, $response->json('data'));

        $this->actingAs($cashier)
            ->getJson('/api/v1/pembayaran?periode=bulan_ini&limit=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.last_page', 2);

        $this->assertNotContains(
            $cancelledInvoice->invoice_id,
            collect($response->json('data'))->pluck('invoice_id')->all()
        );

        $rows = collect($response->json('data'))->keyBy('pembayaran_id');
        $dpRow = $rows->get($dp->pembayaran_id);

        $this->assertSame('INV-HISTORY-2036-001', $dpRow['no_invoice']);
        $this->assertSame('Supplier Printer History', $dpRow['supplier']);
        $this->assertSame('Printer History', $dpRow['barang']);
        $this->assertSame('Rp 500.000', $dpRow['jumlah_pembayaran']);
        $this->assertSame('2036-05-10', $dpRow['invoice_tanggal_iso']);
        $this->assertSame('2036-05-05', $dpRow['pembelian_tanggal_iso']);
        $this->assertSame('Dibayar Sebagian', $dpRow['invoice_status']);
        $this->assertSame('Rp 500.000', $dpRow['invoice_paid']);
        $this->assertSame('Rp 500.000', $dpRow['invoice_remaining']);
        $this->assertSame(3, $dpRow['payment_count']);
        $this->assertCount(3, $dpRow['riwayat_pembayaran']);
        $this->assertSame(2, $dpRow['payment_sequence']);

        $dpFilterResponse = $this->actingAs($cashier)
            ->getJson('/api/v1/pembayaran?jenis=DP%2030%25')
            ->assertOk();
        $dpFilterRows = collect($dpFilterResponse->json('data'));
        $this->assertGreaterThanOrEqual(1, $dpFilterRows->count());
        $this->assertTrue($dpFilterRows->every(fn (array $row): bool => $row['jenisCode'] === 'dp'));
        $this->assertTrue($dpFilterRows->contains('pembayaran_id', $dp->pembayaran_id));

        $this->actingAs($cashier)
            ->getJson('/api/v1/pembayaran?q=PBL-2036-'.$purchase->pembelian_id)
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->actingAs($cashier)
            ->getJson('/api/v1/pembayaran?date_from=2036-04-30&date_to=2036-04-30')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.jenisCode', 'pelunasan');
    }

    public function test_history_rejects_an_invalid_date_range(): void
    {
        $cashier = $this->createAccount(Role::UNIT_KASIR, 'Kasir Invalid History Filter');

        $this->actingAs($cashier)
            ->getJson('/api/v1/pembayaran?date_from=2036-05-20&date_to=2036-05-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_to']);
    }

    private function createPurchase(string $requestStatus, string $label): Pembelian
    {
        $role = Role::query()->firstOrCreate([
            'role_name' => Role::displayNameFor(Role::UNIT_PEMOHON),
        ]);
        $user = User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Pemohon '.$label,
            'nik' => '91'.random_int(10000000, 99999999),
            'unit_pemohon' => 'Unit '.$label,
            'email' => uniqid('payment-history-', true).'@example.test',
            'password' => 'password',
        ]);
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2036-05-01',
            'alasan' => 'Kebutuhan pengujian riwayat pembayaran.',
            'estimasi_anggaran' => 1_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => $requestStatus,
        ]);
        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $label,
            'detail_jumlah' => 1,
            'spesifikasi' => 'Spesifikasi pengujian riwayat pembayaran.',
        ]);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier '.$label,
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);

        return Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2036-05-05',
            'pembelian_status' => 'diproses',
        ]);
    }

    private function createAccount(string $roleCode, string $name): User
    {
        $role = Role::query()->firstOrCreate([
            'role_name' => Role::displayNameFor($roleCode),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => $name,
            'nik' => '92'.random_int(10000000, 99999999),
            'email' => uniqid('payment-history-account-', true).'@example.test',
            'password' => 'password',
        ]);
    }
}
