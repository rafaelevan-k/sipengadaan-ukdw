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
use App\Services\Procurement\InvoicePaymentMonitoringService;
use Carbon\Carbon;
use DomainException;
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
                    'pagination' => [
                        'current_page',
                        'per_page',
                        'total',
                        'last_page',
                        'from',
                        'to',
                    ],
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
                        'pembayaran_file',
                        'pembayaran_file_url',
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
                    'pagination' => [
                        'current_page',
                        'per_page',
                        'total',
                        'last_page',
                        'from',
                        'to',
                    ],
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

        $nextMonthInvoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-API-2035-NEXT-MONTH',
            'tgl' => '2035-09-02',
            'total' => 10_000_000,
            'invoice_file' => 'demo/invoice-api-next-month.pdf',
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

        $this->getJson('/api/v1/invoice?q=INV-API-2035&periode=2035-08')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.period.year', 2035)
            ->assertJsonPath('meta.period.month', 8)
            ->assertJsonPath('meta.query.periode', '2035-08')
            ->assertJsonPath('meta.summary.total_invoice_bulan_ini', 2)
            ->assertJsonPath('meta.summary.total_nominal_value', 150_000_000);

        $this->getJson('/api/v1/invoice?q=INV-API-2035&periode=2035-09')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.invoice_id', $nextMonthInvoice->invoice_id);

        $this->getJson('/api/v1/invoice?q=INV-API-2035&periode=2035-08&limit=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.last_page', 2)
            ->assertJsonPath('meta.pagination.from', 2)
            ->assertJsonPath('meta.pagination.to', 2);

        $this->getJson('/api/v1/invoice?periode=2035-13')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['periode']);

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

        $this->getJson('/api/v1/pembayaran?q=INV-API-2035-PARTIAL&limit=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.last_page', 2)
            ->assertJsonPath('meta.pagination.from', 2)
            ->assertJsonPath('meta.pagination.to', 2);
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
            'tgl_jatuh_tempo' => '2036-01-20',
            'total' => 25_000_000,
        ]);

        $this->assertSame(422, $invoiceResponse->status());

        $invoiceResponse = $this->post('/api/v1/invoice', [
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-001',
            'tgl' => '2036-01-12',
            'tgl_jatuh_tempo' => '2036-01-20',
            'total' => 25_000_000,
            'invoice_file' => UploadedFile::fake()->create(
                'INV-CRUD-2036-001.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.invoice_nomor', 'INV-CRUD-2036-001')
            ->assertJsonPath('data.pembelian_id', $purchase->pembelian_id)
            ->assertJsonPath('data.jatuh_tempo_iso', '2036-01-20');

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
            'tgl_jatuh_tempo' => '2036-01-21',
            'total' => 30_000_000,
            'invoice_file' => $updatedFile,
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.invoice_nomor', 'INV-CRUD-2036-UPDATED')
            ->assertJsonPath('data.total_value', 30_000_000)
            ->assertJsonPath('data.jatuh_tempo_iso', '2036-01-21');

        $invoice->refresh();
        $updatedFilePath = $invoice->invoice_file;
        Storage::disk('public')->assertExists($updatedFilePath);
        Storage::disk('public')->assertMissing($originalFilePath);

        $this->post('/api/v1/pembayaran', [
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 30_000_001,
            'pembayaran_tgl' => '2036-01-14',
            'pembayaran_status' => 'menunggu',
            'pembayaran_file' => UploadedFile::fake()->create(
                'bukti-pembayaran-over-total.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pembayaran_jumlah']);

        $this->post('/api/v1/pembayaran', [
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'termin',
            'pembayaran_jumlah' => 1_000_000,
            'pembayaran_tgl' => '2036-01-14',
            'pembayaran_status' => 'menunggu',
            'pembayaran_file' => UploadedFile::fake()->create(
                'bukti-pembayaran-termin.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pembayaran_jenis']);

        $paymentResponse = $this->post('/api/v1/pembayaran', [
            'invoice_id' => $invoice->invoice_id,
            'nama_bank' => 'BCA',
            'no_rekening' => '0012345678',
            'pembayaran_jenis' => 'DP',
            'pembayaran_jumlah' => 10_000_000,
            'pembayaran_tgl' => '2036-01-14',
            'pembayaran_status' => 'Menunggu',
            'pembayaran_file' => UploadedFile::fake()->create(
                'bukti-pembayaran-2036-001.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.jenis_pembayaran', 'DP')
            ->assertJsonPath('data.status', 'Menunggu');

        $payment = Pembayaran::query()->findOrFail($paymentResponse->json('data.pembayaran_id'));
        $this->assertSame(
            '/api/v1/pembayaran/'.$payment->pembayaran_id.'/file',
            $paymentResponse->json('data.pembayaran_file_url')
        );
        $originalPaymentFilePath = $payment->pembayaran_file;
        Storage::disk('public')->assertExists($originalPaymentFilePath);

        $this->getJson('/api/v1/pembayaran/'.$payment->pembayaran_id.'/file')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->post('/api/v1/pembayaran/'.$payment->pembayaran_id, [
            '_method' => 'PUT',
            'invoice_id' => $invoice->invoice_id,
            'nama_bank' => 'Mandiri',
            'no_rekening' => '0012345678901',
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 30_000_000,
            'pembayaran_tgl' => '2036-01-15',
            'pembayaran_status' => 'berhasil',
            'pembayaran_file' => UploadedFile::fake()->create(
                'bukti-pembayaran-2036-002.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.jenis_pembayaran', 'Pelunasan')
            ->assertJsonPath('data.status', 'Berhasil');

        $payment->refresh();
        $updatedPaymentFilePath = $payment->pembayaran_file;
        Storage::disk('public')->assertExists($updatedPaymentFilePath);
        Storage::disk('public')->assertMissing($originalPaymentFilePath);

        $this->putJson('/api/v1/invoice/'.$invoice->invoice_id, [
            'pembelian_id' => $otherPurchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-MOVED',
            'tgl' => '2036-01-16',
            'tgl_jatuh_tempo' => '2036-01-22',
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
        Storage::disk('public')->assertMissing($updatedPaymentFilePath);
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
            'tgl_jatuh_tempo' => '2036-02-12',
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
            'invoice_nomor' => 'INV-CRUD-2036-DUE-DATE',
            'tgl' => '2036-02-12',
            'tgl_jatuh_tempo' => '2036-02-11',
            'total' => 1_000_000,
            'invoice_file' => UploadedFile::fake()->create(
                'INV-CRUD-2036-DUE-DATE.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tgl_jatuh_tempo']);

        $this->post('/api/v1/invoice', [
            'pembelian_id' => $activePurchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-IMAGE',
            'tgl' => '2036-02-12',
            'tgl_jatuh_tempo' => '2036-02-13',
            'total' => 1_000_000,
            'invoice_file' => UploadedFile::fake()->create('invoice.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['invoice_file']);

        $this->post('/api/v1/invoice', [
            'pembelian_id' => $activePurchase->pembelian_id,
            'invoice_nomor' => 'INV-CRUD-2036-LARGE',
            'tgl' => '2036-02-13',
            'tgl_jatuh_tempo' => '2036-02-14',
            'total' => 1_000_000,
            'invoice_file' => UploadedFile::fake()->create('invoice-large.pdf', 3073, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['invoice_file']);

        $this->post('/api/v1/pembayaran', [
            'invoice_id' => 999_999_999,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 1_000_000,
            'pembayaran_tgl' => '2036-02-14',
            'pembayaran_status' => 'menunggu',
            'pembayaran_file' => UploadedFile::fake()->create('bukti-pembayaran.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pembayaran_file']);

        $this->post('/api/v1/pembayaran', [
            'invoice_id' => 999_999_999,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 1_000_000,
            'pembayaran_tgl' => '2036-02-15',
            'pembayaran_status' => 'menunggu',
            'pembayaran_file' => UploadedFile::fake()->create('bukti-pembayaran-large.pdf', 3073, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pembayaran_file']);

        $this->postJson('/api/v1/pembayaran', [
            'invoice_id' => 999_999_999,
            'pembayaran_jenis' => 'uang_muka',
            'pembayaran_jumlah' => 1_000_000,
            'pembayaran_tgl' => '2036-02-11',
            'pembayaran_status' => 'menunggu',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['invoice_id', 'pembayaran_jenis', 'pembayaran_file']);
    }

    public function test_invoice_service_rechecks_duplicate_purchase_and_cleans_up_rejected_files(): void
    {
        Storage::fake('public');
        $request = $this->createRequest($this->createUser());
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Invoice Guard '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-222222',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2036-06-10',
            'pembelian_status' => 'diproses',
        ]);
        $service = app(InvoicePaymentMonitoringService::class);
        $payload = [
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-SERVICE-FIRST-'.uniqid(),
            'tgl' => '2036-06-12',
            'tgl_jatuh_tempo' => '2036-06-20',
            'total' => 1_000_000,
            'invoice_file' => UploadedFile::fake()->create('invoice-first.pdf', 100, 'application/pdf'),
        ];
        $original = $service->createInvoice($payload);
        $files = Storage::disk('public')->allFiles('invoice');
        $payload['invoice_nomor'] = 'INV-SERVICE-DUPLICATE-'.uniqid();
        $payload['invoice_file'] = UploadedFile::fake()->create('invoice-duplicate.pdf', 100, 'application/pdf');

        try {
            $service->createInvoice($payload);
            $this->fail('A second invoice for the same purchase must be rejected by the service.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('sudah memiliki invoice', $exception->getMessage());
        }

        $this->assertSame(1, Invoice::query()->where('pembelian_id', $purchase->pembelian_id)->count());
        $this->assertDatabaseHas('invoice', ['invoice_id' => $original->invoice_id]);
        $this->assertSame($files, Storage::disk('public')->allFiles('invoice'));
    }

    private function createUser(): User
    {
        $role = Role::query()->create([
            'role_name' => 'Invoice API Role '.uniqid(),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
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
