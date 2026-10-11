<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Jobs\SendTemporaryPassword;
use App\Mail\TemporaryPasswordMail;
use App\Models\AnggaranUnit;
use App\Models\AuditLog;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Services\Procurement\AnggaranUnitMetricsService;
use App\Services\Procurement\ProcurementReportService;
use App\Services\SuperAdmin\AccountPasswordService;
use App\Services\SuperAdmin\PasswordDelivery;
use Database\Seeders\SuperAdminRoleSeeder;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SuperAdminManagementTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
        $this->seed(SuperAdminRoleSeeder::class);
        $this->admin = User::query()->where('email', 'super@sip.ukdw.ac.id')->firstOrFail();
    }

    public function test_only_super_admin_can_access_every_management_endpoint(): void
    {
        $operations = [
            ['GET', '/directory', []], ['POST', '/accounts/1/reset-password', ['delivery' => 'manual']],
            ['POST', '/units', ['code' => 'TEST', 'name' => 'Test']],
            ['PATCH', '/units/1', ['name' => 'Test']],
            ['POST', '/units/merge', ['source_unit_ids' => [1], 'target_unit_id' => 2]],
        ];
        foreach ($operations as [$method, $path, $body]) {
            $this->json($method, '/api/v1/super-admin'.$path, $body)->assertUnauthorized();
        }
        foreach ([Role::ADMIN, Role::KEPALA_BIRO_2, Role::UNIT_PEMOHON] as $code) {
            $this->actingAs($this->account($code));
            foreach ($operations as [$method, $path, $body]) {
                $this->json($method, '/api/v1/super-admin'.$path, $body)->assertForbidden();
            }
        }
    }

    public function test_directory_has_stable_unit_ids_and_never_exposes_credentials(): void
    {
        $unit = $this->unit('DIRECTORY');
        $account = $this->account(Role::UNIT_PEMOHON, $unit);
        $response = $this->actingAs($this->admin)->getJson('/api/v1/super-admin/directory')->assertOk();
        $entry = collect($response->json('data.accounts'))->firstWhere('user_id', $account->user_id);
        $this->assertSame($unit->role_id, $entry['unit_id']);
        $this->assertSame(Role::UNIT_PEMOHON, $entry['role_code']);
        $this->assertFalse($entry['password_reset_required']);
        foreach ($response->json('data.accounts') as $row) {
            $this->assertSame(['user_id', 'name', 'email', 'role_code', 'role_name', 'unit_id', 'password_reset_required', 'password_reset_at'], array_keys($row));
        }
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_manual_reset_enforces_one_time_login_and_password_change(): void
    {
        $account = $this->account(Role::UNIT_KASIR);
        $reset = $this->reset($account)->assertOk()->assertJsonPath('data.delivery_status', 'ready');
        $password = $reset->json('data.temporary_password');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{8}$/', $password);
        $this->assertTrue(Hash::check($password, $account->fresh()->password));
        $this->assertStringNotContainsString($password, AuditLog::query()->latest('audit_id')->first()->toJson());
        $this->assertStringContainsString('no-store', $reset->headers->get('Cache-Control'));
        $this->endSession();

        $this->login($account, 'password')->assertUnauthorized();
        $this->login($account, $password)->assertOk()
            ->assertJsonPath('data.password_reset_required', true)
            ->assertJsonPath('data.home_path', '/auth/ganti-kata-sandi');
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.password_reset_required', true);
        $this->getJson('/api/v1/dashboard/kasir')->assertForbidden()->assertJsonPath('password_reset_required', true);
        $this->putJson('/api/v1/auth/password', ['password' => 'short', 'password_confirmation' => 'different'])
            ->assertUnprocessable();
        $this->putJson('/api/v1/auth/password', ['password' => $password, 'password_confirmation' => $password])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson('/api/v1/auth/password', ['password' => 'sandi-baru-aman', 'password_confirmation' => 'sandi-baru-aman'])
            ->assertOk()->assertJsonPath('data.password_reset_required', false)
            ->assertJsonPath('data.home_path', '/biro2/kasir/dashboard');
        $this->getJson('/api/v1/dashboard/kasir')->assertOk();
        $this->endSession();
        $this->login($account, $password)->assertUnauthorized();
        $this->login($account, 'sandi-baru-aman')->assertOk();
    }

    public function test_used_temporary_password_cannot_start_a_second_session(): void
    {
        $account = $this->account();
        $password = $this->reset($account)->assertOk()->json('data.temporary_password');
        $this->endSession();
        $this->login($account, $password)->assertOk();
        $this->endSession();
        $this->login($account, $password)->assertUnauthorized();
        $this->assertTrue($account->fresh()->password_reset_required);
    }

    public function test_reset_again_revokes_old_sessions_and_the_previous_temporary_password(): void
    {
        $account = $this->account();
        $previous = $this->reset($account)->assertOk()->json('data.temporary_password');
        $version = $account->fresh()->auth_version;
        $next = $this->reset($account)->assertOk()->json('data.temporary_password');
        $this->actingAs($account->fresh())->withSession(['auth_version' => $version])
            ->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->endSession();
        $this->login($account, $previous)->assertUnauthorized();
        $this->login($account, $next)->assertOk();
    }

    public function test_reset_revokes_a_session_created_before_migration_and_blocks_self_reset(): void
    {
        $account = $this->account();
        $this->actingAs($account)->getJson('/api/v1/auth/me')->assertOk();
        $this->reset($account)->assertOk();
        $this->actingAs($account->fresh())->withSession(['auth_version' => 0])->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->endSession();
        $this->reset($this->admin)->assertUnprocessable();
    }

    public function test_expired_password_and_recovery_session_are_rejected(): void
    {
        config(['super_admin.temporary_password_ttl_minutes' => 1]);
        $account = $this->account();
        $password = $this->reset($account)->assertOk()->json('data.temporary_password');
        $this->endSession();
        $this->travel(2)->minutes();
        $this->login($account, $password)->assertUnauthorized();
        $this->travelBack();
        $this->login($account, $password)->assertOk();
        $this->travel(2)->minutes();
        $this->putJson('/api/v1/auth/password', ['password' => 'sandi-baru-aman', 'password_confirmation' => 'sandi-baru-aman'])->assertUnauthorized();
        $this->travelBack();
    }

    public function test_email_job_is_encrypted_and_password_is_not_returned_to_admin(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $account = $this->account();
        $this->reset($account, 'email')->assertOk()->assertJsonMissingPath('data.temporary_password')
            ->assertJsonPath('data.delivery_status', 'queued');
        $payload = json_decode(DB::table('jobs')->latest('id')->value('payload'), true);
        $job = unserialize(Crypt::decrypt($payload['data']['command']));
        $this->assertInstanceOf(SendTemporaryPassword::class, $job);
        $job->handle(app(PasswordDelivery::class));
        Mail::assertSent(TemporaryPasswordMail::class, function (TemporaryPasswordMail $mail) use ($account, $payload): bool {
            $this->assertSame(8, strlen($mail->temporaryPassword));
            $this->assertTrue(Hash::check($mail->temporaryPassword, $account->fresh()->password));
            $this->assertStringNotContainsString($mail->temporaryPassword, json_encode($payload));
            $this->assertStringContainsString($mail->temporaryPassword, $mail->render());

            return $mail->hasTo($account->email);
        });
    }

    public function test_superseded_email_job_does_not_send_an_old_password(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $account = $this->account();
        $this->reset($account, 'email')->assertOk();
        $payload = json_decode(DB::table('jobs')->latest('id')->value('payload'), true);
        $job = unserialize(Crypt::decrypt($payload['data']['command']));
        $this->reset($account)->assertOk();
        $job->handle(app(PasswordDelivery::class));
        Mail::assertNothingSent();
    }

    public function test_email_configuration_failure_does_not_reset_the_account(): void
    {
        $account = $this->account();
        $hash = $account->password;
        foreach (['log', 'array', 'failover'] as $mailer) {
            config(['mail.default' => $mailer]);
            $this->reset($account, 'email')->assertUnprocessable()->assertJsonValidationErrors('delivery');
            $this->assertSame($hash, $account->fresh()->password);
            $this->assertFalse($account->fresh()->password_reset_required);
        }
    }

    public function test_queue_failure_rolls_back_password_reset(): void
    {
        config(['mail.default' => 'smtp']);
        $account = $this->account();
        $hash = $account->password;
        Bus::shouldReceive('dispatch')->once()->andThrow(new \RuntimeException('Queue unavailable'));
        try {
            app(AccountPasswordService::class)->reset($this->admin, $account->user_id, 'email');
            $this->fail('Expected a queue exception.');
        } catch (\RuntimeException $error) {
            $this->assertSame('Queue unavailable', $error->getMessage());
        }
        $this->assertSame($hash, $account->fresh()->password);
        $this->assertFalse($account->fresh()->password_reset_required);
    }

    public function test_unit_create_and_rename_update_public_catalog_without_changing_access(): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/super-admin/units', ['code' => 'SA_NEW', 'name' => '  Unit   Baru  '])->assertCreated();
        $unit = Role::query()->where('kode_unit', 'SA_NEW')->firstOrFail();
        $account = $this->account(Role::UNIT_PEMOHON, $unit);
        $this->patchJson('/api/v1/super-admin/units/'.$unit->role_id, ['name' => 'Unit Baru Diperbarui'])->assertOk();
        $this->assertSame('SA_NEW', $unit->fresh()->kode_unit);
        $this->assertSame(Role::UNIT_PEMOHON, $account->fresh()->role->code());
        $this->assertSame('Unit Baru Diperbarui', Role::labelForUnit('Unit Baru'));
        $this->getJson('/api/v1/unit-kerja')->assertJsonFragment(['code' => 'SA_NEW', 'name' => 'Unit Baru Diperbarui']);
        $this->endSession();
        $other = $this->unit('REGISTER');
        $this->postJson('/api/v1/auth/register', ['unit' => $other->kode_unit, 'email' => 'register.sa@example.test', 'password' => 'password-new'])->assertCreated();
        $this->assertDatabaseHas('users', ['email' => 'register.sa@example.test', 'unit_id' => $other->role_id]);
    }

    public function test_duplicate_codes_names_and_code_changes_are_rejected(): void
    {
        $unit = $this->unit('UNIQUE');
        $this->actingAs($this->admin);
        $this->postJson('/api/v1/super-admin/units', ['code' => strtolower($unit->kode_unit), 'name' => 'Another Unit'])->assertUnprocessable();
        $this->postJson('/api/v1/super-admin/units', ['code' => 'ANOTHER', 'name' => strtolower($unit->role_name)])->assertUnprocessable();
        $this->postJson('/api/v1/super-admin/units', ['code' => 'HAS SPACE', 'name' => 'Invalid Code'])->assertUnprocessable();
        $this->patchJson('/api/v1/super-admin/units/'.$unit->role_id, ['name' => 'Name', 'code' => 'CHANGE'])->assertUnprocessable();
        $this->patchJson('/api/v1/super-admin/units/'.$this->admin->role_id, ['name' => 'Rename Role'])->assertUnprocessable();
        $this->patchJson('/api/v1/super-admin/units/'.$unit->role_id, ['name' => 'Super Admin'])->assertUnprocessable();
    }

    public function test_unit_label_changes_do_not_change_an_existing_access_role(): void
    {
        $unit = $this->unit('ACCESS');
        $unit->forceFill(['access_code' => Role::UNIT_KASIR])->save();
        $account = User::factory()->create(['role_id' => $unit->role_id, 'unit_id' => $unit->role_id, 'unit_pemohon' => $unit->kode_unit]);
        $this->actingAs($this->admin)->patchJson('/api/v1/super-admin/units/'.$unit->role_id, ['name' => 'Nama Unit Diubah'])->assertOk();
        $this->assertSame(Role::UNIT_KASIR, $account->fresh()->role->code());
        $this->assertTrue($account->fresh()->role->hasPermission('payment.manage'));
    }

    public function test_multi_source_merge_preserves_accounts_roles_procurement_and_budget_history(): void
    {
        $first = $this->unit('SOURCE_1');
        $second = $this->unit('SOURCE_2');
        $target = $this->unit('TARGET');
        $a = $this->account(Role::UNIT_PEMOHON, $first);
        $b = $this->account(Role::UNIT_KASIR, $second);
        $c = $this->account(Role::UNIT_PEMOHON, $target);
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $a->user_id, 'unit_pemohon' => $first->kode_unit, 'nama_pengaju' => $first->role_name,
            'tgl_pengajuan' => '2035-01-01', 'alasan' => 'Historical merger request', 'estimasi_anggaran' => 1000000, 'prioritas' => 'rendah', 'permohonan_status' => 'diajukan',
        ]);
        $budget = AnggaranUnit::query()->create(['nama_unit' => $first->role_name, 'tahun_anggaran' => 2035, 'total_anggaran' => 2000000, 'total_permohonan' => 0, 'total_disetujui' => 0, 'realisasi_pembelian' => 0]);
        $targetBudget = AnggaranUnit::query()->create(['nama_unit' => $target->role_name, 'tahun_anggaran' => 2035, 'total_anggaran' => 3000000, 'total_permohonan' => 0, 'total_disetujui' => 0, 'realisasi_pembelian' => 0]);
        $this->actingAs($this->admin)->postJson('/api/v1/super-admin/units/merge', ['source_unit_ids' => [$first->role_id, $second->role_id], 'target_unit_id' => $target->role_id])->assertOk();
        foreach ([$a, $b, $c] as $account) {
            $this->assertSame($target->role_id, $account->fresh()->unit_id);
            $this->assertSame($target->kode_unit, $account->fresh()->unit_pemohon);
            $this->assertSame($account->role_id, $account->fresh()->role_id);
        }
        $this->assertSame($target->role_id, $first->fresh()->merged_into_id);
        $this->assertFalse($first->fresh()->aktif);
        $this->assertSame($first->kode_unit, $request->fresh()->unit_pemohon);
        $this->assertSame($first->role_name, $budget->fresh()->nama_unit);
        $metrics = app(AnggaranUnitMetricsService::class);
        $this->assertSame(1000000, $metrics->calculate($budget)['total_permohonan']);
        $this->assertSame(0, $metrics->calculate($targetBudget)['total_permohonan']);
        $this->getJson('/api/v1/unit-kerja')->assertJsonMissing(['code' => $first->kode_unit]);
        $this->endSession();
        $this->postJson('/api/v1/auth/register', ['unit' => $first->kode_unit, 'email' => 'merged.register@example.test', 'password' => 'password-new'])->assertUnprocessable();
    }

    public function test_merger_chains_point_to_the_final_active_target(): void
    {
        $a = $this->unit('CHAIN_A');
        $b = $this->unit('CHAIN_B');
        $c = $this->unit('CHAIN_C');
        $account = $this->account(Role::UNIT_PEMOHON, $a);
        $this->actingAs($this->admin);
        $this->postJson('/api/v1/super-admin/units/merge', ['source_unit_ids' => [$a->role_id], 'target_unit_id' => $b->role_id])->assertOk();
        $this->postJson('/api/v1/super-admin/units/merge', ['source_unit_ids' => [$b->role_id], 'target_unit_id' => $c->role_id])->assertOk();
        $this->assertSame($c->role_id, $a->fresh()->merged_into_id);
        $this->assertSame($c->role_id, $account->fresh()->unit_id);
        $this->assertSame($c->role_id, Role::resolveUnit($a->kode_unit)->role_id);
        $this->postJson('/api/v1/super-admin/units', ['code' => $a->kode_unit, 'name' => 'Reusing Archived Unit'])->assertUnprocessable();
    }

    public function test_unit_rename_keeps_historical_budget_and_report_aliases_connected(): void
    {
        $unit = $this->unit('RENAME_HISTORY');
        $account = $this->account(Role::UNIT_PEMOHON, $unit);
        $oldName = $unit->role_name;
        PermohonanPengadaan::query()->create([
            'user_id' => $account->user_id, 'unit_pemohon' => $oldName, 'nama_pengaju' => $oldName,
            'tgl_pengajuan' => '2036-01-01', 'alasan' => 'Historical rename request', 'estimasi_anggaran' => 1000000,
            'prioritas' => 'rendah', 'permohonan_status' => 'diajukan',
        ]);
        $budget = AnggaranUnit::query()->create(['nama_unit' => $oldName, 'tahun_anggaran' => 2036, 'total_anggaran' => 2000000, 'total_permohonan' => 0, 'total_disetujui' => 0, 'realisasi_pembelian' => 0]);
        $this->actingAs($this->admin)->patchJson('/api/v1/super-admin/units/'.$unit->role_id, ['name' => 'Updated Historical Unit'])->assertOk();
        $this->assertSame($oldName, $budget->fresh()->nama_unit);
        $this->assertSame(1000000, app(AnggaranUnitMetricsService::class)->calculate($budget)['total_permohonan']);
        $report = app(ProcurementReportService::class)->laporan(['tahun' => 2036]);
        $labels = collect($report['meta']['filters']['units'])->pluck('label')->all();
        $this->assertContains('Updated Historical Unit', $labels);
        $this->assertNotContains($oldName, $labels);
    }

    public function test_invalid_merges_leave_every_source_and_account_unchanged(): void
    {
        $source = $this->unit('INVALID_SOURCE');
        $target = $this->unit('INVALID_TARGET');
        $account = $this->account(Role::UNIT_PEMOHON, $source);
        $this->actingAs($this->admin);
        foreach ([[], [$source->role_id, $source->role_id], [$source->role_id, 9999999], [$target->role_id]] as $ids) {
            $this->postJson('/api/v1/super-admin/units/merge', ['source_unit_ids' => $ids, 'target_unit_id' => $target->role_id])->assertUnprocessable();
            $this->assertTrue($source->fresh()->aktif);
            $this->assertSame($source->role_id, $account->fresh()->unit_id);
        }
    }

    public function test_login_and_reset_are_rate_limited(): void
    {
        $account = $this->account();
        for ($index = 0; $index < 5; $index++) {
            $this->login($account, 'wrong')->assertUnauthorized();
        }
        $this->login($account, 'wrong')->assertStatus(429);
        for ($index = 0; $index < 20; $index++) {
            $this->reset($this->admin)->assertUnprocessable();
        }
        $this->reset($account)->assertStatus(429);
    }

    private function unit(string $suffix): Role
    {
        return Role::query()->create(['kode_unit' => 'SA_'.$suffix, 'role_name' => 'Super Admin Test '.$suffix, 'aktif' => true]);
    }

    private function account(string $role = Role::UNIT_PEMOHON, ?Role $unit = null): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => Role::displayNameFor($role)]);

        return User::factory()->create(['role_id' => $role->role_id, 'unit_id' => $unit?->role_id, 'unit_pemohon' => $unit?->kode_unit]);
    }

    private function reset(User $account, string $delivery = 'manual')
    {
        return $this->actingAs($this->admin)->postJson('/api/v1/super-admin/accounts/'.$account->user_id.'/reset-password', ['delivery' => $delivery]);
    }

    private function login(User $account, string $password)
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $account->email, 'password' => $password]);
    }

    private function endSession(): void
    {
        Auth::guard('web')->logout();
        $this->flushSession();
    }
}
