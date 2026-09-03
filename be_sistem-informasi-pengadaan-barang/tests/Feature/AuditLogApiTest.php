<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PermohonanPengadaan;
use Database\Seeders\KepalaBiro2DemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditLogApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_audit_log_endpoint_returns_recent_seeded_activities_and_metadata(): void
    {
        Storage::fake('public');
        $this->seed(KepalaBiro2DemoSeeder::class);
        $this->seed(KepalaBiro2DemoSeeder::class);

        $this->getJson('/api/v1/audit-log')
            ->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('data.0.actor', 'Biro 2')
            ->assertJsonPath('data.0.module_code', 'distribusi')
            ->assertJsonPath('data.0.reference', fn (?string $reference): bool => str_starts_with(
                (string) $reference,
                'DST-'
            ))
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.limit', 8)
            ->assertJsonPath('meta.summary.total', 12)
            ->assertJsonPath('meta.summary.berhasil', 12)
            ->assertJsonPath('meta.summary.gagal', 0);
    }

    public function test_audit_log_endpoint_supports_module_and_search_filters(): void
    {
        Storage::fake('public');
        $this->seed(KepalaBiro2DemoSeeder::class);

        $this->getJson('/api/v1/audit-log?module=invoice')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference', 'INV-DEMO-KB2-001');

        $this->getJson('/api/v1/audit-log?q=Perpustakaan')
            ->assertOk()
            ->assertJsonPath('meta.total', fn (int $total): bool => $total >= 2);
    }

    public function test_approval_action_creates_an_audit_record(): void
    {
        Storage::fake('public');
        $this->seed(KepalaBiro2DemoSeeder::class);
        $target = PermohonanPengadaan::query()
            ->where('alasan', 'Upgrade infrastruktur laboratorium bisnis digital untuk semester baru.')
            ->firstOrFail();

        $this->postJson("/api/v1/permohonan-pengadaan/{$target->permohonan_id}/approval", [
            'keputusan' => 'approve',
        ])->assertOk();

        $this->assertDatabaseHas('audit_log', [
            'module' => 'approval',
            'action' => 'approve',
            'reference' => $target->kodePermohonan(),
        ]);
        $this->assertSame(13, AuditLog::query()->count());
    }
}
