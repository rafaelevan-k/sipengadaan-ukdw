<?php

use Database\Seeders\UnitKerjaSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_kerja', function (Blueprint $table): void {
            $table->id('unit_kerja_id');
            $table->string('kode_unit', 100)->unique();
            $table->string('nama_unit', 255)->unique();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['aktif', 'urutan']);
        });

        $now = now();
        DB::table('unit_kerja')->insert(array_map(
            static fn (array $definition): array => [
                ...$definition,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            UnitKerjaSeeder::definitions(),
        ));
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_kerja');
    }
};
