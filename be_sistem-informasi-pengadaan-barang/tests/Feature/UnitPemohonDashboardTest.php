<?php

namespace Tests\Feature;

use App\Models\ApprovalPengadaan;
use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AuthenticationDemoSeeder;
use Database\Seeders\ProcurementFlowSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnitPemohonDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_a_user_scoped_dashboard_connected_to_the_biro_two_flow(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');

        $user = $this->createUser('Pemohon Dashboard FTI', 'fti-dashboard@example.test');
        $otherUser = $this->createUser('Pemohon Dashboard Lain', 'other-dashboard@example.test');

        $verification = $this->createRequest($user, [
            'unit_pemohon' => 'FTI',
            'tgl_pengajuan' => '2035-08-23',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Monitor Dashboard FTI', 2);

        $ready = $this->createRequest($user, [
            'unit_pemohon' => 'FTI',
            'tgl_pengajuan' => '2035-08-20',
            'permohonan_status' => 'diproses_pembelian',
        ], 'Printer Dashboard FTI', 1);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Dashboard FTI',
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $ready->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21',
            'pembelian_status' => 'diproses',
        ]);
        DistribusiBarang::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'distribusi_tgl' => '2035-08-24',
            'penerima' => 'FTI',
            'distribusi_status' => 'siap_distribusi',
        ]);

        $completed = $this->createRequest($user, [
            'unit_pemohon' => 'FTI',
            'tgl_pengajuan' => '2035-08-10',
            'permohonan_status' => 'selesai',
        ], 'Kursi Dashboard FTI', 4);
        ApprovalPengadaan::query()->create([
            'permohonan_id' => $completed->permohonan_id,
            'user_id' => $user->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            'approval_status' => 'disetujui',
            'diputuskan_pada' => '2035-08-12 10:00:00',
        ]);

        $this->createRequest($otherUser, [
            'unit_pemohon' => 'Unit Lain',
            'tgl_pengajuan' => '2035-08-24',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Jangan Tampil', 10);

        $response = $this->getJson('/api/v1/dashboard/unit-pemohon?user_id='.$user->user_id)
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'profile' => ['user_id', 'name', 'unit', 'unit_code', 'role'],
                    'summary' => [
                        'pengajuan_aktif',
                        'menunggu_verifikasi',
                        'disetujui_bulan_ini',
                        'barang_siap_diterima',
                        'total_pengajuan',
                        'pengajuan_selesai',
                        'pengajuan_ditolak',
                        'pengajuan_revisi',
                    ],
                    'recent_requests',
                    'capabilities',
                    'generated_at',
                ],
            ])
            ->assertJsonPath('data.profile.unit', 'Fakultas Teknologi Informasi')
            ->assertJsonPath('data.summary.pengajuan_aktif', 2)
            ->assertJsonPath('data.summary.menunggu_verifikasi', 1)
            ->assertJsonPath('data.summary.disetujui_bulan_ini', 1)
            ->assertJsonPath('data.summary.barang_siap_diterima', 1)
            ->assertJsonPath('data.summary.total_pengajuan', 3)
            ->assertJsonPath('data.summary.pengajuan_selesai', 1)
            ->assertJsonCount(3, 'data.recent_requests');

        $items = collect($response->json('data.recent_requests'))->keyBy('permohonan_id');

        $this->assertSame('Menunggu Verifikasi', $items[$verification->permohonan_id]['status']);
        $this->assertSame('Biro 2', $items[$verification->permohonan_id]['pendingDi']);
        $this->assertSame('Siap Distribusi', $items[$ready->permohonan_id]['status']);
        $this->assertSame('Gudang / Biro 2', $items[$ready->permohonan_id]['pendingDi']);
        $this->assertSame('Selesai', $items[$completed->permohonan_id]['status']);
        $this->assertNotContains('Jangan Tampil', $items->pluck('nama_barang')->all());
    }

    public function test_it_uses_the_seeded_fti_account_when_authentication_is_not_available(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(AuthenticationDemoSeeder::class);
        $this->seed(ProcurementFlowSeeder::class);

        $this->getJson('/api/v1/dashboard/unit-pemohon')
            ->assertOk()
            ->assertJsonPath('data.profile.unit', 'Fakultas Teknologi Informasi')
            ->assertJsonPath('data.summary.pengajuan_aktif', 4)
            ->assertJsonPath('data.summary.menunggu_verifikasi', 1)
            ->assertJsonPath('data.summary.total_pengajuan', 4)
            ->assertJsonCount(4, 'data.recent_requests');
    }

    private function createUser(string $name, string $email): User
    {
        $role = Role::query()->create([
            'role_name' => $name.' Role',
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => $email,
            'password' => 'password',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createRequest(
        User $user,
        array $attributes,
        string $itemName,
        int $quantity,
    ): PermohonanPengadaan {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'alasan' => 'Kebutuhan pengadaan untuk pengujian dashboard unit pemohon.',
            'estimasi_anggaran' => 10_000_000,
            'prioritas' => 'sedang',
            ...$attributes,
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $itemName,
            'detail_jumlah' => $quantity,
            'spesifikasi' => 'Spesifikasi pengujian dashboard Unit Pemohon.',
        ]);

        return $request;
    }
}
