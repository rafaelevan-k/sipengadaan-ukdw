<?php

namespace Tests\Feature;

use App\Models\PermohonanPengadaan;
use Database\Seeders\KepalaBiro2DemoSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class KepalaBiro2DemoSeederTest extends TestCase
{
    use DatabaseTransactions;

    public function test_demo_seeder_is_repeatable_and_populates_dashboard_and_incoming_requests(): void
    {
        $this->seed(KepalaBiro2DemoSeeder::class);

        $firstRequestIds = $this->demoRequests()->pluck('permohonan_id')->sort()->values()->all();

        $this->assertCount(9, $firstRequestIds);
        $this->assertDatabaseHas('supplier', [
            'supplier_name' => 'PT Teknologi Nusantara Demo',
        ]);
        $this->assertDatabaseHas('invoice', [
            'invoice_nomor' => 'INV-DEMO-KB2-001',
            'total' => 12500000,
        ]);
        $this->assertDatabaseHas('pembayaran', [
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_status' => 'menunggu',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'Bagian Kemahasiswaan',
            'distribusi_status' => 'menunggu_distribusi',
        ]);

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

        $actionTarget = PermohonanPengadaan::query()
            ->where('alasan', 'Upgrade infrastruktur laboratorium bisnis digital untuk semester baru.')
            ->firstOrFail();

        $this->postJson("/api/v1/permohonan-pengadaan/{$actionTarget->permohonan_id}/approval", [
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
