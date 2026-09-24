<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class UnitPemohonDistributionApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_scopes_distribution_status_to_the_selected_unit_account(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $suffix = Str::lower(Str::random(8));
        $unitRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $user = $this->createUser(
            $unitRole,
            'Pemohon Distribusi '.$suffix,
            'distribution-owner-'.$suffix.'@example.test',
            'UNIT-DISTRIBUSI-'.$suffix
        );
        $otherUser = $this->createUser(
            $unitRole,
            'Pemohon Lain '.$suffix,
            'distribution-other-'.$suffix.'@example.test',
            'UNIT-DISTRIBUSI-LAIN-'.$suffix
        );
        $supplier = $this->createSupplier($suffix);

        $readyRequest = $this->createRequest($user, 'diproses_pembelian', 'Proyektor Distribusi '.$suffix, 2);
        $readyPurchase = $this->createPurchase($readyRequest, $supplier, 'diproses');
        $ready = $this->createDistribution($readyPurchase, $user->unit_pemohon, 'siap_distribusi');

        $inProcessRequest = $this->createRequest($user, 'diproses_pembelian', 'Printer Distribusi '.$suffix, 3);
        $inProcessPurchase = $this->createPurchase($inProcessRequest, $supplier, 'selesai');
        $inProcess = $this->createDistribution(
            $inProcessPurchase,
            $user->unit_pemohon,
            'sedang_dalam_proses_distribusi'
        );

        $receivedRequest = $this->createRequest($user, 'selesai', 'Kursi Distribusi '.$suffix, 4);
        $receivedPurchase = $this->createPurchase($receivedRequest, $supplier, 'selesai');
        $received = $this->createDistribution($receivedPurchase, $user->unit_pemohon, 'diterima_unit');

        $otherRequest = $this->createRequest($otherUser, 'diproses_pembelian', 'Jangan Tampil '.$suffix, 1);
        $otherPurchase = $this->createPurchase($otherRequest, $supplier, 'diproses');
        $this->createDistribution($otherPurchase, $otherUser->unit_pemohon, 'dikirim');

        $cancelledPurchase = $this->createPurchase($readyRequest, $supplier, 'dibatalkan');
        $this->createDistribution($cancelledPurchase, $user->unit_pemohon, 'dikirim');

        $response = $this->getJson(
            '/api/v1/distribusi-barang?scope=saya&user_id='.$user->user_id
        )
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'distribusi_id',
                        'permohonan_id',
                        'permohonan_code',
                        'id',
                        'barang',
                        'jumlah',
                        'status',
                        'statusCode',
                        'active',
                    ],
                ],
                'meta' => [
                    'profile',
                    'summary',
                    'scope',
                    'total',
                ],
            ])
            ->assertJsonPath('meta.scope', 'saya')
            ->assertJsonPath('meta.profile.user_id', $user->user_id)
            ->assertJsonPath('meta.profile.unit_code', $user->unit_pemohon)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total', 2)
            ->assertJsonPath('meta.summary.siap_distribusi', 0)
            ->assertJsonPath('meta.summary.sedang_dalam_proses_distribusi', 1)
            ->assertJsonPath('meta.summary.diterima_unit', 1);

        $items = collect($response->json('data'))->keyBy('distribusi_id');

        $this->assertArrayHasKey($received->distribusi_id, $items);
        $this->assertSame('Diterima Unit', $items[$received->distribusi_id]['status']);
        $this->assertFalse($items[$received->distribusi_id]['active']);
        $this->assertArrayHasKey($inProcess->distribusi_id, $items);
        $this->assertSame(
            'Sedang Dalam Proses Distribusi',
            $items[$inProcess->distribusi_id]['status']
        );
        $this->assertArrayNotHasKey($ready->distribusi_id, $items);
        $this->assertNotContains('Jangan Tampil '.$suffix, collect($items)->pluck('barang')->all());
    }

    public function test_it_confirms_receipt_and_closes_the_completed_procurement_flow(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $suffix = Str::lower(Str::random(8));
        $unitRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $user = $this->createUser(
            $unitRole,
            'Pemohon Konfirmasi '.$suffix,
            'distribution-confirm-'.$suffix.'@example.test',
            'UNIT-KONFIRMASI-'.$suffix
        );
        $supplier = $this->createSupplier($suffix);
        $request = $this->createRequest($user, 'diproses_pembelian', 'Laptop Konfirmasi '.$suffix, 1);
        $purchase = $this->createPurchase($request, $supplier, 'selesai');
        $distribution = $this->createDistribution($purchase, $user->unit_pemohon, 'dikirim');

        $response = $this->patchJson(
            '/api/v1/distribusi-barang/'.$distribution->distribusi_id.'/terima?user_id='.$user->user_id,
            []
        )
            ->assertOk()
            ->assertJsonPath('data.distribusi_id', $distribution->distribusi_id)
            ->assertJsonPath('data.status', 'Diterima Unit')
            ->assertJsonPath('data.statusCode', 'diterima_unit')
            ->assertJsonPath('data.active', false);

        $this->assertSame('diterima_unit', $response->json('data.statusCode'));
        $this->assertDatabaseHas('distribusi_barang', [
            'distribusi_id' => $distribution->distribusi_id,
            'distribusi_status' => 'diterima_unit',
        ]);
        $this->assertDatabaseHas('pembelian', [
            'pembelian_id' => $purchase->pembelian_id,
            'pembelian_status' => 'selesai',
        ]);
        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'permohonan_status' => 'selesai',
        ]);
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $user->user_id,
            'module' => 'distribusi',
            'action' => 'receive',
            'reference' => sprintf('DST-2035-%03d', $distribution->distribusi_id),
        ]);
    }

    public function test_it_does_not_close_a_request_until_all_its_distributions_are_received(): void
    {
        $suffix = Str::lower(Str::random(8));
        $unitRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $user = $this->createUser(
            $unitRole,
            'Pemohon Bertahap '.$suffix,
            'distribution-multiple-'.$suffix.'@example.test',
            'UNIT-BERTAHAP-'.$suffix
        );
        $supplier = $this->createSupplier($suffix);
        $request = $this->createRequest($user, 'diproses_pembelian', 'Barang Bertahap '.$suffix, 3);
        $purchase = $this->createPurchase($request, $supplier, 'selesai');
        $first = $this->createDistribution($purchase, $user->unit_pemohon, 'dikirim');
        $second = $this->createDistribution($purchase, $user->unit_pemohon, 'siap_distribusi');

        $this->patchJson(
            '/api/v1/distribusi-barang/'.$first->distribusi_id.'/terima?user_id='.$user->user_id,
            []
        )->assertOk();

        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'permohonan_status' => 'diproses_pembelian',
        ]);

        $this->patchJson(
            '/api/v1/distribusi-barang/'.$second->distribusi_id.'/status',
            ['status' => 'sedang_dalam_proses_distribusi']
        )->assertOk();

        $this->patchJson(
            '/api/v1/distribusi-barang/'.$second->distribusi_id.'/terima?user_id='.$user->user_id,
            []
        )->assertOk();

        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'permohonan_status' => 'selesai',
        ]);
    }

    public function test_it_rejects_receipt_confirmation_from_another_unit_account(): void
    {
        $suffix = Str::lower(Str::random(8));
        $unitRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $owner = $this->createUser(
            $unitRole,
            'Pemilik Distribusi '.$suffix,
            'distribution-owner-check-'.$suffix.'@example.test',
            'UNIT-OWNER-CHECK-'.$suffix
        );
        $other = $this->createUser(
            $unitRole,
            'Bukan Pemilik '.$suffix,
            'distribution-not-owner-'.$suffix.'@example.test',
            'UNIT-NOT-OWNER-'.$suffix
        );
        $supplier = $this->createSupplier($suffix);
        $request = $this->createRequest($owner, 'diproses_pembelian', 'Barang Terproteksi '.$suffix, 1);
        $purchase = $this->createPurchase($request, $supplier, 'selesai');
        $distribution = $this->createDistribution($purchase, $owner->unit_pemohon, 'dikirim');

        $this->patchJson(
            '/api/v1/distribusi-barang/'.$distribution->distribusi_id.'/terima?user_id='.$other->user_id,
            []
        )
            ->assertStatus(409)
            ->assertJsonPath('message', 'Distribusi tidak ditemukan untuk akun Unit Pemohon ini.');

        $this->assertDatabaseHas('distribusi_barang', [
            'distribusi_id' => $distribution->distribusi_id,
            'distribusi_status' => 'dikirim',
        ]);
    }

    public function test_it_rejects_confirmation_for_a_non_receivable_status(): void
    {
        $suffix = Str::lower(Str::random(8));
        $unitRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $user = $this->createUser(
            $unitRole,
            'Pemohon Menunggu '.$suffix,
            'distribution-waiting-'.$suffix.'@example.test',
            'UNIT-WAITING-'.$suffix
        );
        $supplier = $this->createSupplier($suffix);
        $request = $this->createRequest($user, 'diproses_pembelian', 'Barang Menunggu '.$suffix, 1);
        $purchase = $this->createPurchase($request, $supplier, 'selesai');
        $distribution = $this->createDistribution($purchase, $user->unit_pemohon, 'menunggu_distribusi');

        $this->patchJson(
            '/api/v1/distribusi-barang/'.$distribution->distribusi_id.'/terima?user_id='.$user->user_id,
            []
        )
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Distribusi hanya dapat dikonfirmasi saat berstatus Dikirim atau Sedang Dalam Proses Distribusi.'
            );

        $this->assertDatabaseHas('distribusi_barang', [
            'distribusi_id' => $distribution->distribusi_id,
            'distribusi_status' => 'menunggu_distribusi',
        ]);
    }

    private function createUser(Role $role, string $name, string $email, string $unit): User
    {
        return User::query()->create([
            'role_id' => $role->role_id,
            'unit_pemohon' => $unit,
            'email' => $email,
            'password' => 'password',
        ]);
    }

    private function createSupplier(string $suffix): Supplier
    {
        return Supplier::query()->create([
            'supplier_name' => 'Supplier Distribusi '.$suffix,
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
    }

    private function createRequest(User $user, string $status, string $item, int $quantity): PermohonanPengadaan
    {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2035-08-20',
            'alasan' => 'Kebutuhan distribusi untuk '.$item,
            'catatan' => null,
            'estimasi_anggaran' => 10_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => $status,
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $item,
            'detail_jumlah' => $quantity,
            'satuan' => 'Unit',
            'harga_satuan' => 1_000_000,
            'spesifikasi' => 'Spesifikasi pengujian distribusi.',
            'catatan' => null,
        ]);

        return $request;
    }

    private function createPurchase(
        PermohonanPengadaan $request,
        Supplier $supplier,
        string $status,
    ): Pembelian {
        return Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => $status,
        ]);
    }

    private function createDistribution(
        Pembelian $purchase,
        string $recipient,
        string $status,
    ): DistribusiBarang {
        return DistribusiBarang::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'distribusi_tgl' => '2035-08-22',
            'penerima' => $recipient,
            'distribusi_status' => $status,
        ]);
    }
}
