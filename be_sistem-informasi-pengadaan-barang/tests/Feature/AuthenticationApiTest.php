<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\ApprovalPengadaan;
use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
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

    public function test_public_registration_creates_only_a_unit_pemohon_account(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'email' => 'pemohon.registrasi@example.test',
            'unit' => 'Biro2',
            'password' => 'password-baru',
            'role' => Role::KEPALA_BIRO_2,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'pemohon.registrasi@example.test')
            ->assertJsonPath('data.role_code', Role::UNIT_PEMOHON)
            ->assertJsonPath('data.home_path', '/unit-pemohon/dashboard');

        $user = User::query()->where('email', 'pemohon.registrasi@example.test')->firstOrFail();

        $this->assertSame(Role::UNIT_PEMOHON, $user->role?->code());
        $this->assertSame('Biro2', $user->unit_pemohon);
        $this->assertTrue(Hash::check('password-baru', $user->password));

        $this->postJson('/api/v1/auth/register', [
            'email' => 'pemohon.registrasi@example.test',
            'unit' => 'FT',
            'password' => 'password-baru',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/v1/auth/register', [
            'email' => 'pemohon.unit-duplikat@example.test',
            'unit' => 'Biro2',
            'password' => 'password-baru',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['unit']);
    }

    public function test_login_me_and_logout_use_the_web_session_guard(): void
    {
        $user = $this->createAccount(Role::UNIT_KASIR, 'Kasir Autentikasi', '9100000002');

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonPath('data.role_code', Role::UNIT_KASIR)
            ->assertJsonPath('data.home_path', '/biro2/kasir/dashboard');

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');

        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_role_middleware_allows_only_the_configured_role(): void
    {
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Auth', '9100000003');
        $unit = $this->createAccount(Role::UNIT_PEMOHON, 'Pemohon Auth', '9100000004');

        $this->actingAs($head)->getJson('/api/v1/anggaran')->assertOk();

        $this->actingAs($unit)
            ->getJson('/api/v1/anggaran')
            ->assertForbidden()
            ->assertJsonPath('role', Role::UNIT_PEMOHON);

        Auth::guard('web')->logout();

        $this->getJson('/api/v1/anggaran')->assertUnauthorized();
    }

    public function test_logistics_verifies_before_the_head_can_approve(): void
    {
        $logistics = $this->createAccount(
            Role::UNIT_LOGISTIK_INVENTARIS,
            'Logistik Auth',
            '9100000008'
        );
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Approval Auth', '9100000009');
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $this->createAccount(
                Role::UNIT_PEMOHON,
                'Pemohon Approval Auth',
                '9100000010',
                'Unit Approval Auth'
            )->user_id,
            'unit_pemohon' => 'Unit Approval Auth',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian alur verifikasi Logistik sebelum approval Kepala Biro 2.',
            'estimasi_anggaran' => 2500000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ]);

        $this->actingAs($head)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.can_decide', false)
            ->assertJsonPath('data.0.decision_role', Role::UNIT_LOGISTIK_INVENTARIS);

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertConflict();

        $this->actingAs($logistics)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.can_decide', true)
            ->assertJsonPath('data.0.decision_role', Role::UNIT_LOGISTIK_INVENTARIS);

        $this->actingAs($logistics)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
                'perlu_approval_wr2' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_kepala_biro_2')
            ->assertJsonPath('data.approval.0.level', ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2)
            ->assertJsonPath('data.approval.0.level_code', 'verifikasi_biro_2')
            ->assertJsonPath('data.approval.0.perlu_approval_wr2', false);

        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'user_id' => $logistics->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2,
            'approval_status' => 'disetujui',
            'perlu_approval_wr2' => 0,
        ]);

        $this->actingAs($logistics)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.can_decide', false)
            ->assertJsonPath('data.0.decision_role', Role::KEPALA_BIRO_2);

        $this->actingAs($logistics)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertConflict();

        $this->actingAs($head)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.can_decide', true)
            ->assertJsonPath('data.0.decision_role', Role::KEPALA_BIRO_2);

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'disetujui');

        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'user_id' => $head->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            'approval_status' => 'disetujui',
        ]);

        $unverified = PermohonanPengadaan::query()->create([
            'user_id' => $request->user_id,
            'unit_pemohon' => 'Unit Approval Auth',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian penolakan approval tanpa verifikasi Logistik.',
            'estimasi_anggaran' => 1500000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ]);

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$unverified->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'Permohonan belum memiliki verifikasi Logistik yang disetujui.');
    }

    public function test_wr2_approval_queue_only_contains_high_value_requests(): void
    {
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Queue Auth', '9100000011');
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Queue Auth', '9100000012');
        $requester = $this->createAccount(
            Role::UNIT_PEMOHON,
            'Pemohon Queue Auth',
            '9100000013',
            'Unit Queue Auth'
        );

        $high = PermohonanPengadaan::query()->create([
            'user_id' => $requester->user_id,
            'unit_pemohon' => 'Unit Queue Auth',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Permohonan yang harus masuk antrean WR2.',
            'estimasi_anggaran' => 100000001,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_approval_wr2',
        ]);
        PermohonanPengadaan::query()->create([
            'user_id' => $requester->user_id,
            'unit_pemohon' => 'Unit Queue Auth',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Permohonan rendah yang tidak perlu WR2.',
            'estimasi_anggaran' => 100000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_approval_wr2',
        ]);

        $this->actingAs($wr2)
            ->getJson('/api/v1/permohonan-pengadaan?scope=approval_wr2&unit=Unit%20Queue%20Auth')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $high->permohonan_id)
            ->assertJsonPath('data.0.requires_wr2_approval', true)
            ->assertJsonPath('data.0.can_decide', true);

        $this->actingAs($wr2)
            ->getJson("/api/v1/permohonan-pengadaan/{$high->permohonan_id}")
            ->assertOk()
            ->assertJsonPath('data.requires_wr2_approval', true);

        $this->actingAs($head)
            ->getJson('/api/v1/permohonan-pengadaan?scope=approval_wr2&unit=Unit%20Queue%20Auth')
            ->assertForbidden();
    }

    public function test_requester_cannot_view_another_account_request(): void
    {
        $owner = $this->createAccount(Role::UNIT_PEMOHON, 'Pemilik Permohonan', '9100000005', 'Unit Pemilik Uji');
        $other = $this->createAccount(Role::UNIT_PEMOHON, 'Pemohon Lain', '9100000006', 'Unit Lain Uji');
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $owner->user_id,
            'unit_pemohon' => $owner->unit_pemohon,
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian pembatasan kepemilikan.',
            'estimasi_anggaran' => 1000000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'diajukan',
        ]);
        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => 'Barang Uji',
            'detail_jumlah' => 1,
            'spesifikasi' => 'Spesifikasi uji.',
        ]);

        $this->actingAs($other)
            ->getJson('/api/v1/permohonan-pengadaan/'.$request->permohonan_id)
            ->assertForbidden();
    }

    public function test_wr2_cannot_self_approve_a_request_created_by_wr2(): void
    {
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Auth', '9100000007');
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $wr2->user_id,
            'unit_pemohon' => null,
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian larangan self approval WR2.',
            'estimasi_anggaran' => 1000000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'menunggu_approval_wr2',
        ]);

        $this->actingAs($wr2)
            ->postJson('/api/v1/permohonan-pengadaan/'.$request->permohonan_id.'/approval', [
                'keputusan' => 'approve',
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'WR2 tidak dapat melakukan self-approval atas permohonan yang dibuat sendiri.');
    }

    private function createAccount(
        string $roleCode,
        string $name,
        string $identifier,
        ?string $unit = null,
    ): User {
        $role = Role::query()->firstOrCreate([
            'role_name' => Role::displayNameFor($roleCode),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'unit_pemohon' => $unit,
            'email' => strtolower(str_replace(' ', '-', $name)).'@auth.test',
            'password' => 'password',
        ]);
    }
}
