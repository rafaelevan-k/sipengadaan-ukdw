<?php

namespace Tests\Feature;

use App\Models\AnggaranUnit;
use App\Models\AuditLog;
use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\LaporanKerusakan;
use App\Models\PermohonanPengadaan;
use App\Models\User;
use App\Services\Procurement\AnggaranUnitMetricsService;
use App\Services\Procurement\DistributionMonitoringService;
use App\Services\Procurement\IncomingRequestService;
use App\Services\Procurement\PurchaseMonitoringService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\AuthenticationDemoSeeder;
use Database\Seeders\ProcurementFlowSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ProcurementFlowSeederTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        Carbon::setTestNow('2035-08-25 09:00:00');
        CarbonImmutable::setTestNow('2035-08-25 09:00:00');
        $this->seed(AuthenticationDemoSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function test_twenty_requests_follow_the_approval_and_procurement_flow_with_complete_relations(): void
    {
        $this->seed(ProcurementFlowSeeder::class);
        $expectedStatuses = [
            'diajukan', 'diajukan', 'diajukan', 'diajukan',
            'menunggu_approval_kepala_biro_2', 'menunggu_approval_kepala_biro_2',
            'menunggu_approval_wr2', 'revisi_unit_pemohon', 'revisi_unit_pemohon',
            'ditolak', 'ditolak', 'disetujui', 'disetujui',
            'diproses_pembelian', 'diproses_pembelian', 'diproses_pembelian',
            'diproses_pembelian', 'diproses_pembelian', 'selesai', 'selesai',
        ];
        $this->assertDatabaseCount('permohonan_pengadaan', 20);
        $this->assertDatabaseCount('detail_barang_pengadaan', 40);
        $this->assertDatabaseCount('supplier', 3);
        $this->assertDatabaseCount('pembelian', 7);
        $this->assertDatabaseCount('invoice', 6);
        $this->assertDatabaseCount('pembayaran', 10);
        $this->assertDatabaseCount('distribusi_barang', 4);
        $this->assertDatabaseCount('laporan_kerusakan', 3);
        $this->assertDatabaseCount('verifikasi_kerusakan', 2);
        $this->assertDatabaseCount('anggaran_unit', 5);

        foreach ($expectedStatuses as $index => $expectedStatus) {
            $number = $index + 1;
            $request = $this->request($number)->load([
                'user.role', 'detailBarangPengadaan', 'approvalPengadaan.user.role',
                'pembelian.invoice.pembayaran', 'pembelian.distribusiBarang',
            ]);
            $this->assertSame($expectedStatus, $request->statusNormal(), "Scenario {$number}");
            $this->assertSame($request->user->unit_pemohon, $request->unit_pemohon);
            $this->assertNotEmpty($request->nama_pengaju);
            foreach (['kode_budget_coa', 'nama_kegiatan', 'tanggal_dibutuhkan', 'tujuan_pengiriman', 'catatan'] as $field) {
                $this->assertNotEmpty($request->getAttribute($field));
            }
            $this->assertSame((int) $request->estimasi_anggaran, (int) $request->detailBarangPengadaan->sum(
                fn ($item) => $item->detail_jumlah * $item->harga_satuan
            ));
            foreach ($request->detailBarangPengadaan as $item) {
                $this->assertContains($item->kategori_barang, ['peralatan', 'perabotan', 'alat_tulis_kantor']);
                $this->assertContains($item->satuan, ['Unit', 'Buah', 'Set', 'Paket', 'Rim']);
                $this->assertDatabaseHas('supplier', ['supplier_name' => $item->vendor_rekomendasi_user]);
                $this->assertGreaterThan(0, $item->detail_jumlah);
                $this->assertGreaterThan(0, $item->harga_satuan);
                $this->assertNotEmpty($item->spesifikasi);
            }
            $this->assertPdf($request->lampiran_file);
            $this->assertPdf($request->surat_permintaan_pembelian_file);
            $lastDecision = null;
            foreach ($request->approvalPengadaan->sortBy('approval_level') as $approval) {
                $this->assertSame([
                    0 => 'logistik@sip.ukdw.ac.id', 1 => 'kepalabiro2@sip.ukdw.ac.id', 2 => 'wr2@sip.ukdw.ac.id',
                ][$approval->approval_level], $approval->user->email);
                $this->assertNotEmpty($approval->catatan);
                $this->assertNotNull($approval->diputuskan_pada);
                $this->assertTrue($approval->diputuskan_pada->lessThanOrEqualTo(now()));
                if ($lastDecision !== null) {
                    $this->assertTrue($approval->diputuskan_pada->greaterThan($lastDecision));
                }
                $lastDecision = $approval->diputuskan_pada;
            }
            if ($request->pembelian->isNotEmpty()) {
                $approvals = $request->approvalPengadaan->keyBy('approval_level');
                foreach ($request->requiresWr2Approval() ? [0, 1, 2] : [0, 1] as $level) {
                    $this->assertSame('disetujui', $approvals[$level]->approval_status);
                }
            }
            foreach ($request->pembelian as $purchase) {
                $this->assertTrue($purchase->tgl_pesan->greaterThanOrEqualTo($lastDecision->startOfDay()));
                foreach ($purchase->invoice as $invoice) {
                    $this->assertSame((int) $request->estimasi_anggaran, (int) $invoice->total);
                    $this->assertTrue($invoice->tgl->greaterThanOrEqualTo($purchase->tgl_pesan));
                    $this->assertTrue($invoice->tgl_jatuh_tempo->greaterThanOrEqualTo($invoice->tgl));
                    $this->assertPdf($invoice->invoice_file);
                    $paid = $invoice->pembayaran->where('pembayaran_status', 'berhasil')->sum('pembayaran_jumlah');
                    $this->assertLessThanOrEqual((float) $invoice->total, (float) $paid);
                    foreach ($invoice->pembayaran as $payment) {
                        $this->assertTrue($payment->pembayaran_tgl->greaterThanOrEqualTo($invoice->tgl));
                        $this->assertPdf($payment->pembayaran_file);
                    }
                    if ($purchase->pembelian_status === 'selesai') {
                        $this->assertEquals((float) $invoice->total, (float) $paid);
                    }
                }
                if ($purchase->distribusiBarang->isNotEmpty()) {
                    $this->assertSame('selesai', $purchase->pembelian_status);
                    $this->assertCount(1, $purchase->invoice);
                }
            }
        }
        $this->assertSame(100_000_000, $this->request(12)->estimasi_anggaran);
        $this->assertFalse($this->request(12)->requiresWr2Approval());
        $this->assertFalse($this->request(12)->approvalPengadaan()->where('approval_level', 2)->exists());
        $this->assertTrue($this->request(13)->requiresWr2Approval());
        foreach (AnggaranUnit::all() as $budget) {
            $metrics = app(AnggaranUnitMetricsService::class)->calculate($budget);
            foreach ($metrics as $field => $value) {
                $this->assertSame($value, $budget->getAttribute($field));
            }
        }
        $this->assertSame('menunggu_verifikasi', $this->request(3)->laporanKerusakan->laporan_status);
        $this->assertSame('perlu_pengecekan_ulang', $this->request(4)->laporanKerusakan->laporan_status);
        $this->assertSame('terverifikasi_rusak', $this->request(20)->laporanKerusakan->laporan_status);
        foreach (LaporanKerusakan::with('verifikasiKerusakan.user')->get() as $report) {
            Storage::disk('public')->assertExists($report->foto_file);
            $this->assertNotFalse(getimagesizefromstring(Storage::disk('public')->get($report->foto_file)));
            foreach ($report->verifikasiKerusakan as $verification) {
                $this->assertSame('krt@sip.ukdw.ac.id', $verification->user->email);
            }
        }
        foreach (AuditLog::all() as $log) {
            $this->assertNotNull($log->user_id);
            $this->assertNotEmpty($log->reference);
            $this->assertSame('berhasil', $log->status);
            $this->assertTrue($log->created_at->lessThanOrEqualTo(now()));
        }
        $this->assertSame(6, AuditLog::where('module', 'invoice')->where('user_id', User::where('email', 'logistik@sip.ukdw.ac.id')->value('user_id'))->count());
        $this->assertSame(10, AuditLog::where('module', 'pembayaran')->where('user_id', User::where('email', 'kasir@sip.ukdw.ac.id')->value('user_id'))->count());
    }

    public function test_rerunning_preserves_accounts_existing_progress_and_documents(): void
    {
        $user = User::where('email', 'pemohon.fti@demo.sip-ukdw.test')->firstOrFail();
        $user->forceFill(['password' => 'changed-password', 'auth_version' => 5, 'password_reset_required' => true])->save();
        $accounts = User::orderBy('user_id')->get()->map->getAttributes()->all();
        $now = now()->toIso8601String();
        $this->actingAs($user);
        $this->seed(ProcurementFlowSeeder::class);
        $this->assertSame($user->user_id, auth()->id());
        $this->assertSame($now, now()->toIso8601String());

        $this->actingAs(User::where('email', 'logistik@sip.ukdw.ac.id')->firstOrFail());
        app(IncomingRequestService::class)->putuskan($this->request(1), ['keputusan' => 'disetujui', 'catatan' => 'Disetujui setelah seeding.']);
        $ids = PermohonanPengadaan::pluck('permohonan_id')->all();
        $auditCount = AuditLog::count();
        $documents = Storage::disk('public')->allFiles();
        $this->seed(ProcurementFlowSeeder::class);
        $this->assertSame($ids, PermohonanPengadaan::pluck('permohonan_id')->all());
        $this->assertSame($auditCount, AuditLog::count());
        $this->assertSame($documents, Storage::disk('public')->allFiles());
        $this->assertSame($accounts, User::orderBy('user_id')->get()->map->getAttributes()->all());
        $this->assertSame('menunggu_approval_kepala_biro_2', $this->request(1)->statusNormal());
    }

    public function test_seeded_pending_requests_are_blocked_and_shipping_can_be_received_by_the_owner(): void
    {
        $this->seed(ProcurementFlowSeeder::class);
        $logistics = User::where('email', 'logistik@sip.ukdw.ac.id')->firstOrFail();
        $this->actingAs($logistics);
        try {
            app(IncomingRequestService::class)->putuskan($this->request(3), ['keputusan' => 'disetujui']);
            $this->fail('Unverified damage must block Logistics approval.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('KRT', $exception->getMessage());
        }
        try {
            app(PurchaseMonitoringService::class)->create([
                'permohonan_id' => $this->request(7)->permohonan_id, 'supplier_id' => 1, 'tgl_pesan' => now()->toDateString(),
            ]);
            $this->fail('A pending WR2 request must not produce a PO.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('approval', $exception->getMessage());
        }
        $request = $this->request(18);
        $distribution = DistribusiBarang::whereHas('pembelian', fn ($query) => $query->where('permohonan_id', $request->permohonan_id))->firstOrFail();
        $this->assertSame('sedang_dalam_proses_distribusi', $distribution->distribusi_status);
        $this->actingAs($request->user);
        app(DistributionMonitoringService::class)->confirmReceipt($distribution);
        $this->assertSame('selesai', $request->fresh()->statusNormal());
        $this->assertSame('diterima_unit', $distribution->fresh()->distribusi_status);
    }

    public function test_a_failed_run_rolls_back_rows_documents_actor_and_clock(): void
    {
        $accounts = User::orderBy('user_id')->get()->map->getAttributes()->all();
        $actor = User::where('email', 'super@sip.ukdw.ac.id')->firstOrFail();
        $this->actingAs($actor);
        $now = now()->toIso8601String();
        Storage::disk('public')->put('existing.pdf', 'Keep existing files.');
        $this->mock(PurchaseMonitoringService::class, function ($mock): void {
            $mock->shouldReceive('create')->once()->andThrow(new RuntimeException('Simulated PO failure'));
        });
        try {
            $this->seed(ProcurementFlowSeeder::class);
            $this->fail('The simulated failure must be propagated.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated PO failure', $exception->getMessage());
        }
        $this->assertDatabaseCount('permohonan_pengadaan', 0);
        $this->assertDatabaseCount('detail_barang_pengadaan', 0);
        $this->assertDatabaseCount('approval_pengadaan', 0);
        $this->assertDatabaseCount('supplier', 0);
        $this->assertDatabaseCount('laporan_kerusakan', 0);
        $this->assertDatabaseCount('audit_log', 0);
        $this->assertSame(['existing.pdf'], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame($actor->user_id, auth()->id());
        $this->assertSame($now, now()->toIso8601String());
        $this->assertSame($accounts, User::orderBy('user_id')->get()->map->getAttributes()->all());
    }

    public function test_seeded_data_is_available_in_role_queues_and_file_endpoints(): void
    {
        $this->seed(ProcurementFlowSeeder::class);
        $this->actingAs(User::where('email', 'logistik@sip.ukdw.ac.id')->firstOrFail());
        $purchaseResponse = $this->getJson('/api/v1/pembelian')->assertOk();
        $this->assertEqualsCanonicalizing(
            [$this->request(12)->permohonan_id, $this->request(13)->permohonan_id],
            collect($purchaseResponse->json('meta.available_requests'))->pluck('permohonan_id')->all()
        );
        $this->get('/api/v1/permohonan-pengadaan/'.$this->request(20)->permohonan_id.'/surat-permintaan-pembelian')
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/api/v1/permohonan-pengadaan/'.$this->request(20)->permohonan_id.'/lampiran')
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->getJson('/api/v1/distribusi-barang')->assertOk()->assertJsonPath('meta.total', 4);
        $this->actingAs(User::where('email', 'kasir@sip.ukdw.ac.id')->firstOrFail());
        $invoices = $this->getJson('/api/v1/invoice')->assertOk()->assertJsonPath('meta.total', 6);
        $rows = collect($invoices->json('data'))->keyBy('invoice_nomor');
        $this->assertSame('belum_dibayar', $rows['INV/DEMO-FLOW/015']['statusCode']);
        $this->assertSame('dibayar_sebagian', $rows['INV/DEMO-FLOW/016']['statusCode']);
        foreach ([17, 18, 19, 20] as $number) {
            $this->assertSame('lunas', $rows['INV/DEMO-FLOW/0'.$number]['statusCode']);
        }
        $invoice = Invoice::where('invoice_nomor', 'INV/DEMO-FLOW/020')->firstOrFail();
        $this->get('/api/v1/invoice/'.$invoice->invoice_id.'/file')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $payment = $invoice->pembayaran->first();
        $this->get('/api/v1/pembayaran/'.$payment->pembayaran_id.'/file')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs(User::where('email', 'krt@sip.ukdw.ac.id')->firstOrFail());
        $this->getJson('/api/v1/dashboard/krt')->assertOk()
            ->assertJsonPath('data.summary.laporan_masuk', 2)
            ->assertJsonPath('data.summary.selesai_verifikasi', 1);
        $this->actingAs($this->request(20)->user);
        $this->getJson('/api/v1/dashboard/unit-pemohon')->assertOk()->assertJsonPath('data.summary.pengajuan_selesai', 1);
    }

    public function test_existing_business_data_and_budget_allocations_are_preserved(): void
    {
        $user = User::where('email', 'pemohon.fti@demo.sip-ukdw.test')->firstOrFail();
        $existing = PermohonanPengadaan::create([
            'user_id' => $user->user_id, 'unit_pemohon' => $user->unit_pemohon,
            'alasan' => 'Barang baru', 'tgl_pengajuan' => '2035-08-01',
            'nomor_tor_kas_bon_permintaan' => 'TOR/EXISTING/001',
            'estimasi_anggaran' => 5_000_000, 'permohonan_status' => 'diajukan', 'prioritas' => 'rendah',
        ]);
        $snapshot = $existing->fresh()->getAttributes();
        $budget = AnggaranUnit::create([
            'nama_unit' => $user->unit_pemohon, 'tahun_anggaran' => 2035, 'total_anggaran' => 900_000_000,
            'total_permohonan' => 0, 'total_disetujui' => 0, 'realisasi_pembelian' => 0,
        ]);
        $this->seed(ProcurementFlowSeeder::class);
        $this->assertDatabaseCount('permohonan_pengadaan', 21);
        $this->assertSame($snapshot, $existing->fresh()->getAttributes());
        $this->assertSame(900_000_000, $budget->fresh()->total_anggaran);
        $this->assertSame(
            app(AnggaranUnitMetricsService::class)->calculate($budget)['total_permohonan'],
            $budget->fresh()->total_permohonan
        );
    }

    private function request(int $number): PermohonanPengadaan
    {
        return PermohonanPengadaan::where('nomor_tor_kas_bon_permintaan', ProcurementFlowSeeder::reference($number))->firstOrFail();
    }

    private function assertPdf(string $path): void
    {
        Storage::disk('public')->assertExists($path);
        $content = Storage::disk('public')->get($path);
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertStringContainsString('%%EOF', $content);
    }
}
