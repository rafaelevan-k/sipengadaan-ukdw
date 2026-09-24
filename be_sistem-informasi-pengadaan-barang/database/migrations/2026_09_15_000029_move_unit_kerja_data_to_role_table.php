<?php

use Database\Seeders\RoleUnitSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('role', function (Blueprint $table): void {
            $table->string('kode_unit', 100)->nullable()->unique();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->index(['aktif', 'urutan']);
        });

        $units = Schema::hasTable('unit_kerja')
            ? DB::table('unit_kerja')->get(['kode_unit', 'nama_unit', 'urutan', 'aktif'])
            : collect(RoleUnitSeeder::definitions());

        foreach ($units as $unit) {
            $unit = (array) $unit;

            DB::table('role')->updateOrInsert(
                ['kode_unit' => $unit['kode_unit']],
                [
                    'role_name' => $unit['nama_unit'],
                    'urutan' => $unit['urutan'],
                    'aktif' => $unit['aktif'],
                ]
            );
        }

        Schema::dropIfExists('unit_kerja');
    }

    public function down(): void
    {
        if (! Schema::hasTable('unit_kerja')) {
            Schema::create('unit_kerja', function (Blueprint $table): void {
                $table->id('unit_kerja_id');
                $table->string('kode_unit', 100)->unique();
                $table->string('nama_unit', 255)->unique();
                $table->unsignedSmallInteger('urutan')->default(0);
                $table->boolean('aktif')->default(true);
                $table->timestamps();

                $table->index(['aktif', 'urutan']);
            });
        }

        $units = DB::table('role')
            ->whereNotNull('kode_unit')
            ->get(['kode_unit', 'role_name', 'urutan', 'aktif']);

        foreach ($units as $unit) {
            DB::table('unit_kerja')->updateOrInsert(
                ['kode_unit' => $unit->kode_unit],
                [
                    'nama_unit' => $unit->role_name,
                    'urutan' => $unit->urutan,
                    'aktif' => $unit->aktif,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        DB::table('role')->whereNotNull('kode_unit')->delete();

        Schema::table('role', function (Blueprint $table): void {
            $table->dropIndex('role_aktif_urutan_index');
            $table->dropUnique('role_kode_unit_unique');
            $table->dropColumn(['kode_unit', 'urutan', 'aktif']);
        });
    }
};
