<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InvoicePaymentApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_invoice_and_payment_monitoring_contracts(): void
    {
        $invoiceResponse = $this->getJson('/api/v1/invoice')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'invoice_id',
                        'pembelian_id',
                        'permohonan_id',
                        'id',
                        'supplier',
                        'barang',
                        'qty',
                        'total',
                        'tanggal',
                        'jenis',
                        'status',
                        'statusCode',
                        'paid',
                        'remaining',
                        'invoice_file',
                        'invoice_file_url',
                        'pembayaran',
                    ],
                ],
                'meta' => [
                    'summary' => [
                        'total_invoice_bulan_ini',
                        'belum_dibayar',
                        'pembayaran_dp',
                        'pembayaran_lunas',
                        'total_nominal',
                        'total_nominal_value',
                        'period',
                    ],
                    'total',
                    'limit',
                    'statuses',
                    'period',
                    'generated_at',
                ],
            ]);

        $this->assertIsInt($invoiceResponse->json('meta.summary.belum_dibayar'));

        $this->getJson('/api/v1/pembayaran')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'pembayaran_id',
                        'id_pembayaran',
                        'invoice_id',
                        'no_invoice',
                        'supplier',
                        'barang',
                        'jenis_pembayaran',
                        'jumlah_pembayaran',
                        'tanggal_pembayaran',
                        'status',
                        'statusCode',
                    ],
                ],
                'meta' => [
                    'summary' => [
                        'total_pembayaran',
                        'total_nominal',
                        'total_nominal_value',
                        'pembayaran_dp',
                        'pelunasan',
                    ],
                    'total',
                    'limit',
                    'statuses',
                    'types',
                    'generated_at',
                ],
            ]);
    }

    public function test_invoice_status_is_calculated_from_successful_payments_and_payment_filters_work(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $baselinePayments = $this->getJson('/api/v1/pembayaran')->assertOk();
        $baselinePaymentSummary = $baselinePayments->json('meta.summary');
        $user = $this->createUser();
        $request = $this->createRequest($user);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Invoice API '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-20',
            'pembelian_status' => 'diproses',
        ]);
        $partialInvoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-API-2035-PARTIAL',
            'tgl' => '2035-08-21',
            'total' => 100_000_000,
            'invoice_file' => 'demo/invoice-api-partial.pdf',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $partialInvoice->invoice_id,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 30_000_000,
            'pembayaran_tgl' => '2035-08-22',
            'pembayaran_status' => 'berhasil',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $partialInvoice->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 70_000_000,
            'pembayaran_tgl' => '2035-08-24',
            'pembayaran_status' => 'menunggu',
        ]);

        $fullInvoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-API-2035-FULL',
            'tgl' => '2035-08-23',
            'total' => 50_000_000,
            'invoice_file' => 'demo/invoice-api-full.pdf',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $fullInvoice->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 50_000_000,
            'pembayaran_tgl' => '2035-08-24',
            'pembayaran_status' => 'berhasil',
        ]);

        $response = $this->getJson('/api/v1/invoice')
            ->assertOk()
            ->assertJsonPath('meta.summary.total_invoice_bulan_ini', 2)
            ->assertJsonPath('meta.summary.belum_dibayar', 1)
            ->assertJsonPath('meta.summary.pembayaran_dp', 1)
            ->assertJsonPath('meta.summary.pembayaran_lunas', 1)
            ->assertJsonPath('meta.summary.total_nominal_value', 150_000_000);

        $items = collect($response->json('data'))->keyBy('invoice_id');

        $this->assertSame('Dibayar Sebagian', $items[$partialInvoice->invoice_id]['status']);
        $this->assertSame('dibayar_sebagian', $items[$partialInvoice->invoice_id]['statusCode']);
        $this->assertSame('Pelunasan', $items[$partialInvoice->invoice_id]['jenis']);
        $this->assertSame('Rp 30.000.000', $items[$partialInvoice->invoice_id]['paid']);
        $this->assertSame('Rp 70.000.000', $items[$partialInvoice->invoice_id]['remaining']);
        $this->assertCount(2, $items[$partialInvoice->invoice_id]['pembayaran']);
        $this->assertSame('Lunas', $items[$fullInvoice->invoice_id]['status']);

        $this->getJson('/api/v1/invoice?q=INV-API-2035-PARTIAL&status=dibayar_sebagian')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_id', $partialInvoice->invoice_id);

        $paymentResponse = $this->getJson('/api/v1/pembayaran')
            ->assertOk()
            ->assertJsonPath(
                'meta.summary.total_pembayaran',
                $baselinePaymentSummary['total_pembayaran'] + 3
            )
            ->assertJsonPath(
                'meta.summary.total_nominal_value',
                $baselinePaymentSummary['total_nominal_value'] + 150_000_000
            )
            ->assertJsonPath(
                'meta.summary.pembayaran_dp',
                $baselinePaymentSummary['pembayaran_dp'] + 1
            )
            ->assertJsonPath(
                'meta.summary.pelunasan',
                $baselinePaymentSummary['pelunasan'] + 2
            )
            ->assertJsonPath('meta.summary.menunggu', $baselinePaymentSummary['menunggu'] + 1)
            ->assertJsonPath('meta.summary.berhasil', $baselinePaymentSummary['berhasil'] + 2);

        $this->assertSame($baselinePayments->json('meta.total') + 3, $paymentResponse->json('meta.total'));

        $this->getJson('/api/v1/pembayaran?q=INV-API-2035-PARTIAL&jenis=DP&status=Berhasil')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.no_invoice', 'INV-API-2035-PARTIAL')
            ->assertJsonPath('data.0.jenis_pembayaran', 'DP')
            ->assertJsonPath('data.0.status', 'Berhasil');
    }

    public function test_it_supports_invoice_and_payment_crud_with_business_constraints(): void
    {
        Storage::fake('public');
        $user = $this->createUser();
        $request = $this->createRequest($user);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Invoice CRUD '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-111111',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2036-01-10',
            'pembelian_status' => 'diproses',
        ]);
        $otherPurchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2036-01-11',
            'pembelian_status' => 'diproses',
        ]);

        $invoiceResponse = $this->postJson('/api/v1/invoice', [
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-001',
            'tgl' => '2036-01-12',
            'total' => 25_000_000,
        ]);

        $this->assertSame(422, $invoiceResponse->status());

        $invoiceResponse = $this->post('/api/v1/invoice', [
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-001',
            'tgl' => '2036-01-12',
            'total' => 25_000_000,
            'invoice_file' => UploadedFile::fake()->create(
                'INV-CRUD-2036-001.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.invoice_nomor', 'INV-CRUD-2036-001')
            ->assertJsonPath('data.pembelian_id', $purchase->pembelian_id);

        $invoice = Invoice::query()->findOrFail($invoiceResponse->json('data.invoice_id'));
        $originalFilePath = $invoice->invoice_file;
        Storage::disk('public')->assertExists($originalFilePath);

        $this->getJson('/api/v1/invoice/'.$invoice->invoice_id.'/file')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $updatedFile = UploadedFile::fake()->create(
            'INV-CRUD-2036-UPDATED.pdf',
            100,
            'application/pdf'
        );
        $this->post('/api/v1/invoice/'.$invoice->invoice_id, [
            '_method' => 'PUT',
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-UPDATED',
            'tgl' => '2036-01-13',
            'total' => 30_000_000,
            'invoice_file' => $updatedFile,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.invoice_nomor', 'INV-CRUD-2036-UPDATED')
            ->assertJsonPath('data.total_value', 30_000_000);

        $invoice->refresh();
        $updatedFilePath = $invoice->invoice_file;
        Storage::disk('public')->assertExists($updatedFilePath);
        Storage::disk('public')->assertMissing($originalFilePath);

        $paymentResponse = $this->postJson('/api/v1/pembayaran', [
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'DP',
            'pembayaran_jumlah' => 10_000_000,
            'pembayaran_tgl' => '2036-01-14',
            'pembayaran_status' => 'Menunggu',
        ])
            ->assertCreated()
            ->assertJsonPath('data.jenis_pembayaran', 'DP')
            ->assertJsonPath('data.status', 'Menunggu');

        $payment = Pembayaran::query()->findOrFail($paymentResponse->json('data.pembayaran_id'));

        $this->putJson('/api/v1/pembayaran/'.$payment->pembayaran_id, [
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 30_000_000,
            'pembayaran_tgl' => '2036-01-15',
            'pembayaran_status' => 'berhasil',
        ])
            ->assertOk()
            ->assertJsonPath('data.jenis_pembayaran', 'Pelunasan')
            ->assertJsonPath('data.status', 'Berhasil');

        $this->putJson('/api/v1/invoice/'.$invoice->invoice_id, [
            'pembelian_id' => $otherPurchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-MOVED',
            'tgl' => '2036-01-16',
            'total' => 30_000_000,
        ])
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Invoice yang sudah memiliki pembayaran tidak dapat dipindahkan ke pembelian lain.'
            );

        $this->deleteJson('/api/v1/invoice/'.$invoice->invoice_id)
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Invoice tidak dapat dihapus karena sudah memiliki transaksi pembayaran.'
            );

        $this->deleteJson('/api/v1/pembayaran/'.$payment->pembayaran_id)
            ->assertOk()
            ->assertJsonPath('message', "Pembayaran {$payment->pembayaran_id} berhasil dihapus.");

        $this->deleteJson('/api/v1/invoice/'.$invoice->invoice_id)
            ->assertOk()
            ->assertJsonPath('message', 'Invoice INV-CRUD-2036-UPDATED berhasil dihapus.');

        $this->assertDatabaseMissing('invoice', ['invoice_id' => $invoice->invoice_id]);
        $this->assertDatabaseMissing('pembayaran', ['pembayaran_id' => $payment->pembayaran_id]);
        Storage::disk('public')->assertMissing($updatedFilePath);
    }

    public function test_invoice_and_payment_crud_validates_schema_values(): void
    {
        $user = $this->createUser();
        $request = $this->createRequest($user);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Invoice Validation '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-222222',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $cancelledPurchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2036-02-10',
            'pembelian_status' => 'dibatalkan',
        ]);

        $this->post('/api/v1/invoice', [
            'pembelian_id' => $cancelledPurchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-CANCELLED',
            'tgl' => '2036-02-11',
            'total' => 1_000_000,
            'invoice_file' => UploadedFile::fake()->create(
                'INV-CRUD-2036-CANCELLED.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pembelian_id']);

        $activePurchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2036-02-11',
            'pembelian_status' => 'diproses',
        ]);

        $this->post('/api/v1/invoice', [
            'pembelian_id' => $activePurchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-IMAGE',
            'tgl' => '2036-02-12',
            'total' => 1_000_000,
            'invoice_file' => UploadedFile::fake()->create('invoice.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['invoice_file']);

        $this->post('/api/v1/invoice', [
            'pembelian_id' => $activePurchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-LARGE',
            'tgl' => '2036-02-13',
            'total' => 1_000_000,
            'invoice_file' => UploadedFile::fake()->create('invoice-large.pdf', 3073, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['invoice_file']);

        $this->postJson('/api/v1/pembayaran', [
            'invoice_id' => 999_999_999,
            'pembayaran_jenis' => 'uang_muka',
            'pembayaran_jumlah' => 1_000_000,
            'pembayaran_tgl' => '2036-02-11',
            'pembayaran_status' => 'menunggu',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['invoice_id', 'pembayaran_jenis']);
    }

    private function createUser(): User
    {
        $role = Role::query()->create([
            'role_name' => 'Invoice API Role '.uniqid(),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Pemohon Invoice API',
            'email' => uniqid('invoice-api-', true).'@example.test',
            'password' => 'password',
        ]);
    }

    private function createRequest(User $user): PermohonanPengadaan
    {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => 'Unit Invoice API',
            'tgl_pengajuan' => '2035-08-19',
            'alasan' => 'Kebutuhan pengujian invoice dan pembayaran.',
            'estimasi_anggaran' => 150_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'diproses_pembelian',
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => 'Perangkat Invoice API',
            'detail_jumlah' => 10,
            'spesifikasi' => 'Spesifikasi pengujian monitoring invoice.',
        ]);

        return $request;
    }
}
