<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Wr2DashboardTest extends TestCase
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

    public function test_dashboard_returns_dynamic_approval_budget_and_unit_summary(): void
    {
        $this->travelTo('2036-05-20 09:00:00');
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Dashboard Test');
        $requester = $this->createAccount(Role::UNIT_PEMOHON, 'Pemohon Dashboard Test');
        $baselineResponse = $this->actingAs($wr2)
            ->getJson('/api/v1/dashboard/wr2?tahun=2036')
            ->assertOk();
        $baselineSummary = $baselineResponse->json('data.summary');
        $baselineBudget = collect($baselineResponse->json('data.budget_summary'))->keyBy('key');
        $baselineUnits = collect($baselineResponse->json('data.unit_spendings'))->keyBy('name');

        $this->createRequest(
            $requester,
            '2036-05-18',
            'menunggu_approval_wr2',
            150_000_000,
            'Fakultas Teknologi Informasi',
            'tinggi'
        );
        $this->createRequest(
            $requester,
            '2036-05-10',
            'menunggu_approval_wr2',
            100_000_000,
            'Biro Administrasi Akademik'
        );
        $this->createRequest(
            $requester,
            '2036-04-10',
            'disetujui',
            200_000_000,
            'Fakultas Teknologi Informasi'
        );
        $this->createRequest(
            $requester,
            '2036-04-11',
            'diproses_pembelian',
            50_000_000,
            'Biro Administrasi Akademik'
        );
        $this->createRequest(
            $requester,
            '2036-04-12',
            'ditolak',
            30_000_000,
            'Fakultas Bisnis'
        );
        $this->createRequest(
            $requester,
            '2036-04-13',
            'dibatalkan',
            10_000_000,
            'Perpustakaan'
        );
        $this->createRequest(
            $requester,
            '2035-04-13',
            'disetujui',
            999_000_000,
            'Unit Tahun Sebelumnya'
        );

        $response = $this->actingAs($wr2)
            ->getJson('/api/v1/dashboard/wr2?tahun=2036')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'summary' => [
                        'pending_approval_count',
                        'pending_approval_value',
                        'preview_approval_count',
                        'preview_approval_value',
                        'sla_attention_count',
                        'approval_threshold',
                        'approved_count',
                        'rejected_count',
                        'revision_count',
                        'year',
                    ],
                    'budget_summary' => [
                        '*' => [
                            'key',
                            'label',
                            'note',
                            'value',
                            'value_numeric',
                            'percentage',
                        ],
                    ],
                    'unit_spendings' => [
                        '*' => ['name', 'value', 'value_numeric', 'percentage'],
                    ],
                    'period' => ['year', 'label'],
                    'capabilities',
                    'generated_at',
                ],
            ]);

        $this->assertSame(
            $baselineSummary['pending_approval_count'] + 1,
            $response->json('data.summary.pending_approval_count')
        );
        $this->assertSame(
            $baselineSummary['pending_approval_value'] + 150_000_000,
            $response->json('data.summary.pending_approval_value')
        );
        $this->assertGreaterThanOrEqual(150_000_000, $response->json('data.summary.preview_approval_value'));
        $this->assertGreaterThanOrEqual(1, $response->json('data.summary.sla_attention_count'));
        $this->assertSame($baselineSummary['approved_count'] + 2, $response->json('data.summary.approved_count'));
        $this->assertSame($baselineSummary['rejected_count'] + 2, $response->json('data.summary.rejected_count'));
        $this->assertSame(PermohonanPengadaan::WR2_APPROVAL_THRESHOLD, $response->json('data.summary.approval_threshold'));
        $this->assertSame(2036, $response->json('data.period.year'));

        $budget = collect($response->json('data.budget_summary'))->keyBy('key');
        $this->assertSame(
            $baselineBudget['approved']['value_numeric'] + 250_000_000,
            $budget['approved']['value_numeric']
        );
        $this->assertSame(
            $baselineBudget['pending']['value_numeric'] + 250_000_000,
            $budget['pending']['value_numeric']
        );
        $this->assertSame(
            $baselineBudget['rejected_cancelled']['value_numeric'] + 40_000_000,
            $budget['rejected_cancelled']['value_numeric']
        );

        $units = collect($response->json('data.unit_spendings'))->keyBy('name');
        $baselineFti = $baselineUnits->get('Fakultas Teknologi Informasi', ['value_numeric' => 0]);
        $baselineBaa = $baselineUnits->get('Biro Administrasi Akademik', ['value_numeric' => 0]);
        $this->assertSame(
            $baselineFti['value_numeric'] + 200_000_000,
            $units['Fakultas Teknologi Informasi']['value_numeric']
        );
        $this->assertSame(
            $baselineBaa['value_numeric'] + 50_000_000,
            $units['Biro Administrasi Akademik']['value_numeric']
        );
    }

    public function test_dashboard_is_limited_to_wr2_role(): void
    {
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Dashboard Access');
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Dashboard Access');

        $this->actingAs($wr2)
            ->getJson('/api/v1/dashboard/wr2')
            ->assertOk();

        $this->actingAs($head)
            ->getJson('/api/v1/dashboard/wr2')
            ->assertForbidden();

        auth()->logout();

        $this->getJson('/api/v1/dashboard/wr2')->assertUnauthorized();
    }

    private function createAccount(string $roleCode, string $name): User
    {
        $role = Role::query()->firstOrCreate([
            'role_name' => Role::displayNameFor($roleCode),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => uniqid('wr2-dashboard-', true).'@example.test',
            'password' => 'password',
        ]);
    }

    private function createRequest(
        User $user,
        string $date,
        string $status,
        int $budget,
        string $unit,
        string $priority = 'sedang',
    ): PermohonanPengadaan {
        return PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => $unit,
            'tgl_pengajuan' => $date,
            'alasan' => 'Pengujian dashboard Wakil Rektor 2.',
            'estimasi_anggaran' => $budget,
            'prioritas' => $priority,
            'permohonan_status' => $status,
        ]);
    }
}
