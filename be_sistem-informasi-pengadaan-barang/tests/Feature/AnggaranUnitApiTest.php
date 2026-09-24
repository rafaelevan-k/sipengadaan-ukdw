<?php

namespace Tests\Feature;

use App\Models\AnggaranUnit;
use App\Models\Invoice;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AnggaranUnitApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_creates_and_updates_integer_budget_with_correct_calculations(): void
    {
        $payload = [
            'nama_unit' => 'Unit Test Anggaran',
            'tahun_anggaran' => 2035,
            'total_anggaran' => 1_000_000_000,
            'total_permohonan' => 900_000_000,
            'total_disetujui' => 800_000_000,
            'realisasi_pembelian' => 250_000_000,
        ];

        $created = $this->postJson('/api/v1/anggaran', $payload)
            ->assertCreated()
            ->assertJsonPath('data.total_anggaran', 1_000_000_000)
            ->assertJsonPath('data.total_permohonan', 0)
            ->assertJsonPath('data.total_disetujui', 0)
            ->assertJsonPath('data.realisasi_pembelian', 0)
            ->assertJsonPath('data.sisa_anggaran', 1_000_000_000)
            ->assertJsonPath('data.persentase_penggunaan', 0);

        $budgetId = $created->json('data.anggaran_id');
        $payload['total_anggaran'] = 900_000_000;

        $this->putJson("/api/v1/anggaran/{$budgetId}", $payload)
            ->assertOk()
            ->assertJsonPath('data.total_permohonan', 0)
            ->assertJsonPath('data.total_disetujui', 0)
            ->assertJsonPath('data.realisasi_pembelian', 0)
            ->assertJsonPath('data.sisa_anggaran', 900_000_000);

        $this->assertDatabaseHas('anggaran_unit', [
            'anggaran_id' => $budgetId,
            'total_anggaran' => 900_000_000,
            'total_permohonan' => 0,
            'total_disetujui' => 0,
            'realisasi_pembelian' => 0,
        ]);
    }

    public function test_it_rejects_formatted_or_string_total_budget_values(): void
    {
        $this->postJson('/api/v1/anggaran', [
            'nama_unit' => 'Unit Test String',
            'tahun_anggaran' => 2035,
            'total_anggaran' => '1.000.000.000',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['total_anggaran']);
    }

    public function test_derived_budget_values_are_not_required_from_the_client(): void
    {
        $this->postJson('/api/v1/anggaran', [
            'nama_unit' => 'Unit Test Tidak Konsisten',
            'tahun_anggaran' => 2035,
            'total_anggaran' => 1_000_000,
        ])->assertCreated()
            ->assertJsonPath('data.total_permohonan', 0)
            ->assertJsonPath('data.total_disetujui', 0)
            ->assertJsonPath('data.realisasi_pembelian', 0);
    }

    public function test_zero_budget_has_zero_percent_usage(): void
    {
        $this->postJson('/api/v1/anggaran', [
            'nama_unit' => 'Unit Test Nol',
            'tahun_anggaran' => 2035,
            'total_anggaran' => 0,
        ])->assertCreated()
            ->assertJsonPath('data.sisa_anggaran', 0)
            ->assertJsonPath('data.persentase_penggunaan', 0);
    }

    public function test_budget_metrics_are_recalculated_from_procurement_data(): void
    {
        $unitRole = Role::query()->updateOrCreate(
            ['kode_unit' => 'UNIT_METRICS_TEST'],
            [
                'role_name' => 'Unit Metrics Test',
                'urutan' => 999,
                'aktif' => true,
            ]
        );
        $requesterRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $user = User::factory()->create([
            'role_id' => $requesterRole->role_id,
            'unit_pemohon' => $unitRole->kode_unit,
        ]);

        $budget = $this->postJson('/api/v1/anggaran', [
            'nama_unit' => $unitRole->role_name,
            'tahun_anggaran' => 2035,
            'total_anggaran' => 20_000_000,
        ])->assertCreated()
            ->json('data');

        $this->createRequest($user, 1_000_000, 'diajukan', '2035-01-01');
        $this->createRequest($user, 2_000_000, 'disetujui', '2035-02-01');
        $realizedRequest = $this->createRequest($user, 3_000_000, 'diproses_pembelian', '2035-03-01');
        $this->createRequest($user, 4_000_000, 'ditolak', '2035-04-01');

        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Metrics Test',
            'alamat' => 'Jalan Pengujian',
            'no_telp' => '0274000000',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $realizedRequest->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-03-02',
            'pembelian_status' => 'dipesan',
        ]);
        Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-METRICS-TEST',
            'tgl' => '2035-03-03',
            'total' => 2_500_000,
        ]);

        $this->getJson('/api/v1/anggaran?tahun=2035')
            ->assertOk()
            ->assertJsonPath('data.0.anggaran_id', $budget['anggaran_id'])
            ->assertJsonPath('data.0.total_permohonan', 10_000_000)
            ->assertJsonPath('data.0.total_disetujui', 5_000_000)
            ->assertJsonPath('data.0.realisasi_pembelian', 2_500_000)
            ->assertJsonPath('data.0.sisa_anggaran', 17_500_000);
    }

    private function createRequest(
        User $user,
        int $estimate,
        string $status,
        string $date
    ): PermohonanPengadaan {
        return PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'nama_pengaju' => 'Unit Metrics Test',
            'unit_pemohon' => 'UNIT_METRICS_TEST',
            'tgl_pengajuan' => $date,
            'alasan' => 'Pengujian perhitungan anggaran otomatis.',
            'estimasi_anggaran' => $estimate,
            'permohonan_status' => $status,
        ]);
    }
}
