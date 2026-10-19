<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\DetailBarangPengadaan;
use App\Models\Invoice;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KasirInvoicePaymentApiTest extends TestCase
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

    public function test_cashier_can_load_invoice_page_data_and_approved_purchase_options(): void
    {
        $cashier = $this->createAccount(Role::UNIT_KASIR, 'Kasir Invoice Page');
        $approvedPurchase = $this->createPurchase('disetujui', 'Pembelian Approved Kasir');
        $pendingPurchase = $this->createPurchase(
            'menunggu_approval_kepala_biro_2',
            'Pembelian Pending Kasir'
        );

        $purchaseResponse = $this->actingAs($cashier)
            ->getJson('/api/v1/pembelian')
            ->assertOk()
            ->assertJsonPath('meta.mode', 'invoice_options');
        $purchaseIds = collect($purchaseResponse->json('data'))->pluck('pembelian_id');

        $this->assertTrue($purchaseIds->contains($approvedPurchase->pembelian_id));
        $this->assertFalse($purchaseIds->contains($pendingPurchase->pembelian_id));

        $this->actingAs($cashier)
            ->getJson('/api/v1/invoice')
            ->assertOk();
        $this->actingAs($cashier)
            ->getJson('/api/v1/pembayaran')
            ->assertOk();
    }

    public function test_cashier_can_upload_invoice_for_an_approved_purchase(): void
    {
        Storage::fake('public');
        $cashier = $this->createAccount(Role::UNIT_KASIR, 'Kasir Upload Invoice');
        $purchase = $this->createPurchase('diproses_pembelian', 'Pembelian Upload Kasir');

        $response = $this->actingAs($cashier)
            ->post('/api/v1/invoice', [
                'pembelian_id' => $purchase->pembelian_id,
                'invoice_nomor' => 'INV-KASIR-'.uniqid(),
                'tgl' => '2036-06-12',
                'tgl_jatuh_tempo' => '2036-06-20',
                'total' => 12_500_000,
                'invoice_file' => UploadedFile::fake()->create('invoice-kasir.pdf', 100, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $this->assertSame($purchase->pembelian_id, $response->json('data.pembelian_id'));
        $this->assertSame('2036-06-20', $response->json('data.jatuh_tempo_iso'));
        $this->assertNotNull($response->json('data.invoice_file'));
        Storage::disk('public')->assertExists($response->json('data.invoice_file'));
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $cashier->user_id,
            'actor_role' => 'Unit Kasir',
            'module' => 'invoice',
            'action' => 'upload',
        ]);
    }

    public function test_invoice_upload_rejects_a_purchase_before_head_approval(): void
    {
        Storage::fake('public');
        $cashier = $this->createAccount(Role::UNIT_KASIR, 'Kasir Reject Invoice');
        $purchase = $this->createPurchase(
            'menunggu_approval_kepala_biro_2',
            'Pembelian Belum Approved Kasir'
        );

        $this->actingAs($cashier)
            ->post('/api/v1/invoice', [
                'pembelian_id' => $purchase->pembelian_id,
                'invoice_nomor' => 'INV-KASIR-REJECT-'.uniqid(),
                'tgl' => '2036-06-12',
                'tgl_jatuh_tempo' => '2036-06-20',
                'total' => 12_500_000,
                'invoice_file' => UploadedFile::fake()->create('invoice-reject.pdf', 100, 'application/pdf'),
            ], ['Accept' => 'application/json'])
            ->assertConflict()
            ->assertJsonPath(
                'message',
                'Invoice hanya dapat diunggah untuk pembelian dari pengajuan yang sudah disetujui Kepala Biro 2.'
            );

        $this->assertDatabaseMissing('invoice', [
            'pembelian_id' => $purchase->pembelian_id,
        ]);
    }

    public function test_used_purchase_options_and_duplicate_uploads_are_rejected_for_head_and_cashier(): void
    {
        Storage::fake('public');

        foreach ([Role::KEPALA_BIRO_2, Role::UNIT_KASIR] as $roleCode) {
            $account = $this->createAccount($roleCode, 'Upload Invoice Unik '.$roleCode);
            $purchase = $this->createPurchase('diproses_pembelian', 'PO Invoice Unik '.$roleCode);
            $this->actingAs($account);
            $options = $this->getJson('/api/v1/invoice/pembelian-options')->assertOk()->json('data');
            $this->assertContains($purchase->pembelian_id, array_column($options, 'pembelian_id'));

            $payload = [
                'pembelian_id' => $purchase->pembelian_id,
                'invoice_nomor' => 'INV-UNIQUE-'.uniqid(),
                'tgl' => '2036-06-12',
                'tgl_jatuh_tempo' => '2036-06-20',
                'total' => 12_500_000,
                'invoice_file' => UploadedFile::fake()->create('invoice-unique.pdf', 100, 'application/pdf'),
            ];
            $created = $this->post('/api/v1/invoice', $payload, ['Accept' => 'application/json'])
                ->assertCreated();
            $invoiceId = $created->json('data.invoice_id');
            $files = Storage::disk('public')->allFiles('invoice');

            $options = $this->getJson('/api/v1/invoice/pembelian-options')->assertOk()->json('data');
            $this->assertNotContains($purchase->pembelian_id, array_column($options, 'pembelian_id'));
            if ($roleCode === Role::UNIT_KASIR) {
                $options = $this->getJson('/api/v1/pembelian')->assertOk()->json('data');
                $this->assertNotContains($purchase->pembelian_id, array_column($options, 'pembelian_id'));
            }

            // A different invoice number must not bypass uniqueness per PO.
            $payload['invoice_nomor'] = 'INV-DUPLICATE-'.uniqid();
            $payload['invoice_file'] = UploadedFile::fake()->create('invoice-duplicate.pdf', 100, 'application/pdf');
            $this->post('/api/v1/invoice', $payload, ['Accept' => 'application/json'])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['pembelian_id']);
            $this->assertSame(1, Invoice::query()->where('pembelian_id', $purchase->pembelian_id)->count());
            $this->assertSame($files, Storage::disk('public')->allFiles('invoice'));

            if ($roleCode === Role::KEPALA_BIRO_2) {
                unset($payload['invoice_file']);
                $this->putJson('/api/v1/invoice/'.$invoiceId, $payload)
                    ->assertOk()
                    ->assertJsonPath('data.pembelian_id', $purchase->pembelian_id);

                $this->deleteJson('/api/v1/invoice/'.$invoiceId)->assertOk();
                $options = $this->getJson('/api/v1/invoice/pembelian-options')->assertOk()->json('data');
                $this->assertContains($purchase->pembelian_id, array_column($options, 'pembelian_id'));
            }
        }
    }

    public function test_head_cannot_move_an_invoice_to_a_purchase_that_already_has_an_invoice(): void
    {
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Edit Invoice Unik');
        $firstPurchase = $this->createPurchase('diproses_pembelian', 'PO Edit Pertama');
        $secondPurchase = $this->createPurchase('diproses_pembelian', 'PO Edit Kedua');
        $firstInvoice = Invoice::query()->create([
            'pembelian_id' => $firstPurchase->pembelian_id,
            'invoice_nomor' => 'INV-MOVE-FIRST-'.uniqid(),
            'tgl' => '2036-06-12',
            'tgl_jatuh_tempo' => '2036-06-20',
            'total' => 1_000_000,
        ]);
        Invoice::query()->create([
            'pembelian_id' => $secondPurchase->pembelian_id,
            'invoice_nomor' => 'INV-MOVE-SECOND-'.uniqid(),
            'tgl' => '2036-06-12',
            'tgl_jatuh_tempo' => '2036-06-20',
            'total' => 1_000_000,
        ]);

        $this->actingAs($head)->putJson('/api/v1/invoice/'.$firstInvoice->invoice_id, [
            'pembelian_id' => $secondPurchase->pembelian_id,
            'invoice_nomor' => $firstInvoice->invoice_nomor,
            'tgl' => '2036-06-12',
            'tgl_jatuh_tempo' => '2036-06-20',
            'total' => 1_000_000,
        ])->assertUnprocessable()->assertJsonValidationErrors(['pembelian_id']);

        $this->assertSame($firstPurchase->pembelian_id, $firstInvoice->fresh()->pembelian_id);
    }

    private function createPurchase(string $requestStatus, string $label): Pembelian
    {
        $role = Role::query()->firstOrCreate([
            'role_name' => Role::displayNameFor(Role::UNIT_PEMOHON),
        ]);
        $user = User::query()->create([
            'role_id' => $role->role_id,
            'unit_pemohon' => 'Unit '.$label,
            'email' => uniqid('kasir-invoice-', true).'@example.test',
            'password' => 'password',
        ]);
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2036-06-01',
            'alasan' => 'Kebutuhan pengujian invoice kasir.',
            'estimasi_anggaran' => 20_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => $requestStatus,
        ]);
        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $label,
            'detail_jumlah' => 2,
            'spesifikasi' => 'Spesifikasi pengujian upload invoice kasir.',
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
            'tgl_pesan' => '2036-06-05',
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
            'email' => uniqid('kasir-account-', true).'@example.test',
            'password' => 'password',
        ]);
    }
}
