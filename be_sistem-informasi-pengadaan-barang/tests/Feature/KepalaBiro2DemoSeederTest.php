<?php

namespace Tests\Feature;

use App\Models\ApprovalPengadaan;
use App\Models\LaporanKerusakan;
use App\Models\PermohonanPengadaan;
use App\Models\User;
use Database\Seeders\KepalaBiro2DemoSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KepalaBiro2DemoSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_demo_seeder_is_repeatable_and_populates_dashboard_and_incoming_requests(): void
    {
        Storage::fake('public');
        $this->seed(KepalaBiro2DemoSeeder::class);

        $firstRequestIds = $this->demoRequests()->pluck('permohonan_id')->sort()->values()->all();

        $this->assertCount(12, $firstRequestIds);
        foreach ($this->demoRequests() as $demoRequest) {
            $this->assertNotNull($demoRequest->surat_permintaan_pembelian_file);
            Storage::disk('public')->assertExists($demoRequest->surat_permintaan_pembelian_file);
        }
        $this->assertDatabaseHas('supplier', [
            'supplier_name' => 'PT Teknologi Nusantara Demo',
        ]);
        $this->assertDatabaseHas('supplier', [
            'supplier_name' => 'CV Sarana Kampus Demo',
        ]);
        $verifiedRequest = PermohonanPengadaan::query()
            ->where('alasan', 'Pembaruan lisensi tahunan untuk mendukung operasional akademik.')
            ->firstOrFail();
        $logistics = User::query()
            ->where('email', 'logistik@sip.ukdw.ac.id')
            ->firstOrFail();
        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $verifiedRequest->permohonan_id,
            'user_id' => $logistics->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2,
            'approval_status' => 'disetujui',
        ]);
        $this->assertDatabaseHas('pembelian', [
            'pembelian_status' => 'selesai',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'BAA',
            'distribusi_status' => 'siap_distribusi',
        ]);
        $this->assertDatabaseHas('invoice', [
            'invoice_nomor' => 'INV-DEMO-KB2-001',
            'total' => 12500000,
        ]);
        foreach (range(1, 4) as $invoiceNumber) {
            Storage::disk('public')->assertExists(
                "demo/invoice-kb2-00{$invoiceNumber}.pdf"
            );
        }
        $this->assertDatabaseHas('pembayaran', [
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'Bagian Kemahasiswaan',
            'distribusi_status' => 'menunggu_distribusi',
        ]);
        $this->assertSame(7, LaporanKerusakan::query()->count());
        $this->assertDatabaseHas('laporan_kerusakan', [
            'nama_barang' => 'Proyektor BenQ W1700',
            'laporan_status' => 'menunggu_verifikasi',
            'unit_pelapor' => 'BAA',
        ]);
        foreach ([
            'ac_krt',
            'proyektor_baa',
            'monitor_fti',
            'rak_perpustakaan',
            'kursi_bisnis',
            'printer_kemahasiswaan',
            'scanner_baa',
        ] as $damageReportKey) {
            Storage::disk('public')->assertExists("demo/damage-{$damageReportKey}.png");
        }

        $this->getJson('/api/v1/laporan-kerusakan?status=aktif')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.summary.total', 7)
            ->assertJsonPath('meta.summary.menunggu_verifikasi', 2)
            ->assertJsonPath('meta.summary.jadi_permohonan', 1);
        $this->getJson('/api/v1/verifikasi-kerusakan')
            ->assertOk()
            ->assertJsonCount(4, 'data');
        $this->getJson('/api/v1/verifikasi-kerusakan?limit=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('meta.pagination.per_page', 2)
            ->assertJsonPath('meta.pagination.total', 4)
            ->assertJsonPath('meta.pagination.last_page', 2)
            ->assertJsonPath('meta.pagination.from', 3)
            ->assertJsonPath('meta.pagination.to', 4);
        $this->getJson('/api/v1/dashboard/krt')
            ->assertOk()
            ->assertJsonPath('data.summary.laporan_masuk', 3)
            ->assertJsonPath('data.summary.menunggu_verifikasi', 2);

        $this->getJson('/api/v1/permohonan-pengadaan?q=Server%20Dell%20PowerEdge')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.unit', 'Fakultas Bisnis')
            ->assertJsonPath('data.0.prioritas', 'Tinggi')
            ->assertJsonPath('data.0.status', 'Menunggu Verifikasi');

        $this->getJson('/api/v1/dashboard/kepala-biro-2')
            ->assertOk()
            ->assertJsonPath('data.summary.waiting_verification', fn (int $count): bool => $count >= 3)
            ->assertJsonPath('data.summary.waiting_head_approval', fn (int $count): bool => $count >= 1)
            ->assertJsonPath('data.summary.waiting_wr2_approval', fn (int $count): bool => $count >= 1)
            ->assertJsonPath('data.summary.active_purchases', fn (int $count): bool => $count >= 1)
            ->assertJsonPath('data.summary.unpaid_invoices', fn (int $count): bool => $count >= 1);

        $this->getJson('/api/v1/laporan/pengadaan?tahun='.now()->year)
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.pagination.total', 12)
            ->assertJsonPath('meta.analytics.total_records', 12);

        $this->getJson('/api/v1/riwayat-pengadaan?per_page=5')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.summary.total', 3)
            ->assertJsonPath('meta.summary.selesai', 2)
            ->assertJsonPath('meta.summary.ditolak', 1);

        $completedDemoRequest = PermohonanPengadaan::query()
            ->where('alasan', 'Penambahan rak untuk koleksi buku donasi yang telah diterima.')
            ->firstOrFail();

        $this->getJson(
            "/api/v1/permohonan-pengadaan/{$completedDemoRequest->permohonan_id}/timeline"
        )
            ->assertOk()
            ->assertJsonCount(8, 'data.timeline')
            ->assertJsonPath('data.status_code', 'selesai')
            ->assertJsonPath('data.timeline.7.done', true);

        $actionTarget = PermohonanPengadaan::query()
            ->where('alasan', 'Upgrade infrastruktur laboratorium bisnis digital untuk semester baru.')
            ->firstOrFail();

        $this->postJson("/api/v1/permohonan-pengadaan/{$actionTarget->permohonan_id}/approval", [
            'keputusan' => 'approve',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_wr2');

        $wr2 = User::query()
            ->where('email', 'wr2@sip.ukdw.ac.id')
            ->firstOrFail();

        $this->actingAs($wr2)
            ->postJson("/api/v1/permohonan-pengadaan/{$actionTarget->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])->assertOk()
            ->assertJsonPath('data.status_code', 'disetujui');

        $this->seed(KepalaBiro2DemoSeeder::class);

        $secondRequestIds = $this->demoRequests()->pluck('permohonan_id')->sort()->values()->all();
        $this->assertSame($firstRequestIds, $secondRequestIds);
        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $actionTarget->permohonan_id,
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ]);
        $this->assertDatabaseMissing('approval_pengadaan', [
            'permohonan_id' => $actionTarget->permohonan_id,
        ]);
    }

    /**
     * @return Collection<int, PermohonanPengadaan>
     */
    private function demoRequests(): Collection
    {
        return PermohonanPengadaan::query()
            ->whereHas('user', fn ($query) => $query
                ->where('email', 'like', '%@demo.sip-ukdw.test'))
            ->get();
    }
}
