<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\DetailBarangPengadaan;
use App\Models\ApprovalPengadaan;
use App\Models\Invoice;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PembelianApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_the_purchase_monitoring_contract_used_by_the_page(): void
    {
        $response = $this->getJson('/api/v1/pembelian')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'pembelian_id',
                        'permohonan_id',
                        'id',
                        'supplier',
                        'supplierType',
                        'barang',
                        'qty',
                        'tanggal',
                        'status',
                        'status_code',
                    ],
                ],
                'meta' => [
                    'total',
                    'limit',
                    'statuses',
                    'generated_at',
                ],
            ]);

        $this->assertIsInt($response->json('meta.total'));
    }

    public function test_it_lists_only_real_purchases_and_keeps_approved_requests_available_for_po_creation(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $baseline = $this->getJson('/api/v1/pembelian')
            ->assertOk();
        $baselineTotal = $baseline->json('meta.total');

        $user = $this->createUser();
        $waitingRequest = $this->createRequest(
            $user,
            '2035-08-24',
            'disetujui',
            'Meja Rapat Monitoring',
            6
        );
        $this->createApproval($waitingRequest, $user, ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2);
        $this->createApproval($waitingRequest, $user, ApprovalPengadaan::LEVEL_KEPALA_BIRO_2);
        $activeRequest = $this->createRequest(
            $user,
            '2035-08-20',
            'diproses_pembelian',
            'Laptop Monitoring',
            4
        );
        $completedRequest = $this->createRequest(
            $user,
            '2035-08-01',
            'selesai',
            'Kursi Monitoring',
            12
        );

        $supplierName = 'Supplier Pembelian API '.uniqid();
        $supplier = Supplier::query()->create([
            'supplier_name' => $supplierName,
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $activePurchase = Pembelian::query()->create([
            'permohonan_id' => $activeRequest->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => 'dipesan',
        ]);
        $completedPurchase = Pembelian::query()->create([
            'permohonan_id' => $completedRequest->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-02',
            'pembelian_status' => 'selesai',
        ]);

        $response = $this->getJson('/api/v1/pembelian')
            ->assertOk()
            ->assertJsonPath('meta.total', $baselineTotal + 2);

        $items = collect($response->json('data'))->keyBy('permohonan_id');
        $availableRequests = collect($response->json('meta.available_requests'))->keyBy('permohonan_id');

        $this->assertFalse($items->has($waitingRequest->permohonan_id));
        $this->assertTrue($availableRequests->has($waitingRequest->permohonan_id));
        $this->assertSame('—', $availableRequests[$waitingRequest->permohonan_id]['supplier']);
        $this->assertSame('Menunggu Pembuatan PO', $availableRequests[$waitingRequest->permohonan_id]['status']);
        $this->assertSame('menunggu_supplier', $availableRequests[$waitingRequest->permohonan_id]['status_code']);
        $this->assertSame($supplierName, $items[$activeRequest->permohonan_id]['supplier']);
        $this->assertSame('Dipesan', $items[$activeRequest->permohonan_id]['status']);
        $this->assertSame('dipesan', $items[$activeRequest->permohonan_id]['status_code']);
        $this->assertSame('Selesai', $items[$completedRequest->permohonan_id]['status']);
        $this->assertSame('selesai', $items[$completedRequest->permohonan_id]['status_code']);
        $this->assertArrayNotHasKey('statusPembelian', $items[$activeRequest->permohonan_id]);
        $this->assertArrayNotHasKey('statusPO', $items[$activeRequest->permohonan_id]);
        $this->assertSame(
            sprintf('PBL-2035-%04d', $activePurchase->pembelian_id),
            $items[$activeRequest->permohonan_id]['id']
        );
        $this->assertSame(
            sprintf('PBL-2035-%04d', $completedPurchase->pembelian_id),
            $items[$completedRequest->permohonan_id]['id']
        );

        $this->getJson('/api/v1/pembelian?status=dipesan')
            ->assertOk()
            ->assertJsonPath('data.0.permohonan_id', $activeRequest->permohonan_id);
        $this->getJson('/api/v1/pembelian?q=Meja%20Rapat%20Monitoring')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_it_requires_logistics_head_and_required_wr2_approvals_before_creating_a_po(): void
    {
        $user = $this->createUser();
        $request = $this->createRequest(
            $user,
            '2035-08-24',
            'disetujui',
            'Laptop Approval Chain',
            2,
            100_000_001
        );
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Approval Chain '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);

        $payload = [
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-25',
            'pembelian_status' => 'dipesan',
        ];

        $this->postJson('/api/v1/pembelian', $payload)
            ->assertConflict()
            ->assertJsonPath(
                'message',
                'PO belum dapat dibuat karena verifikasi Unit Logistik belum disetujui.'
            );

        $this->createApproval($request, $user, ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2);
        $this->createApproval(
            $request,
            $user,
            ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            true
        );

        $this->postJson('/api/v1/pembelian', $payload)
            ->assertConflict()
            ->assertJsonPath(
                'message',
                'PO belum dapat dibuat karena approval Wakil Rektor 2 masih diperlukan.'
            );

        $this->createApproval($request, $user, ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2);

        $created = $this->postJson('/api/v1/pembelian', $payload)
            ->assertCreated()
            ->assertJsonPath('data.permohonan_id', $request->permohonan_id)
            ->assertJsonPath('data.supplier_id', $supplier->supplier_id)
            ->assertJsonPath('data.status_code', 'dipesan');

        $this->assertDatabaseHas('pembelian', [
            'pembelian_id' => $created->json('data.pembelian_id'),
            'permohonan_id' => $request->permohonan_id,
        ]);
        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'permohonan_status' => 'diproses_pembelian',
        ]);
    }

    public function test_it_supports_updating_and_deleting_a_po_without_downstream_transactions(): void
    {
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
        $user = $this->createUser(Role::UNIT_LOGISTIK_INVENTARIS);
        $this->actingAs($user);
        $request = $this->createRequest(
            $user,
            '2035-08-20',
            'disetujui',
            'Monitor Approval Chain',
            1
        );
        $this->createApproval($request, $user, ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2);
        $this->createApproval($request, $user, ApprovalPengadaan::LEVEL_KEPALA_BIRO_2);

        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier CRUD Pembelian '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $replacementSupplier = Supplier::query()->create([
            'supplier_name' => 'Supplier CRUD Pengganti '.uniqid(),
            'alamat' => 'Sleman',
            'no_telp' => '0274-111111',
            'jenis_barang' => 'Peralatan TI',
        ]);

        $created = $this->postJson('/api/v1/pembelian', [
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => 'dipesan',
        ])->assertCreated();
        $purchaseId = $created->json('data.pembelian_id');

        $this->putJson("/api/v1/pembelian/{$purchaseId}", [
            'supplier_id' => $replacementSupplier->supplier_id,
            'tgl_pesan' => '2035-08-22',
            'pembelian_status' => 'diproses',
        ])->assertOk()
            ->assertJsonPath('data.supplier_id', $replacementSupplier->supplier_id)
            ->assertJsonPath('data.status_code', 'diproses');

        $this->deleteJson("/api/v1/pembelian/{$purchaseId}")
            ->assertOk()
            ->assertJsonPath('message', sprintf('PO PBL-2035-%04d berhasil dihapus.', $purchaseId));

        $this->assertDatabaseMissing('pembelian', ['pembelian_id' => $purchaseId]);
        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'permohonan_status' => 'disetujui',
        ]);
    }

    public function test_it_does_not_delete_a_po_with_invoice_or_distribution(): void
    {
        $user = $this->createUser();
        $request = $this->createRequest(
            $user,
            '2035-08-18',
            'disetujui',
            'Printer Approval Chain',
            1
        );
        $this->createApproval($request, $user, ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2);
        $this->createApproval($request, $user, ApprovalPengadaan::LEVEL_KEPALA_BIRO_2);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Delete Guard '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);

        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-19',
            'pembelian_status' => 'dipesan',
        ]);
        Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-PO-GUARD-'.uniqid(),
            'tgl' => '2035-08-20',
            'total' => 100000,
            'invoice_file' => null,
        ]);

        $this->deleteJson("/api/v1/pembelian/{$purchase->pembelian_id}")
            ->assertConflict()
            ->assertJsonPath(
                'message',
                'PO tidak dapat dihapus karena sudah memiliki invoice atau distribusi barang.'
            );
        $this->assertDatabaseHas('pembelian', ['pembelian_id' => $purchase->pembelian_id]);
    }

    public function test_head_cannot_list_create_update_or_delete_purchase_orders(): void
    {
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
        $head = $this->createUser(Role::KEPALA_BIRO_2);
        $request = $this->createRequest($head, '2035-08-20', 'disetujui', 'PO Terlindungi', 1);
        $this->createApproval($request, $head, ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2);
        $this->createApproval($request, $head, ApprovalPengadaan::LEVEL_KEPALA_BIRO_2);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier PO Terlindungi '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $payload = [
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => 'dipesan',
        ];
        $purchase = Pembelian::query()->create($payload);
        $original = $purchase->fresh()->getAttributes();
        $originalCount = Pembelian::query()->count();
        $this->actingAs($head);

        $this->getJson('/api/v1/pembelian')->assertForbidden();
        $this->getJson('/api/v1/pembelian?for_invoice=1')->assertForbidden();
        $this->postJson('/api/v1/pembelian', $payload)->assertForbidden();
        unset($payload['permohonan_id']);
        $payload['pembelian_status'] = 'dibatalkan';
        $this->putJson('/api/v1/pembelian/'.$purchase->pembelian_id, $payload)->assertForbidden();
        $this->deleteJson('/api/v1/pembelian/'.$purchase->pembelian_id)->assertForbidden();

        $this->assertSame($originalCount, Pembelian::query()->count());
        $this->assertSame($original, $purchase->fresh()->getAttributes());
        $this->assertFalse($head->role->hasPermission('purchase.manage'));
        $permissions = $this->getJson('/api/v1/auth/me')->assertOk()->json('data.permissions');
        $this->assertNotContains('purchase.manage', $permissions);

        // Invoice lookup remains available, but cannot expose the PO creation queue.
        $this->getJson('/api/v1/invoice/pembelian-options?for_invoice=0')
            ->assertOk()
            ->assertJsonPath('meta.mode', 'invoice_options')
            ->assertJsonCount(0, 'meta.available_requests');
    }

    private function createUser(?string $roleCode = null): User
    {
        $role = Role::query()->firstOrCreate([
            'role_name' => $roleCode === null
                ? 'Pembelian API Role '.uniqid()
                : Role::displayNameFor($roleCode),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => uniqid('purchase-api-', true).'@example.test',
            'password' => 'password',
        ]);
    }

    private function createRequest(
        User $user,
        string $date,
        string $status,
        string $item,
        int $quantity,
        int $budget = 10_000_000
    ): PermohonanPengadaan {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => 'Unit Pembelian API',
            'tgl_pengajuan' => $date,
            'alasan' => 'Kebutuhan pengujian '.$item,
            'estimasi_anggaran' => $budget,
            'prioritas' => 'sedang',
            'permohonan_status' => $status,
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $item,
            'detail_jumlah' => $quantity,
            'spesifikasi' => 'Spesifikasi pengujian monitoring pembelian.',
        ]);

        return $request;
    }

    private function createApproval(
        PermohonanPengadaan $request,
        User $user,
        int $level,
        bool $requiresWr2 = false
    ): ApprovalPengadaan {
        return ApprovalPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'user_id' => $user->user_id,
            'approval_level' => $level,
            'approval_status' => 'disetujui',
            'perlu_approval_wr2' => $requiresWr2,
            'diputuskan_pada' => now(),
        ]);
    }
}
