<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Procurement\PurchaseMonitoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DistribusiBarangApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_the_distribution_monitoring_contract_used_by_the_page(): void
    {
        $response = $this->getJson('/api/v1/distribusi-barang')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'distribusi_id',
                        'pembelian_id',
                        'permohonan_id',
                        'id',
                        'barang',
                        'qty',
                        'unit',
                        'tanggal',
                        'status',
                        'statusCode',
                        'active',
                    ],
                ],
                'meta' => [
                    'summary' => [
                        'menunggu_distribusi',
                        'siap_distribusi',
                        'dikirim',
                        'diterima_unit',
                        'tertunda',
                        'aktif',
                        'total',
                    ],
                    'total',
                    'limit',
                    'statuses',
                    'generated_at',
                ],
            ]);

        $this->assertIsInt($response->json('meta.summary.aktif'));
    }

    public function test_it_maps_related_purchase_details_and_supports_status_and_text_filters(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $baseline = $this->getJson('/api/v1/distribusi-barang')->assertOk();
        $baselineSummary = $baseline->json('meta.summary');

        $user = $this->createUser();
        $request = $this->createRequest($user);
        $secondItem = DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => 'Kursi Distribusi API',
            'detail_jumlah' => 12,
            'satuan' => 'buah',
            'spesifikasi' => 'Kursi kerja dengan sandaran.',
        ]);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Distribusi API '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => 'selesai',
        ]);

        $ready = $this->createDistribution($purchase, 'Unit Search Distribusi', 'siap_distribusi');
        $sent = $this->createDistribution($purchase, 'Unit Pengiriman Distribusi', 'dikirim');
        $delayed = $this->createDistribution($purchase, 'Unit Tertunda Distribusi', 'tertunda');
        $legacyPurchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-20',
            'pembelian_status' => 'dipesan',
        ]);
        $legacyDistribution = $this->createDistribution(
            $legacyPurchase,
            'Data Lama Tidak Ditampilkan',
            'siap_distribusi'
        );

        $response = $this->getJson('/api/v1/distribusi-barang')
            ->assertOk()
            ->assertJsonPath('meta.summary.siap_distribusi', $baselineSummary['siap_distribusi'] + 1)
            ->assertJsonPath('meta.summary.dikirim', $baselineSummary['dikirim'] + 1)
            ->assertJsonPath('meta.summary.tertunda', $baselineSummary['tertunda'] + 1)
            ->assertJsonPath('meta.summary.aktif', $baselineSummary['aktif'] + 3)
            ->assertJsonPath('meta.summary.total', $baselineSummary['total'] + 3);

        $items = collect($response->json('data'))->keyBy('distribusi_id');

        $this->assertSame('Meja Distribusi API', $items[$ready->distribusi_id]['barang']);
        $this->assertSame('Unit Distribusi API', $items[$ready->distribusi_id]['unit_pemohon']);
        $this->assertCount(2, $items[$ready->distribusi_id]['daftar_barang']);
        $details = collect($items[$ready->distribusi_id]['daftar_barang'])->keyBy('detail_id');
        $this->assertSame([
            'detail_id' => $secondItem->detail_id,
            'nama_barang' => 'Kursi Distribusi API',
            'jumlah' => 12,
            'satuan' => 'buah',
            'spesifikasi' => 'Kursi kerja dengan sandaran.',
        ], $details[$secondItem->detail_id]);
        $this->assertSame('Unit', $details->first()['satuan']);
        $this->assertSame('Unit Search Distribusi', $items[$ready->distribusi_id]['unit']);
        $this->assertSame('Siap Distribusi', $items[$ready->distribusi_id]['status']);
        $this->assertSame('siap_distribusi', $items[$ready->distribusi_id]['statusCode']);
        $this->assertTrue($items[$ready->distribusi_id]['active']);
        $this->assertSame(
            sprintf('DST-2035-%03d', $ready->distribusi_id),
            $items[$ready->distribusi_id]['id']
        );

        $this->getJson('/api/v1/distribusi-barang?status=Siap%20Distribusi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.distribusi_id', $ready->distribusi_id);

        $this->getJson('/api/v1/distribusi-barang?q=Unit%20Search%20Distribusi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.distribusi_id', $ready->distribusi_id);

        $this->getJson('/api/v1/distribusi-barang?status=aktif&limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.limit', 2);

        $this->assertSame('Dikirim', $items[$sent->distribusi_id]['status']);
        $this->assertSame('Tertunda', $items[$delayed->distribusi_id]['status']);
        $this->assertArrayNotHasKey($legacyDistribution->distribusi_id, $items);
    }

    public function test_completed_purchase_creates_ready_distribution_and_can_start_distribution(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $user = $this->createUser();
        $request = $this->createRequest($user);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier PO Selesai '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => 'diproses',
        ]);

        app(PurchaseMonitoringService::class)->update($purchase, [
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => 'selesai',
        ]);

        $this->assertDatabaseHas('distribusi_barang', [
            'pembelian_id' => $purchase->pembelian_id,
            'penerima' => $request->unit_pemohon,
            'distribusi_status' => 'siap_distribusi',
        ]);
        $this->assertSame(
            1,
            DistribusiBarang::query()->where('pembelian_id', $purchase->pembelian_id)->count()
        );

        $distribution = DistribusiBarang::query()
            ->where('pembelian_id', $purchase->pembelian_id)
            ->firstOrFail();

        $this->patchJson(
            '/api/v1/distribusi-barang/'.$distribution->distribusi_id.'/status',
            ['status' => 'sedang_dalam_proses_distribusi']
        )
            ->assertOk()
            ->assertJsonPath('data.status', 'Sedang Dalam Proses Distribusi')
            ->assertJsonPath('data.statusCode', 'sedang_dalam_proses_distribusi')
            ->assertJsonPath('data.can_update_status', false);

        $this->assertDatabaseHas('distribusi_barang', [
            'distribusi_id' => $distribution->distribusi_id,
            'distribusi_status' => 'sedang_dalam_proses_distribusi',
        ]);
    }

    private function createUser(): User
    {
        $role = Role::query()->create([
            'role_name' => 'Distribusi API Role '.uniqid(),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => uniqid('distribution-api-', true).'@example.test',
            'password' => 'password',
        ]);
    }

    private function createRequest(User $user): PermohonanPengadaan
    {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => 'Unit Distribusi API',
            'tgl_pengajuan' => '2035-08-20',
            'alasan' => 'Kebutuhan pengujian distribusi barang.',
            'estimasi_anggaran' => 10_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'diproses_pembelian',
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => 'Meja Distribusi API',
            'detail_jumlah' => 6,
            'spesifikasi' => 'Spesifikasi pengujian monitoring distribusi.',
        ]);

        return $request;
    }

    private function createDistribution(
        Pembelian $purchase,
        string $recipient,
        string $status
    ): DistribusiBarang {
        return DistribusiBarang::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'distribusi_tgl' => '2035-08-22',
            'penerima' => $recipient,
            'distribusi_status' => $status,
        ]);
    }
}
