<?php

namespace Tests\Feature;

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
            ->assertJsonPath('data.sisa_anggaran', 750_000_000)
            ->assertJsonPath('data.persentase_penggunaan', 25);

        $budgetId = $created->json('data.anggaran_id');
        $payload['realisasi_pembelian'] = 700_000_000;

        $this->putJson("/api/v1/anggaran/{$budgetId}", $payload)
            ->assertOk()
            ->assertJsonPath('data.realisasi_pembelian', 700_000_000)
            ->assertJsonPath('data.sisa_anggaran', 300_000_000)
            ->assertJsonPath('data.persentase_penggunaan', 70);

        $this->assertDatabaseHas('anggaran_unit', [
            'anggaran_id' => $budgetId,
            'total_anggaran' => 1_000_000_000,
            'realisasi_pembelian' => 700_000_000,
        ]);
    }

    public function test_it_rejects_formatted_or_string_nominal_values(): void
    {
        $this->postJson('/api/v1/anggaran', [
            'nama_unit' => 'Unit Test String',
            'tahun_anggaran' => 2035,
            'total_anggaran' => '1.000.000.000',
            'total_permohonan' => '900000000',
            'total_disetujui' => 800_000_000,
            'realisasi_pembelian' => 250_000_000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['total_anggaran', 'total_permohonan']);
    }

    public function test_it_rejects_inconsistent_budget_values(): void
    {
        $this->postJson('/api/v1/anggaran', [
            'nama_unit' => 'Unit Test Tidak Konsisten',
            'tahun_anggaran' => 2035,
            'total_anggaran' => 1_000_000,
            'total_permohonan' => 900_000,
            'total_disetujui' => 800_000,
            'realisasi_pembelian' => 900_000,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['realisasi_pembelian']);
    }

    public function test_zero_budget_has_zero_percent_usage(): void
    {
        $this->postJson('/api/v1/anggaran', [
            'nama_unit' => 'Unit Test Nol',
            'tahun_anggaran' => 2035,
            'total_anggaran' => 0,
            'total_permohonan' => 0,
            'total_disetujui' => 0,
            'realisasi_pembelian' => 0,
        ])->assertCreated()
            ->assertJsonPath('data.sisa_anggaran', 0)
            ->assertJsonPath('data.persentase_penggunaan', 0);
    }
}
