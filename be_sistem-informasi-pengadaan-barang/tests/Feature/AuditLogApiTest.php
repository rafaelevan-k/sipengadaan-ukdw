<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PermohonanPengadaan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\AuthenticationDemoSeeder;
use Database\Seeders\ProcurementFlowSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditLogApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_audit_log_endpoint_returns_recent_seeded_activities_and_metadata(): void
    {
        Storage::fake('public');
        $this->seed(AuthenticationDemoSeeder::class);
        $this->seed(ProcurementFlowSeeder::class);
        $total = AuditLog::count();
        $latest = AuditLog::orderByDesc('created_at')->orderByDesc('audit_id')->firstOrFail();
        $this->seed(ProcurementFlowSeeder::class);

        $this->getJson('/api/v1/audit-log')
            ->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('data.0.actor', $latest->actor_name)
            ->assertJsonPath('data.0.module_code', $latest->module)
            ->assertJsonPath('data.0.reference', $latest->reference)
            ->assertJsonPath('meta.total', $total)
            ->assertJsonPath('meta.limit', 8)
            ->assertJsonPath('meta.summary.total', $total)
            ->assertJsonPath('meta.summary.berhasil', $total)
            ->assertJsonPath('meta.summary.gagal', 0);
    }

    public function test_audit_log_endpoint_supports_module_and_search_filters(): void
    {
        Storage::fake('public');
        $this->seed(AuthenticationDemoSeeder::class);
        $this->seed(ProcurementFlowSeeder::class);

        $this->getJson('/api/v1/audit-log?module=invoice')
            ->assertOk()
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.reference', fn (string $reference): bool => str_starts_with($reference, 'INV/DEMO-FLOW/'));

        $this->getJson('/api/v1/audit-log?q=Perpustakaan')
            ->assertOk()
            ->assertJsonPath('meta.total', fn (int $total): bool => $total >= 2);
    }

    public function test_audit_log_time_uses_whole_minutes(): void
    {
        CarbonImmutable::setTestNow('2035-08-25 10:05:59');

        try {
            AuditLog::query()->create([
                'actor_name' => 'Pengguna Uji',
                'actor_role' => 'Unit Logistik & Inventaris',
                'module' => 'sistem',
                'action' => 'update',
                'action_label' => 'Memperbarui data',
                'description' => 'Pengujian format waktu aktivitas.',
                'status' => AuditLog::STATUS_BERHASIL,
                'created_at' => '2035-08-25 10:04:30',
            ]);

            $this->getJson('/api/v1/audit-log?limit=1')
                ->assertOk()
                ->assertJsonPath('data.0.time', '1 menit lalu');
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_approval_action_creates_an_audit_record(): void
    {
        Storage::fake('public');
        $this->seed(AuthenticationDemoSeeder::class);
        $this->seed(ProcurementFlowSeeder::class);
        $this->actingAs(User::where('email', 'logistik@sip.ukdw.ac.id')->firstOrFail());
        $count = AuditLog::count();
        $target = PermohonanPengadaan::query()
            ->where('nomor_tor_kas_bon_permintaan', ProcurementFlowSeeder::reference(1))
            ->firstOrFail();

        $this->postJson("/api/v1/permohonan-pengadaan/{$target->permohonan_id}/approval", [
            'keputusan' => 'approve',
        ])->assertOk();

        $this->assertDatabaseHas('audit_log', [
            'module' => 'approval',
            'action' => 'approve',
            'reference' => $target->kodePermohonan(),
        ]);
        $this->assertSame($count + 1, AuditLog::query()->count());
    }
}
