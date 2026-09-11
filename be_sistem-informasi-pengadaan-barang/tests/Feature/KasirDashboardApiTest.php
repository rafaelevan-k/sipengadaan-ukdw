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
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KasirDashboardApiTest extends TestCase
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

    public function test_cashier_dashboard_returns_the_invoice_and_payment_contract(): void
    {
        $cashier = $this->createAccount(Role::UNIT_KASIR, 'Kasir Dashboard Contract');

        $this->actingAs($cashier)
            ->getJson('/api/v1/dashboard/kasir')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'summary' => [
                        'invoice_masuk',
                        'menunggu_dp',
                        'menunggu_pelunasan',
                        'selesai_bulan_ini',
                        'invoice_lunas_bulan_ini',
                        'total_nominal_bulan_ini',
                        'total_nominal_bulan_ini_value',
                        'total_invoice_bulan_ini',
                        'invoice_terlambat',
                        'invoice_jatuh_tempo_hari_ini',
                        'invoice_belum_lunas',
                        'pembayaran_menunggu',
                        'pembayaran_diproses',
                        'pembayaran_berhasil_bulan_ini',
                        'total_pembayaran_bulan_ini',
                        'total_pembayaran',
                    ],
                    'invoices',
                    'invoice_pagination' => [
                        'current_page',
                        'per_page',
                        'total',
                        'last_page',
                        'from',
                        'to',
                    ],
                    'recent_payments',
                    'capabilities',
                    'period',
                    'generated_at',
                ],
            ]);
    }

    public function test_cashier_dashboard_aggregates_payment_stages_and_successful_nominal(): void
    {
        Carbon::setTestNow('2036-05-20 09:00:00');
        $cashier = $this->createAccount(Role::UNIT_KASIR, 'Kasir Dashboard Aggregate');
        $purchase = $this->createPurchase();

        $waitingDp = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-KASIR-DASH-DP-'.uniqid(),
            'tgl' => '2036-05-19',
            'tgl_jatuh_tempo' => '2036-05-20',
            'total' => 1_000_000,
        ]);
        $partial = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-KASIR-DASH-PARTIAL-'.uniqid(),
            'tgl' => '2036-05-18',
            'tgl_jatuh_tempo' => '2036-05-19',
            'total' => 2_000_000,
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $partial->invoice_id,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 500_000,
            'pembayaran_tgl' => '2036-05-19',
            'pembayaran_status' => 'berhasil',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $partial->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 1_500_000,
            'pembayaran_tgl' => '2036-05-20',
            'pembayaran_status' => 'menunggu',
        ]);
        $completed = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-KASIR-DASH-COMPLETE-'.uniqid(),
            'tgl' => '2036-05-17',
            'tgl_jatuh_tempo' => '2036-05-18',
            'total' => 3_000_000,
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $completed->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 3_000_000,
            'pembayaran_tgl' => '2036-05-20',
            'pembayaran_status' => 'berhasil',
        ]);

        $response = $this->actingAs($cashier)
            ->getJson('/api/v1/dashboard/kasir')
            ->assertOk();
        $summary = $response->json('data.summary');

        $paginatedResponse = $this->actingAs($cashier)
            ->getJson('/api/v1/dashboard/kasir?limit=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data.invoices')
            ->assertJsonPath('data.invoice_pagination.current_page', 2)
            ->assertJsonPath('data.invoice_pagination.per_page', 1);
        $this->assertGreaterThanOrEqual(3, $paginatedResponse->json('data.invoice_pagination.total'));

        $this->assertGreaterThanOrEqual(1, $summary['invoice_masuk']);
        $this->assertGreaterThanOrEqual(1, $summary['menunggu_dp']);
        $this->assertGreaterThanOrEqual(1, $summary['menunggu_pelunasan']);
        $this->assertGreaterThanOrEqual(2, $summary['selesai_bulan_ini']);
        $this->assertGreaterThanOrEqual(3_500_000, $summary['total_nominal_bulan_ini_value']);
        $this->assertGreaterThanOrEqual(1, $summary['pembayaran_menunggu']);
        $this->assertGreaterThanOrEqual(1, $summary['invoice_lunas_bulan_ini']);
        $this->assertGreaterThanOrEqual(1, $summary['invoice_terlambat']);
        $this->assertGreaterThanOrEqual(1, $summary['invoice_jatuh_tempo_hari_ini']);

        $invoiceRows = collect($response->json('data.invoices'))->keyBy('invoice_id');
        $this->assertSame('Menunggu DP', $invoiceRows[$waitingDp->invoice_id]['attention_reason']);
        $this->assertSame('Menunggu Pelunasan', $invoiceRows[$partial->invoice_id]['attention_reason']);
        $this->assertSame('Hari ini', $invoiceRows[$waitingDp->invoice_id]['due_date']);
        $this->assertSame('2036-05-20', $invoiceRows[$waitingDp->invoice_id]['due_date_iso']);
        $this->assertTrue($invoiceRows[$partial->invoice_id]['is_overdue']);
        $this->assertSame('Terlambat 1 hari', $invoiceRows[$partial->invoice_id]['due_date']);
        $this->assertFalse($invoiceRows[$completed->invoice_id]['is_overdue']);
        $this->assertFalse($invoiceRows[$completed->invoice_id]['needs_action']);
    }

    public function test_cashier_dashboard_is_available_to_head_but_not_other_operational_roles(): void
    {
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Dashboard Kasir');
        $logistics = $this->createAccount(Role::UNIT_LOGISTIK_INVENTARIS, 'Logistik Dashboard Kasir');

        $this->actingAs($head)
            ->getJson('/api/v1/dashboard/kasir')
            ->assertOk();

        $this->actingAs($logistics)
            ->getJson('/api/v1/dashboard/kasir')
            ->assertForbidden();
    }

    private function createPurchase(): Pembelian
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $user = User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Pemohon Dashboard Kasir '.uniqid(),
            'nik' => '93'.random_int(10000000, 99999999),
            'unit_pemohon' => 'Unit Dashboard Kasir '.uniqid(),
            'email' => uniqid('kasir-dashboard-', true).'@example.test',
            'password' => 'password',
        ]);
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2036-05-10',
            'alasan' => 'Kebutuhan pengujian dashboard kasir.',
            'estimasi_anggaran' => 6_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'diproses_pembelian',
        ]);
        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => 'Barang Dashboard Kasir',
            'detail_jumlah' => 1,
            'spesifikasi' => 'Spesifikasi pengujian dashboard kasir.',
        ]);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Dashboard Kasir '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);

        return Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2036-05-11',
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
            'nik' => '94'.random_int(10000000, 99999999),
            'email' => uniqid('kasir-role-', true).'@example.test',
            'password' => 'password',
        ]);
    }
}
