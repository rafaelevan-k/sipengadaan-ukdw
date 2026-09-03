<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DamageReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_damage_report_is_forwarded_to_the_krt_queue(): void
    {
        Storage::fake('public');
        $reporter = $this->createUser('Unit Pemohon', 'Pelapor FTI');

        $response = $this->post('/api/v1/laporan-kerusakan', [
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'FTI',
            'nama_barang' => 'AC Laboratorium',
            'lokasi' => 'Laboratorium Komputer FTI',
            'deskripsi' => 'AC menyala tetapi tidak mengeluarkan udara dingin.',
            'tgl_lapor' => '2026-09-03',
            'urgensi' => 'mendesak',
            'foto_file' => UploadedFile::fake()->create('ac-rusak.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status_code', 'menunggu_verifikasi')
            ->assertJsonPath('data.status', 'Menunggu Verifikasi')
            ->assertJsonPath('data.diteruskan_ke_krt', true)
            ->assertJsonPath('data.unit', 'FTI');

        $reportId = $response->json('data.laporan_id');
        $report = LaporanKerusakan::query()->findOrFail($reportId);

        Storage::disk('public')->assertExists($report->foto_file);

        $this->getJson('/api/v1/laporan-kerusakan?status=aktif')
            ->assertOk()
            ->assertJsonPath('data.0.laporan_id', $reportId)
            ->assertJsonPath('meta.summary.menunggu_verifikasi', 1);

        $this->getJson('/api/v1/laporan-kerusakan/'.$reportId.'/foto')
            ->assertOk();
    }

    public function test_krt_can_verify_a_report_and_history_is_available(): void
    {
        Storage::fake('public');
        $reporter = $this->createUser('Unit Pemohon', 'Pelapor BAA');
        $krt = $this->createUser('Unit KRT', 'Petugas KRT');

        $report = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'BAA',
            'nama_barang' => 'Monitor Administrasi',
            'lokasi' => 'Ruang Administrasi BAA',
            'deskripsi' => 'Layar menampilkan garis horizontal.',
            'tgl_lapor' => '2026-09-01',
            'urgensi' => 'normal',
            'laporan_status' => 'menunggu_verifikasi',
            'diteruskan_ke_krt_at' => '2026-09-01 09:00:00',
        ]);

        $this->postJson('/api/v1/laporan-kerusakan/'.$report->laporan_id.'/verifikasi', [
            'user_id' => $krt->user_id,
            'hasil' => 'rusak',
            'catatan' => 'Panel layar rusak dan perlu diganti.',
            'verifikasi_tgl' => '2026-09-03',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'terverifikasi_rusak')
            ->assertJsonPath('data.latest_verification.hasil_code', 'rusak');

        $this->assertDatabaseHas('verifikasi_kerusakan', [
            'laporan_id' => $report->laporan_id,
            'user_id' => $krt->user_id,
            'hasil' => 'rusak',
        ]);

        $this->getJson('/api/v1/laporan-kerusakan?status=aktif')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/verifikasi-kerusakan?hasil=Terverifikasi%20Rusak')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->reportCode($report))
            ->assertJsonPath('data.0.hasil', 'Terverifikasi Rusak')
            ->assertJsonPath('data.0.petugas', 'Petugas KRT');
    }

    public function test_report_validation_and_forward_transition_are_enforced(): void
    {
        Storage::fake('public');
        $reporter = $this->createUser('Unit Pemohon', 'Pelapor');

        $this->post('/api/v1/laporan-kerusakan', [
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'FTI',
            'nama_barang' => 'Laptop',
            'lokasi' => 'Ruang FTI',
            'deskripsi' => 'Tidak menyala.',
            'tgl_lapor' => '2026-09-03',
            'urgensi' => 'normal',
            'foto_file' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertUnprocessable()
            ->assertJsonValidationErrors(['foto_file']);

        $report = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'FTI',
            'nama_barang' => 'Printer',
            'lokasi' => 'Ruang FTI',
            'deskripsi' => 'Kertas tersangkut.',
            'tgl_lapor' => '2026-09-02',
            'urgensi' => 'normal',
            'laporan_status' => 'diajukan',
        ]);

        $this->postJson('/api/v1/laporan-kerusakan/'.$report->laporan_id.'/teruskan-krt', [])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_verifikasi')
            ->assertJsonPath('data.diteruskan_ke_krt', true);

        $report->update(['laporan_status' => 'tidak_rusak']);

        $this->postJson('/api/v1/laporan-kerusakan/'.$report->laporan_id.'/teruskan-krt', [])
            ->assertStatus(409);
    }

    private function createUser(string $roleName, string $name): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => $roleName]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
            'password' => 'password',
        ]);
    }

    private function reportCode(LaporanKerusakan $report): string
    {
        return sprintf('KRS-%s-%03d', $report->tgl_lapor->format('Y'), $report->laporan_id);
    }
}
