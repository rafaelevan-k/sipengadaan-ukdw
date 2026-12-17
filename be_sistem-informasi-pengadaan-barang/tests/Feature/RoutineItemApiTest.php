<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class RoutineItemApiTest extends TestCase
{
    use DatabaseTransactions;

    private const ENDPOINT = '/api/v1/permohonan-pengadaan/barang-rutin';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
    }

    public function test_it_groups_unit_items_by_name_using_the_latest_submission(): void
    {
        $unit = $this->unit();
        $owner = $this->account($unit);
        $colleague = $this->account($unit);

        $this->procurement($owner, $unit, '2036-01-10', 'selesai', [
            ['nama_barang' => 'Kertas HVS A4', 'harga_satuan' => 45_000, 'unit_desc' => 'Sinar Dunia', 'satuan' => 'Rim'],
        ]);
        $this->procurement($colleague, $unit, '2036-03-05', 'diajukan', [
            ['nama_barang' => '  kertas   hvs a4 ', 'harga_satuan' => 52_000, 'unit_desc' => 'PaperOne', 'satuan' => 'Rim',
                'kategori_barang' => 'alat_tulis_kantor', 'vendor_rekomendasi_user' => 'Toko ATK Jaya', 'spesifikasi' => '80 gsm'],
            ['nama_barang' => 'Monitor LG 24 Inch', 'harga_satuan' => 2_000_000],
        ]);
        $this->procurement($owner, $unit, '2036-02-01', 'menunggu_verifikasi_biro_2', [
            ['nama_barang' => 'Monitor ROG 27 Inch', 'harga_satuan' => 6_000_000],
        ]);

        $response = $this->actingAs($owner)->getJson(self::ENDPOINT)->assertOk();

        $response->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.nama_barang', 'kertas hvs a4')
            ->assertJsonPath('data.0.frekuensi', 2)
            ->assertJsonPath('data.0.harga_satuan', 52_000)
            ->assertJsonPath('data.0.unit_desc', 'PaperOne')
            ->assertJsonPath('data.0.satuan', 'Rim')
            ->assertJsonPath('data.0.kategori_barang', 'alat_tulis_kantor')
            ->assertJsonPath('data.0.vendor_rekomendasi_user', 'Toko ATK Jaya')
            ->assertJsonPath('data.0.spesifikasi', '80 gsm')
            ->assertJsonPath('data.0.terakhir_diajukan', '2036-03-05')
            // Items submitted once are still offered, newest first.
            ->assertJsonPath('data.1.nama_barang', 'Monitor LG 24 Inch')
            ->assertJsonPath('data.2.nama_barang', 'Monitor ROG 27 Inch');
    }

    public function test_it_ignores_rejected_cancelled_and_other_unit_requests(): void
    {
        $unit = $this->unit();
        $owner = $this->account($unit);
        $otherUnit = $this->unit();
        $outsider = $this->account($otherUnit);

        $this->procurement($owner, $unit, '2036-01-01', 'Ditolak', [['nama_barang' => 'Barang Ditolak']]);
        $this->procurement($owner, $unit, '2036-01-02', 'dibatalkan', [['nama_barang' => 'Barang Dibatalkan']]);
        $this->procurement($outsider, $otherUnit, '2036-01-03', 'selesai', [['nama_barang' => 'Barang Unit Lain']]);
        $this->procurement($owner, $unit, '2036-01-04', 'revisi_unit_pemohon', [['nama_barang' => 'Barang Revisi']]);

        $this->actingAs($owner)->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_barang', 'Barang Revisi');
    }

    public function test_it_returns_an_empty_list_for_a_unit_without_history(): void
    {
        $this->actingAs($this->account($this->unit()))->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_wakil_rektor_2_only_receives_items_from_its_own_requests(): void
    {
        $unit = $this->unit();
        $wr2 = $this->account(null, Role::WAKIL_REKTOR_2);
        $otherWr2 = $this->account(null, Role::WAKIL_REKTOR_2);

        $this->procurement($wr2, $unit, '2036-04-01', 'disetujui', [['nama_barang' => 'Proyektor Rektorat']]);
        $this->procurement($otherWr2, $unit, '2036-04-02', 'disetujui', [['nama_barang' => 'Barang WR2 Lain']]);
        $this->procurement($this->account($unit), $unit, '2036-04-03', 'selesai', [['nama_barang' => 'Barang Unit']]);

        $this->actingAs($wr2)->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_barang', 'Proyektor Rektorat');
    }

    public function test_other_roles_cannot_access_routine_items(): void
    {
        $this->actingAs($this->account(null, Role::KEPALA_BIRO_2))->getJson(self::ENDPOINT)
            ->assertForbidden();
    }

    private function unit(): Role
    {
        $suffix = Str::upper(Str::random(6));

        return Role::query()->create(['kode_unit' => 'RI_'.$suffix, 'role_name' => 'Routine Item '.$suffix, 'aktif' => true]);
    }

    private function account(?Role $unit, string $code = Role::UNIT_PEMOHON): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => Role::displayNameFor($code)]);
        return User::factory()->create(['role_id' => $role->role_id, 'unit_id' => $unit?->role_id, 'unit_pemohon' => $unit?->kode_unit]);
    }

    /** @param array<int, array<string, mixed>> $items */
    private function procurement(User $author, Role $unit, string $date, string $status, array $items): PermohonanPengadaan
    {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $author->user_id, 'unit_pemohon' => $unit->kode_unit, 'nama_pengaju' => $unit->kode_unit,
            'tgl_pengajuan' => $date, 'alasan' => 'Barang baru', 'estimasi_anggaran' => 100000,
            'prioritas' => 'rendah', 'permohonan_status' => $status,
        ]);

        foreach ($items as $item) {
            DetailBarangPengadaan::query()->create([
                'permohonan_id' => $request->permohonan_id,
                'detail_jumlah' => 1,
                'satuan' => 'Unit',
                'spesifikasi' => 'Spesifikasi pengujian barang rutin',
                'harga_satuan' => 100000,
                'kategori_barang' => 'peralatan',
                ...$item,
            ]);
        }

        return $request;
    }
}
