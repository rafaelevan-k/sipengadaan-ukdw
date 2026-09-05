<?php

namespace Tests\Feature;

use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\KepalaBiro2RoleSeeder;
use Database\Seeders\UnitPemohonDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcurementRequestApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_unit_pemohon_can_create_a_request_with_details_and_attachment(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        $user = $this->createUnitUser('FTI');

        $response = $this->post('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'nama_pengaju' => $user->user_name,
            'tgl_pengajuan' => '2035-08-25',
            'alasan' => 'Penambahan kebutuhan',
            'prioritas' => 'Mendesak',
            'catatan' => 'Dibutuhkan sebelum kegiatan semester baru.',
            'detail_barang' => json_encode([
                [
                    'nama_barang' => 'Monitor Pengujian',
                    'jumlah' => 2,
                    'satuan' => 'Unit',
                    'spesifikasi' => 'Monitor 24 inci dengan panel IPS.',
                    'harga_satuan' => 1_000_000,
                    'catatan' => 'Untuk laboratorium komputer.',
                ],
                [
                    'nama_barang' => 'Docking Station',
                    'jumlah' => 1,
                    'satuan' => 'Buah',
                    'spesifikasi' => 'USB-C docking station dengan HDMI.',
                    'harga_satuan' => 2_500_000,
                ],
            ]),
            'lampiran_file' => UploadedFile::fake()->create(
                'proposal-pengadaan.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonPath('data.unit', 'FTI')
            ->assertJsonPath('data.status_code', 'diajukan')
            ->assertJsonPath('data.prioritas_code', 'tinggi')
            ->assertJsonPath('data.estimasi_anggaran', 4_500_000)
            ->assertJsonPath('data.detail_barang.0.satuan', 'Unit')
            ->assertJsonPath('data.detail_barang.0.harga_satuan', 1_000_000)
            ->assertJsonPath('data.detail_barang.1.satuan', 'Buah');

        $requestId = $response->json('data.permohonan_id');
        $request = PermohonanPengadaan::query()->findOrFail($requestId);

        $this->assertSame($user->user_id, $request->user_id);
        $this->assertSame('FTI', $request->unit_pemohon);
        $this->assertSame('Dibutuhkan sebelum kegiatan semester baru.', $request->catatan);
        $this->assertNotNull($request->lampiran_file);
        Storage::disk('public')->assertExists($request->lampiran_file);

        $this->assertDatabaseHas('detail_barang_pengadaan', [
            'permohonan_id' => $requestId,
            'nama_barang' => 'Monitor Pengujian',
            'detail_jumlah' => 2,
            'harga_satuan' => 1_000_000,
            'satuan' => 'Unit',
        ]);
    }

    public function test_damage_report_can_be_attached_to_the_same_unit_request(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        $user = $this->createUnitUser('BAA');

        $request = $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'nama_pengaju' => $user->user_name,
            'tgl_pengajuan' => '2035-08-25',
            'alasan' => 'Penggantian barang rusak',
            'prioritas' => 'tinggi',
            'detail_barang' => [[
                'nama_barang' => 'Monitor Pengganti',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'spesifikasi' => 'Monitor pengganti untuk ruang administrasi.',
                'harga_satuan' => 3_000_000,
            ]],
        ])->assertCreated();

        $requestId = $request->json('data.permohonan_id');

        $this->post('/api/v1/laporan-kerusakan', [
            'user_id' => $user->user_id,
            'permohonan_id' => $requestId,
            'unit_pelapor' => 'Unit Lain Yang Tidak Boleh Dipakai',
            'nama_barang' => 'Monitor Lama',
            'lokasi' => 'Ruang Administrasi BAA',
            'deskripsi' => 'Panel monitor pecah dan tidak dapat digunakan.',
            'tgl_lapor' => '2035-08-25',
            'urgensi' => 'mendesak',
            'foto_file' => UploadedFile::fake()->create('monitor-rusak.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.permohonan_id', $requestId)
            ->assertJsonPath('data.unit', 'BAA');

        $this->assertDatabaseHas('laporan_kerusakan', [
            'permohonan_id' => $requestId,
            'user_id' => $user->user_id,
            'unit_pelapor' => 'BAA',
        ]);
    }

    public function test_request_cannot_be_created_for_an_account_without_a_unit_identity(): void
    {
        $role = Role::query()->create(['role_name' => 'Kepala Biro 2']);
        $user = User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Kepala Biro 2',
            'email' => 'kepala-request@example.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'nama_pengaju' => $user->user_name,
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Barang baru',
            'prioritas' => 'rendah',
            'detail_barang' => [[
                'nama_barang' => 'Barang Tidak Valid',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'spesifikasi' => 'Tidak boleh dibuat oleh akun Biro 2.',
            ]],
        ])->assertStatus(409)
            ->assertJsonPath('message', 'Akun belum terhubung ke satu unit pemohon.');
    }

    public function test_unit_and_biro_two_seeders_can_be_run_separately(): void
    {
        $this->seed(UnitPemohonDemoSeeder::class);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('permohonan_pengadaan', 10);
        $this->assertDatabaseHas('supplier', [
            'supplier_name' => 'Supplier Demo Unit Pemohon',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'BAA',
            'distribusi_status' => 'siap_distribusi',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'Bagian Kemahasiswaan',
            'distribusi_status' => 'dikirim',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'FTI',
            'distribusi_status' => 'diterima_unit',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'kepala.biro2@demo.sip-ukdw.test',
        ]);

        $unitUsers = User::query()->whereNotNull('unit_pemohon')->get();
        $this->assertCount(5, $unitUsers);

        $this->seed(UnitPemohonDemoSeeder::class);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('permohonan_pengadaan', 10);

        $this->seed(KepalaBiro2RoleSeeder::class);
        $this->assertDatabaseHas('users', [
            'email' => 'kepala.biro2@demo.sip-ukdw.test',
            'unit_pemohon' => null,
        ]);
        $this->assertDatabaseCount('permohonan_pengadaan', 10);
    }

    private function createUnitUser(string $unit): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);

        return User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Pemohon '.$unit,
            'unit_pemohon' => $unit,
            'email' => strtolower($unit).'-request@example.test',
            'password' => 'password',
        ]);
    }
}
