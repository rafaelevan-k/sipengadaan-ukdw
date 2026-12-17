<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IncomingRequestPendingCountsApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
    }

    public function test_counts_follow_each_roles_workflow_status_without_table_filters_or_pagination(): void
    {
        $logistics = $this->account(Role::UNIT_LOGISTIK_INVENTARIS);
        $this->actingAs($logistics);
        $url = '/api/v1/permohonan-pengadaan/pending-counts';
        $baseline = $this->getJson($url)->assertOk()->json('data');

        foreach ([
            'menunggu_approval_kepala_biro_2', 'Pending Kepala Biro', 'Pending Kepala Biro 2',
            'diajukan', 'Diajukan', 'menunggu_verifikasi_biro_2', 'Menunggu Verifikasi', 'Menunggu Verifikasi Biro 2',
            'menunggu_approval_wr2', 'disetujui', 'ditolak', 'revisi_unit_pemohon', 'diproses_pembelian', 'selesai', 'dibatalkan',
        ] as $status) {
            PermohonanPengadaan::query()->create([
                'user_id' => $logistics->user_id, 'unit_pemohon' => 'Unit Notifikasi',
                'tgl_pengajuan' => '2038-08-10', 'alasan' => 'Pengujian jumlah antrean',
                'estimasi_anggaran' => 500000, 'prioritas' => 'rendah', 'permohonan_status' => $status,
            ]);
        }

        $expected = [
            'kepala_biro_2' => $baseline['kepala_biro_2'] + 3,
            'unit_logistik_inventaris' => $baseline['unit_logistik_inventaris'] + 5,
        ];
        $this->getJson($url.'?status=selesai&unit=TidakAda&page=99&limit=1')
            ->assertOk()->assertExactJson(['data' => $expected]);
        $this->actingAs($this->account(Role::KEPALA_BIRO_2));
        $this->getJson($url)->assertOk()->assertExactJson(['data' => $expected]);

        // A processed request must immediately leave the logistics count.
        $request = PermohonanPengadaan::query()->where('user_id', $logistics->user_id)
            ->where('permohonan_status', 'diajukan')->firstOrFail();
        $this->actingAs($logistics);
        $this->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
            'keputusan' => 'tolak', 'catatan' => 'Kebutuhan tidak sesuai.',
        ])->assertOk();
        $expected['unit_logistik_inventaris']--;
        $this->getJson($url)->assertOk()->assertExactJson(['data' => $expected]);
    }

    public function test_waiting_verification_filter_matches_the_logistics_badge(): void
    {
        $logistics = $this->account(Role::UNIT_LOGISTIK_INVENTARIS);
        $this->actingAs($logistics);
        $countUrl = '/api/v1/permohonan-pengadaan/pending-counts';
        $listUrl = '/api/v1/permohonan-pengadaan?status=Menunggu%20Verifikasi&limit=1';
        $baselineBadge = $this->getJson($countUrl)->assertOk()->json('data.unit_logistik_inventaris');
        $baselineList = $this->getJson($listUrl)->assertOk()->json('meta.total');
        $this->assertSame($baselineBadge, $baselineList);

        foreach (['diajukan', 'menunggu_verifikasi_biro_2', 'menunggu_approval_kepala_biro_2'] as $status) {
            PermohonanPengadaan::query()->create([
                'user_id' => $logistics->user_id, 'unit_pemohon' => 'Unit Filter',
                'tgl_pengajuan' => '2038-08-11', 'alasan' => 'Pengujian filter status',
                'estimasi_anggaran' => 500000, 'prioritas' => 'rendah', 'permohonan_status' => $status,
            ]);
        }

        $this->getJson($countUrl)->assertOk()->assertJsonPath('data.unit_logistik_inventaris', $baselineBadge + 2);
        $this->getJson($listUrl)->assertOk()->assertJsonPath('meta.total', $baselineList + 2);
        $statuses = collect($this->getJson('/api/v1/permohonan-pengadaan?status=Menunggu%20Verifikasi&q=Pengujian%20filter%20status&limit=100')
            ->assertOk()->json('data'))->pluck('status')->unique()->values()->all();
        $this->assertSame(['Menunggu Verifikasi'], $statuses);
    }

    public function test_pending_counts_require_an_authorized_session(): void
    {
        $url = '/api/v1/permohonan-pengadaan/pending-counts';
        $this->getJson($url)->assertUnauthorized();
        foreach ([Role::UNIT_KASIR, Role::UNIT_PEMOHON, Role::WAKIL_REKTOR_2, Role::UNIT_KRT] as $role) {
            $this->actingAs($this->account($role));
            $this->getJson($url)->assertForbidden();
        }
    }

    private function account(string $code): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => Role::displayNameFor($code)]);

        return User::query()->create([
            'role_id' => $role->role_id, 'email' => uniqid('pending-count-').'@example.test', 'password' => 'password',
        ]);
    }
}
