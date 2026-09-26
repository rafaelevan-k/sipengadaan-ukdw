<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KepalaBiro2DashboardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_returns_the_expected_contract(): void
    {
        $this->getJson('/api/v1/dashboard/kepala-biro-2')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'summary' => [
                        'waiting_verification',
                        'requests_this_month',
                        'urgent_verification',
                        'waiting_head_approval',
                        'waiting_wr2_approval',
                        'urgent_approval',
                        'active_purchases',
                        'active_purchase_value',
                        'unpaid_invoices',
                        'pending_payments',
                        'active_distributions',
                        'overdue_distributions',
                    ],
                    'pipeline',
                    'approval_requests',
                    'category_expenses',
                    'activities',
                    'capabilities',
                    'generated_at',
                ],
            ]);
    }

    public function test_dashboard_aggregates_existing_procurement_data(): void
    {
        $this->travelTo('2035-08-18 09:00:00');
        $baselineResponse = $this->getJson('/api/v1/dashboard/kepala-biro-2')->assertOk();
        $baseline = $baselineResponse->json('data.summary');
        $baselineCategoryExpenses = collect($baselineResponse->json('data.category_expenses'))
            ->keyBy('code');

        $testKey = uniqid('dashboard-', true);
        $role = Role::query()->create(['role_name' => "Unit Pemohon {$testKey}"]);
        $user = User::query()->create([
            'role_id' => $role->role_id,
            'email' => "{$testKey}@example.test",
            'password' => 'password',
        ]);

        $verification = $this->createRequest($user, '2035-08-10', 'menunggu_verifikasi_biro_2');
        $this->createRequest($user, '2035-08-16', 'menunggu_approval_kepala_biro_2');
        $wr2Approval = $this->createRequest($user, '2035-08-17', 'menunggu_approval_wr2', 100_000_001);
        $approved = $this->createRequest($user, '2035-08-12', 'disetujui');
        $this->createRequest($user, '2035-07-01', 'selesai');

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $verification->permohonan_id,
            'nama_barang' => 'Komputer Laboratorium',
            'detail_jumlah' => 10,
            'spesifikasi' => 'RAM 16 GB',
        ]);

        $supplier = Supplier::query()->create([
            'supplier_name' => 'PT Mitra Teknologi',
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $approved->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-13',
            'pembelian_status' => 'diproses',
        ]);
        $invoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => "INV-2035-{$testKey}",
            'tgl' => '2035-08-14',
            'total' => 1_000_000,
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 400_000,
            'pembayaran_tgl' => '2035-08-15',
            'pembayaran_status' => 'berhasil',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 600_000,
            'pembayaran_tgl' => '2035-08-16',
            'pembayaran_status' => 'menunggu',
        ]);
        DistribusiBarang::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'distribusi_tgl' => '2035-08-17',
            'penerima' => 'FTI',
            'distribusi_status' => 'siap_distribusi',
        ]);

        $response = $this->getJson('/api/v1/dashboard/kepala-biro-2')->assertOk();
        $summary = $response->json('data.summary');

        $this->assertSame($baseline['waiting_verification'] + 1, $summary['waiting_verification']);
        $this->assertSame($baseline['requests_this_month'] + 4, $summary['requests_this_month']);
        $this->assertSame($baseline['urgent_verification'] + 1, $summary['urgent_verification']);
        $this->assertSame($baseline['waiting_head_approval'] + 1, $summary['waiting_head_approval']);
        $this->assertSame($baseline['waiting_wr2_approval'] + 1, $summary['waiting_wr2_approval']);
        $this->assertSame($baseline['active_purchases'] + 1, $summary['active_purchases']);
        $this->assertEquals((float) $baseline['active_purchase_value'] + 1_000_000, (float) $summary['active_purchase_value']);
        $this->assertSame($baseline['unpaid_invoices'] + 1, $summary['unpaid_invoices']);
        $this->assertSame($baseline['pending_payments'] + 1, $summary['pending_payments']);
        $this->assertSame($baseline['active_distributions'], $summary['active_distributions']);
        $this->assertSame($baseline['overdue_distributions'], $summary['overdue_distributions']);
        $categoryExpenses = collect($response->json('data.category_expenses'))->keyBy('code');
        $this->assertSame(
            ['alat_tulis_kantor', 'perabotan', 'peralatan'],
            $categoryExpenses->keys()->sort()->values()->all()
        );
        $this->assertEquals(
            (float) $baselineCategoryExpenses['peralatan']['total_value'] + 400_000,
            (float) $categoryExpenses['peralatan']['total_value']
        );
        $response->assertJsonPath(
            'data.approval_requests.0.reference',
            sprintf('PRM-2035-%04d', $wr2Approval->permohonan_id)
        );
        $response->assertJsonPath('data.approval_requests.0.applicant', $role->role_name);
        $this->assertStringNotContainsString(
            '@example.test',
            (string) $response->json('data.approval_requests.0.applicant')
        );
        $response->assertJsonPath('data.capabilities.budget_estimate_available', false);
    }

    private function createRequest(
        User $user,
        string $date,
        string $status,
        int $budget = 0
    ): PermohonanPengadaan
    {
        return PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'tgl_pengajuan' => $date,
            'alasan' => 'Kebutuhan operasional',
            'estimasi_anggaran' => $budget,
            'permohonan_status' => $status,
        ]);
    }
}
