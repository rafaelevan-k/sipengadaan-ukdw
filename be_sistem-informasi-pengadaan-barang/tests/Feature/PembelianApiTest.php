<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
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
                        'statusPembelian',
                        'statusPO',
                    ],
                ],
                'meta' => [
                    'summary' => [
                        'supplier_belum_dipilih',
                        'po_belum_dibuat',
                        'pembelian_berjalan',
                        'pembelian_selesai',
                    ],
                    'total',
                    'limit',
                    'statuses',
                    'generated_at',
                ],
            ]);

        $this->assertIsInt($response->json('meta.summary.pembelian_berjalan'));
    }

    public function test_it_combines_real_purchases_with_approved_requests_waiting_for_a_supplier(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $baseline = $this->getJson('/api/v1/pembelian')
            ->assertOk();
        $baselineSummary = $baseline->json('meta.summary');
        $baselineTotal = $baseline->json('meta.total');

        $user = $this->createUser();
        $waitingRequest = $this->createRequest(
            $user,
            '2035-08-24',
            'disetujui',
            'Meja Rapat Monitoring',
            6
        );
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
            ->assertJsonPath(
                'meta.summary.supplier_belum_dipilih',
                $baselineSummary['supplier_belum_dipilih'] + 1
            )
            ->assertJsonPath(
                'meta.summary.po_belum_dibuat',
                $baselineSummary['po_belum_dibuat'] + 1
            )
            ->assertJsonPath(
                'meta.summary.pembelian_berjalan',
                $baselineSummary['pembelian_berjalan'] + 1
            )
            ->assertJsonPath(
                'meta.summary.pembelian_selesai',
                $baselineSummary['pembelian_selesai'] + 1
            )
            ->assertJsonPath('meta.total', $baselineTotal + 3);

        $items = collect($response->json('data'))->keyBy('permohonan_id');

        $this->assertSame('—', $items[$waitingRequest->permohonan_id]['supplier']);
        $this->assertSame('Supplier Belum Dipilih', $items[$waitingRequest->permohonan_id]['statusPembelian']);
        $this->assertSame('Belum Dibuat', $items[$waitingRequest->permohonan_id]['statusPO']);
        $this->assertSame($supplierName, $items[$activeRequest->permohonan_id]['supplier']);
        $this->assertSame('Berjalan', $items[$activeRequest->permohonan_id]['statusPembelian']);
        $this->assertSame('PO Diterbitkan', $items[$activeRequest->permohonan_id]['statusPO']);
        $this->assertSame('Selesai', $items[$completedRequest->permohonan_id]['statusPembelian']);
        $this->assertSame(
            sprintf('PBL-2035-%04d', $activePurchase->pembelian_id),
            $items[$activeRequest->permohonan_id]['id']
        );
        $this->assertSame(
            sprintf('PBL-2035-%04d', $completedPurchase->pembelian_id),
            $items[$completedRequest->permohonan_id]['id']
        );

        $this->getJson('/api/v1/pembelian?status=Berjalan')
            ->assertOk()
            ->assertJsonPath('data.0.permohonan_id', $activeRequest->permohonan_id);
        $this->getJson('/api/v1/pembelian?q=Meja%20Rapat%20Monitoring')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $waitingRequest->permohonan_id);
    }

    private function createUser(): User
    {
        $role = Role::query()->create([
            'role_name' => 'Pembelian API Role '.uniqid(),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Pemohon Pembelian API',
            'email' => uniqid('purchase-api-', true).'@example.test',
            'password' => 'password',
        ]);
    }

    private function createRequest(
        User $user,
        string $date,
        string $status,
        string $item,
        int $quantity
    ): PermohonanPengadaan {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => 'Unit Pembelian API',
            'tgl_pengajuan' => $date,
            'alasan' => 'Kebutuhan pengujian '.$item,
            'estimasi_anggaran' => 10_000_000,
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
}
