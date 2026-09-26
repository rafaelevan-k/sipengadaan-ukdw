<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\LaporanKerusakan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KrtDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_uses_only_forwarded_damage_replacement_requests(): void
    {
        $krt = $this->createUser(Role::UNIT_KRT, 'Petugas Dashboard KRT');
        $eligible = $this->createDamageRequest(
            'Penggantian barang rusak',
            'Proyektor Unit Pemohon',
            'menunggu_verifikasi',
            true
        );
        $this->createDamageRequest(
            'Penggantian barang rusak',
            'Belum Diteruskan',
            'menunggu_verifikasi',
            false
        );
        $this->createDamageRequest(
            'Penambahan kebutuhan',
            'Bukan Penggantian Rusak',
            'menunggu_verifikasi',
            true
        );

        $this->actingAs($krt)
            ->getJson('/api/v1/dashboard/krt')
            ->assertOk()
            ->assertJsonPath('data.request_summary.total', 1)
            ->assertJsonPath('data.request_summary.diteruskan_ke_krt', 1)
            ->assertJsonPath('data.request_summary.menunggu_verifikasi', 1)
            ->assertJsonPath('data.recent_requests.0.permohonan_id', $eligible->permohonan_id)
            ->assertJsonPath('data.recent_requests.0.id', $eligible->kodePermohonan())
            ->assertJsonPath('data.recent_requests.0.alasan', 'Penggantian barang rusak')
            ->assertJsonPath('data.recent_requests.0.status_code', 'menunggu_verifikasi');
    }

    public function test_request_summary_aggregates_verification_statuses(): void
    {
        $krt = $this->createUser(Role::UNIT_KRT, 'Petugas Ringkasan KRT');
        $this->createDamageRequest(
            'Penggantian barang rusak',
            'Barang Menunggu',
            'menunggu_verifikasi',
            true
        );
        $this->createDamageRequest(
            'Penggantian perangkat rusak',
            'Barang Terverifikasi',
            'terverifikasi_rusak',
            true
        );

        $this->actingAs($krt)
            ->getJson('/api/v1/dashboard/krt')
            ->assertOk()
            ->assertJsonPath('data.request_summary.total', 2)
            ->assertJsonPath('data.request_summary.aktif', 1)
            ->assertJsonPath('data.request_summary.menunggu_verifikasi', 1)
            ->assertJsonPath('data.request_summary.terverifikasi_rusak', 1)
            ->assertJsonPath('data.request_summary.selesai_verifikasi', 1);
    }

    private function createDamageRequest(
        string $reason,
        string $item,
        string $reportStatus,
        bool $forwarded,
    ): PermohonanPengadaan {
        $unit = 'Unit Dashboard KRT '.uniqid();
        $reporter = $this->createUser(Role::UNIT_PEMOHON, 'Pemohon '.uniqid(), $unit);
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $reporter->user_id,
            'nama_pengaju' => $reporter->email,
            'unit_pemohon' => $unit,
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => $reason,
            'estimasi_anggaran' => 1000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'diajukan',
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $item,
            'detail_jumlah' => 1,
            'unit_desc' => 'Unit',
            'satuan' => 'Unit',
            'harga_satuan' => 1000000,
            'spesifikasi' => 'Spesifikasi pengujian dashboard KRT.',
        ]);

        LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'permohonan_id' => $request->permohonan_id,
            'unit_pelapor' => $unit,
            'nama_barang' => $item,
            'lokasi' => 'Ruang Pengujian',
            'deskripsi' => 'Barang mengalami kerusakan.',
            'tgl_lapor' => now()->toDateString(),
            'urgensi' => 'normal',
            'laporan_status' => $reportStatus,
            'diteruskan_ke_krt_at' => $forwarded ? now() : null,
        ]);

        return $request->fresh();
    }

    private function createUser(
        string $roleName,
        string $name,
        ?string $unit = null,
    ): User {
        $role = Role::query()->firstOrCreate(['role_name' => match ($roleName) {
            Role::UNIT_KRT => 'Unit KRT',
            Role::UNIT_PEMOHON => 'Unit Pemohon',
            default => $roleName,
        }]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'unit_pemohon' => $unit,
            'email' => uniqid('krt-dashboard-', true).'@example.test',
            'password' => 'password',
        ]);
    }
}
