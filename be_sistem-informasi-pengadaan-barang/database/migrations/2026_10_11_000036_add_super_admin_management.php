<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('role', function (Blueprint $table): void {
            $table->string('access_code')->nullable();
            $table->json('unit_aliases')->nullable();
            $table->foreignId('merged_into_id')->nullable()->constrained('role', 'role_id')->restrictOnDelete();
        });

        Schema::table('users', function (Blueprint $table): void {
            // A merger may put several existing accounts in the same unit.
            $table->dropUnique('users_unit_pemohon_unique');
            $table->index('unit_pemohon');
            $table->foreignId('unit_id')->nullable()->constrained('role', 'role_id')->restrictOnDelete();
            $table->boolean('password_reset_required')->default(false);
            $table->timestamp('password_reset_at')->nullable();
            $table->timestamp('temporary_password_expires_at')->nullable();
            $table->timestamp('temporary_password_used_at')->nullable();
            $table->uuid('password_reset_token')->nullable();
            $table->unsignedInteger('auth_version')->default(0);
        });

        DB::transaction(function (): void {
            foreach (Role::query()->get() as $role) {
                DB::table('role')->where('role_id', $role->role_id)->update([
                    // Freeze access independently of the editable unit label.
                    'access_code' => $role->code(),
                    'unit_aliases' => $role->kode_unit === null ? null : json_encode($role->unitValues()),
                ]);
            }

            foreach (DB::table('users')->get(['user_id', 'role_id', 'unit_pemohon']) as $user) {
                $value = trim((string) $user->unit_pemohon);
                $unit = $value !== '' ? Role::resolveUnit($value, true) : null;
                $role = Role::query()->find($user->role_id);
                if ($unit === null && $value === '' && $role?->kode_unit !== null) {
                    $unit = $role;
                }
                if ($unit === null && $value !== '') {
                    $aliases = [
                        'Biro 2' => 'Biro2',
                        'Biro Administrasi Akademik' => 'BAA',
                        'Bagian Kemahasiswaan' => 'Bagian Kemahasiswaan',
                    ];
                    $unit = Role::resolveUnit($aliases[$value] ?? $value, true);
                }
                if ($unit === null && $value !== '') {
                    // Retain uncatalogued legacy identities rather than losing accounts.
                    $id = DB::table('role')->insertGetId([
                        'kode_unit' => 'LEGACY_'.strtoupper(substr(hash('sha256', $value), 0, 16)),
                        'role_name' => DB::table('role')->where('role_name', $value)->exists() ? $value.' (unit)' : $value,
                        'access_code' => Role::UNIT_PEMOHON,
                        'unit_aliases' => json_encode([$value]),
                        'urutan' => 1000,
                        'aktif' => true,
                    ], 'role_id');
                    $unit = Role::query()->findOrFail($id);
                }
                if ($unit !== null) {
                    DB::table('users')->where('user_id', $user->user_id)->update([
                        'unit_id' => $unit->role_id,
                        'unit_pemohon' => $unit->kode_unit,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNotNull('unit_pemohon')->groupBy('unit_pemohon')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Rollback tidak tersedia setelah beberapa akun berada di satu unit. Pertahankan relasi hasil merger.');
        }
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('unit_id');
            $table->dropIndex(['unit_pemohon']);
            $table->unique('unit_pemohon');
            $table->dropColumn(['password_reset_required', 'password_reset_at', 'temporary_password_expires_at', 'temporary_password_used_at', 'password_reset_token', 'auth_version']);
        });
        Schema::table('role', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('merged_into_id');
            $table->dropColumn(['access_code', 'unit_aliases']);
        });
    }
};
