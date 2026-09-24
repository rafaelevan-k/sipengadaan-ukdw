<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrate account identifiers to email before removing the legacy fields.
     */
    public function up(): void
    {
        $accountEmails = [
            'Kepala Biro 2' => 'kepalabiro2@sip.ukdw.ac.id',
            'Wakil Rektor 2' => 'wr2@sip.ukdw.ac.id',
            'Unit Logistik & Inventaris' => 'logistik@sip.ukdw.ac.id',
            'Unit Kasir' => 'kasir@sip.ukdw.ac.id',
            'Unit KRT' => 'krt@sip.ukdw.ac.id',
        ];

        foreach ($accountEmails as $roleName => $email) {
            $roleId = DB::table('role')
                ->where('role_name', $roleName)
                ->value('role_id');

            if ($roleId === null) {
                continue;
            }

            $user = DB::table('users')
                ->where('role_id', $roleId)
                ->orderBy('user_id')
                ->first(['user_id', 'email']);

            if ($user === null || $user->email === $email) {
                continue;
            }

            $emailIsUsed = DB::table('users')
                ->where('email', $email)
                ->where('user_id', '!=', $user->user_id)
                ->exists();

            if ($emailIsUsed) {
                throw new RuntimeException("Email {$email} sudah dipakai akun lain.");
            }

            DB::table('users')
                ->where('user_id', $user->user_id)
                ->update(['email' => $email]);
        }

        if (Schema::hasColumn('users', 'nik')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropUnique('users_nik_unique');
                $table->dropColumn('nik');
            });
        }

        if (Schema::hasColumn('users', 'user_name')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('user_name');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'user_name')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('user_name')->nullable()->after('role_id');
            });
        }

        if (! Schema::hasColumn('users', 'nik')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('nik', 50)->nullable()->unique()->after('user_name');
            });
        }

        DB::table('users')
            ->whereNull('user_name')
            ->update(['user_name' => DB::raw('email')]);
    }
};
