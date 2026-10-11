<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\SuperAdminRoleSeeder;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminAccountTest extends TestCase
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

    public function test_seeder_creates_a_super_admin_with_a_hashed_password_and_no_unit(): void
    {
        $this->seed(SuperAdminRoleSeeder::class);
        $user = $this->superAdmin();

        $this->assertSame(Role::SUPER_ADMIN, $user->role->code());
        $this->assertNull($user->unit_pemohon);
        $this->assertNull($user->role->kode_unit);
        $this->assertNotSame('password', $user->password);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertNotContains('*', $user->role->permissions());
        $this->assertFalse($user->role->hasPermission('procurement.approve'));
        $this->assertTrue($user->role->hasPermission('account.password.reset'));
    }

    public function test_repeat_seeding_preserves_the_account_and_its_changed_password(): void
    {
        $this->seed(SuperAdminRoleSeeder::class);
        $user = $this->superAdmin();
        $user->update(['password' => 'kata-sandi-sudah-diubah']);

        $this->seed(SuperAdminRoleSeeder::class);

        $this->assertSame($user->user_id, $this->superAdmin()->user_id);
        $this->assertSame(1, User::query()->where('email', $user->email)->count());
        $this->assertTrue(Hash::check('kata-sandi-sudah-diubah', $this->superAdmin()->password));
        $this->assertSame(1, Role::query()->where('role_name', 'Super Admin')->count());
    }

    public function test_super_admin_can_login_and_receives_its_own_home_path_without_password_data(): void
    {
        $this->seed(SuperAdminRoleSeeder::class);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'super@sip.ukdw.ac.id',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.role_code', Role::SUPER_ADMIN)
            ->assertJsonPath('data.home_path', '/super-admin/kontrol-akun')
            ->assertJsonMissingPath('data.password');

        $this->getJson('/api/v1/auth/me')->assertOk()
            ->assertJsonPath('data.email', 'super@sip.ukdw.ac.id')
            ->assertJsonPath('data.role_code', Role::SUPER_ADMIN)
            ->assertJsonPath('data.home_path', '/super-admin/kontrol-akun')
            ->assertJsonMissingPath('data.password');

        $this->postJson('/api/v1/auth/logout')->assertOk();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_super_admin_is_not_allowed_to_access_procurement_operations(): void
    {
        $this->seed(SuperAdminRoleSeeder::class);
        $this->actingAs($this->superAdmin());

        foreach ([
            '/api/v1/dashboard/kepala-biro-2',
            '/api/v1/dashboard/kasir',
            '/api/v1/anggaran',
            '/api/v1/permohonan-pengadaan',
        ] as $path) {
            $this->getJson($path)->assertForbidden()
                ->assertJsonPath('role', Role::SUPER_ADMIN);
        }
    }

    private function superAdmin(): User
    {
        return User::query()->with('role')->where('email', 'super@sip.ukdw.ac.id')->firstOrFail();
    }
}
