<?php

namespace Tests\Feature;

use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProcurementPipelineApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_the_pipeline_contract_used_by_the_process_page(): void
    {
        $response = $this->getJson('/api/v1/permohonan-pengadaan/pipeline')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'stages' => [
                        '*' => ['key', 'label', 'count', 'active', 'urgent', 'progressPct'],
                    ],
                    'generated_at',
                ],
            ]);

        $this->assertSame(
            [
                'Permohonan Masuk',
                'Verifikasi Biro 2',
                'Approval Kepala Biro 2',
                'Approval WR2',
                'Proses Pembelian',
                'Invoice',
                'Pembayaran',
                'Distribusi',
                'Selesai',
            ],
            collect($response->json('data.stages'))->pluck('label')->all()
        );
    }

    public function test_it_aggregates_request_approval_purchase_invoice_payment_distribution_and_completion_stages(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $baseline = collect(
            $this->getJson('/api/v1/permohonan-pengadaan/pipeline')
                ->assertOk()
                ->json('data.stages')
        )->keyBy('key');

        $user = $this->createUser('Pemohon Pipeline');

        $newRequest = $this->createRequest($user, '2035-08-25', 'diajukan');
        $this->createRequest($user, '2035-08-20', 'menunggu_verifikasi_biro_2');
        $this->createRequest($user, '2035-08-24', 'menunggu_approval_kepala_biro_2');
        $this->createRequest($user, '2035-08-24', 'menunggu_approval_wr2', 100_000_001);
        $this->createRequest($user, '2035-08-25', 'disetujui');

        $requestWithPurchase = $this->createRequest($user, '2035-08-20', 'diproses_pembelian');
        $completedRequest = $this->createRequest($user, '2035-08-01', 'selesai');

        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Pipeline '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $requestWithPurchase->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => 'diproses',
        ]);
        $invoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-PIPELINE-'.uniqid(),
            'tgl' => '2035-08-22',
            'total' => 1_000_000,
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 250_000,
            'pembayaran_tgl' => '2035-08-23',
            'pembayaran_status' => 'menunggu',
        ]);
        DistribusiBarang::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'distribusi_tgl' => '2035-08-24',
            'penerima' => 'Unit Pipeline',
            'distribusi_status' => 'siap_distribusi',
        ]);

        $stages = collect(
            $this->getJson('/api/v1/permohonan-pengadaan/pipeline')
                ->assertOk()
                ->json('data.stages')
        )->keyBy('key');

        $this->assertSame($baseline['01']['count'] + 1, $stages['01']['count']);
        $this->assertSame($baseline['02']['count'] + 1, $stages['02']['count']);
        $this->assertSame($baseline['03']['count'] + 1, $stages['03']['count']);
        $this->assertSame($baseline['04']['count'] + 1, $stages['04']['count']);
        $this->assertSame($baseline['05']['count'] + 2, $stages['05']['count']);
        $this->assertSame($baseline['06']['count'] + 1, $stages['06']['count']);
        $this->assertSame($baseline['07']['count'] + 1, $stages['07']['count']);
        $this->assertSame($baseline['08']['count'] + 1, $stages['08']['count']);
        $this->assertSame($baseline['09']['count'] + 1, $stages['09']['count']);

        $this->assertTrue($stages['02']['urgent']);
        $this->assertTrue($stages['06']['urgent']);
        $this->assertTrue($stages['08']['urgent']);
        $this->assertGreaterThan(0, $stages['02']['progressPct']);
        $this->assertLessThanOrEqual(100, $stages['02']['progressPct']);

        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $newRequest->permohonan_id,
            'permohonan_status' => 'diajukan',
        ]);
        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $completedRequest->permohonan_id,
            'permohonan_status' => 'selesai',
        ]);
    }

    private function createUser(string $name): User
    {
        $role = Role::query()->create([
            'role_name' => $name.' Role '.uniqid(),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => uniqid('pipeline-', true).'@example.test',
            'password' => 'password',
        ]);
    }

    private function createRequest(
        User $user,
        string $date,
        string $status,
        int $budget = 10_000_000
    ): PermohonanPengadaan
    {
        return PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => 'Unit Pipeline',
            'tgl_pengajuan' => $date,
            'alasan' => 'Kebutuhan pengujian pipeline '.uniqid(),
            'estimasi_anggaran' => $budget,
            'prioritas' => 'sedang',
            'permohonan_status' => $status,
        ]);
    }
}
