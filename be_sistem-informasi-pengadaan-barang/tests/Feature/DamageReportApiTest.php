<?php

namespace Tests\Feature;

use App\Models\LaporanKerusakan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Models\VerifikasiKerusakan;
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

    public function test_damage_reports_can_be_filtered_by_unit_status_and_sort_order(): void
    {
        $reporter = $this->createUser('Unit Pemohon', 'Pelapor Filter Laporan');

        $oldestFtiReport = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'FTI',
            'nama_barang' => 'Printer FTI Lama',
            'lokasi' => 'Ruang Administrasi FTI',
            'deskripsi' => 'Printer membutuhkan pemeriksaan.',
            'tgl_lapor' => '2026-09-01',
            'urgensi' => 'normal',
            'laporan_status' => LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $newestFtiReport = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'FTI',
            'nama_barang' => 'Monitor FTI Baru',
            'lokasi' => 'Laboratorium FTI',
            'deskripsi' => 'Monitor tidak menampilkan gambar.',
            'tgl_lapor' => '2026-09-03',
            'urgensi' => 'mendesak',
            'laporan_status' => LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'BAA',
            'nama_barang' => 'AC BAA',
            'lokasi' => 'Ruang BAA',
            'deskripsi' => 'AC sudah selesai diperiksa.',
            'tgl_lapor' => '2026-09-04',
            'urgensi' => 'normal',
            'laporan_status' => LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK,
        ]);

        $this->getJson('/api/v1/laporan-kerusakan?unit=FTI&status=menunggu_verifikasi&sort=terlama')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonCount(4, 'meta.statuses')
            ->assertJsonPath('data.0.laporan_id', $oldestFtiReport->laporan_id)
            ->assertJsonPath('data.1.laporan_id', $newestFtiReport->laporan_id);

        $this->getJson('/api/v1/laporan-kerusakan?unit=FTI&status=menunggu_verifikasi&sort=terbaru')
            ->assertOk()
            ->assertJsonPath('data.0.laporan_id', $newestFtiReport->laporan_id);
    }

    public function test_krt_incoming_endpoints_return_only_forwarded_reports_and_full_details(): void
    {
        $reporter = $this->createUser('Unit Pemohon', 'Pelapor Detail KRT');

        $incoming = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'Unit Detail KRT',
            'nama_barang' => 'Proyektor Ruang Rapat',
            'lokasi' => 'Ruang Rapat Unit Detail KRT',
            'deskripsi' => 'Proyektor tidak menampilkan gambar saat digunakan.',
            'tgl_lapor' => '2026-09-04',
            'urgensi' => 'mendesak',
            'laporan_status' => LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
            'diteruskan_ke_krt_at' => '2026-09-04 10:30:00',
        ]);

        LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'Unit Belum Diteruskan',
            'nama_barang' => 'Printer Unit',
            'lokasi' => 'Ruang Unit',
            'deskripsi' => 'Printer macet.',
            'tgl_lapor' => '2026-09-04',
            'urgensi' => 'normal',
            'laporan_status' => LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
            'diteruskan_ke_krt_at' => null,
        ]);

        $followUp = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'Unit Detail KRT',
            'nama_barang' => 'Scanner Ruang Arsip',
            'lokasi' => 'Ruang Arsip Unit Detail KRT',
            'deskripsi' => 'Scanner perlu pemeriksaan ulang setelah roller dibersihkan.',
            'tgl_lapor' => '2026-09-03',
            'urgensi' => 'normal',
            'laporan_status' => LaporanKerusakan::STATUS_PERLU_PENGECEKAN_ULANG,
            'diteruskan_ke_krt_at' => '2026-09-03 10:30:00',
        ]);

        $linkedRequest = PermohonanPengadaan::query()->create([
            'user_id' => $reporter->user_id,
            'nama_pengaju' => 'Pelapor Detail KRT',
            'unit_pemohon' => 'Unit Detail KRT',
            'tgl_pengajuan' => '2026-09-01',
            'alasan' => PermohonanPengadaan::ALASAN_PENGGANTIAN_BARANG_RUSAK,
            'estimasi_anggaran' => 5000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'diajukan',
        ]);

        $incoming->update(['permohonan_id' => $linkedRequest->permohonan_id]);

        $converted = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'Unit Detail KRT',
            'nama_barang' => 'AC Sudah Jadi Permohonan',
            'lokasi' => 'Ruang Unit Detail KRT',
            'deskripsi' => 'Laporan ini sudah menjadi permohonan pengadaan.',
            'tgl_lapor' => '2026-09-05',
            'urgensi' => 'mendesak',
            'laporan_status' => LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK,
            'diteruskan_ke_krt_at' => '2026-09-05 10:30:00',
        ]);

        LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'Unit Detail KRT',
            'nama_barang' => 'Kursi Ruang Tunggu',
            'lokasi' => 'Ruang Tunggu Unit Detail KRT',
            'deskripsi' => 'Kursi sudah selesai diperiksa dan dinyatakan tidak rusak.',
            'tgl_lapor' => '2026-09-02',
            'urgensi' => 'rendah',
            'laporan_status' => LaporanKerusakan::STATUS_TIDAK_RUSAK,
            'diteruskan_ke_krt_at' => '2026-09-02 10:30:00',
        ]);

        $incomingResponse = $this->getJson('/api/v1/krt/laporan-masuk')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.laporan_id', $incoming->laporan_id)
            ->assertJsonPath('data.0.pelapor', 'pelapor.detail.krt@example.test')
            ->assertJsonPath('data.0.pelapor_email', 'pelapor.detail.krt@example.test')
            ->assertJsonPath('data.0.deskripsi', 'Proyektor tidak menampilkan gambar saat digunakan.')
            ->assertJsonPath('data.0.status_code', 'menunggu_verifikasi')
            ->assertJsonPath('data.0.status', 'Menunggu Verifikasi')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.pagination.current_page', 1)
            ->assertJsonPath('meta.pagination.per_page', 10)
            ->assertJsonPath('meta.pagination.last_page', 1)
            ->assertJsonPath('meta.pagination.from', 1)
            ->assertJsonPath('meta.pagination.to', 2)
            ->assertJsonPath('meta.summary.total', 2);

        $this->assertNotContains(
            $converted->laporan_id,
            collect($incomingResponse->json('data'))->pluck('laporan_id')->all()
        );

        $this->getJson('/api/v1/krt/laporan-masuk?status=perlu_pengecekan_ulang')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.laporan_id', $followUp->laporan_id)
            ->assertJsonPath('data.0.status_code', 'perlu_pengecekan_ulang');

        $this->getJson('/api/v1/krt/laporan-masuk?limit=1&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.laporan_id', $followUp->laporan_id)
            ->assertJsonPath('data.0.status_code', 'perlu_pengecekan_ulang')
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.last_page', 2)
            ->assertJsonPath('meta.pagination.from', 2)
            ->assertJsonPath('meta.pagination.to', 2);

        $this->getJson('/api/v1/krt/laporan-masuk/'.$incoming->laporan_id)
            ->assertOk()
            ->assertJsonPath('data.laporan_id', $incoming->laporan_id)
            ->assertJsonPath('data.unit_pelapor', 'Unit Detail KRT')
            ->assertJsonPath('data.urgensi_code', 'mendesak')
            ->assertJsonPath('data.diteruskan_ke_krt', true);

        $this->getJson('/api/v1/krt/laporan-masuk/'.$converted->laporan_id)
            ->assertNotFound();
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
            ->assertJsonPath('data.0.petugas', 'petugas.krt@example.test');
    }

    public function test_head_can_convert_a_krt_verified_damage_report_into_the_biro_two_approval_flow(): void
    {
        $reporter = $this->createUser('Unit Pemohon', 'Pelapor Konversi');
        $krt = $this->createUser('Unit KRT', 'Petugas Konversi KRT');
        $logistics = $this->createUser('Unit Logistik & Inventaris', 'Logistik Konversi');
        $head = $this->createUser('Kepala Biro 2', 'Kepala Konversi');

        $report = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'unit_pelapor' => 'FTI',
            'nama_barang' => 'Server Ruang Data',
            'lokasi' => 'Ruang Server FTI',
            'deskripsi' => 'Perangkat tidak dapat dinyalakan setelah pemeriksaan awal.',
            'tgl_lapor' => '2026-09-06',
            'urgensi' => 'mendesak',
            'laporan_status' => LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK,
            'diteruskan_ke_krt_at' => '2026-09-06 09:00:00',
        ]);

        VerifikasiKerusakan::query()->create([
            'user_id' => $krt->user_id,
            'laporan_id' => $report->laporan_id,
            'hasil' => LaporanKerusakan::HASIL_RUSAK,
            'catatan' => 'Komponen utama rusak dan unit perlu diganti.',
            'verifikasi_tgl' => '2026-09-07',
        ]);

        $conversion = $this->actingAs($head)
            ->postJson('/api/v1/laporan-kerusakan/'.$report->laporan_id.'/konversi-permohonan', [])
            ->assertCreated()
            ->assertJsonPath('data.status_code', 'diajukan')
            ->assertJsonPath('data.can_decide', false)
            ->assertJsonPath('data.requires_krt_verification', true)
            ->assertJsonPath('data.krt_verification_status', 'terverifikasi_rusak')
            ->assertJsonPath('data.barang', 'Server Ruang Data')
            ->assertJsonPath('data.unit', 'FTI');

        $requestId = $conversion->json('data.permohonan_id');

        $this->assertDatabaseHas('laporan_kerusakan', [
            'laporan_id' => $report->laporan_id,
            'permohonan_id' => $requestId,
        ]);
        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $requestId,
            'user_id' => $reporter->user_id,
            'unit_pemohon' => 'FTI',
            'permohonan_status' => 'diajukan',
        ]);
        $this->assertDatabaseHas('detail_barang_pengadaan', [
            'permohonan_id' => $requestId,
            'nama_barang' => 'Server Ruang Data',
            'detail_jumlah' => 1,
        ]);

        $this->postJson('/api/v1/laporan-kerusakan/'.$report->laporan_id.'/konversi-permohonan', [])
            ->assertStatus(409);

        $this->actingAs($logistics)
            ->postJson('/api/v1/permohonan-pengadaan/'.$requestId.'/approval', [
                'keputusan' => 'approve',
            ])->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_kepala_biro_2');

        $this->actingAs($head)
            ->postJson('/api/v1/permohonan-pengadaan/'.$requestId.'/approval', [
            'keputusan' => 'approve',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'disetujui');
    }

    public function test_krt_verification_gates_damage_requests_and_rejects_unverified_damage_claims(): void
    {
        $reporter = $this->createUser('Unit Pemohon', 'Pelapor Syarat KRT');
        $krt = $this->createUser('Unit KRT', 'Petugas Syarat KRT');
        $logistics = $this->createUser('Unit Logistik & Inventaris', 'Logistik Syarat KRT');

        $damageRequest = $this->createProcurementRequest(
            $reporter,
            PermohonanPengadaan::ALASAN_PENGGANTIAN_BARANG_RUSAK
        );
        $damageReport = LaporanKerusakan::query()->create([
            'user_id' => $reporter->user_id,
            'permohonan_id' => $damageRequest->permohonan_id,
            'unit_pelapor' => 'FTI',
            'nama_barang' => 'Monitor Lama',
            'lokasi' => 'Ruang Administrasi FTI',
            'deskripsi' => 'Monitor diduga rusak.',
            'tgl_lapor' => '2026-09-08',
            'urgensi' => 'normal',
            'laporan_status' => LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
            'diteruskan_ke_krt_at' => '2026-09-08 09:00:00',
        ]);

        $this->actingAs($logistics)
            ->postJson('/api/v1/permohonan-pengadaan/'.$damageRequest->permohonan_id.'/approval', [
                'keputusan' => 'approve',
            ])->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Permohonan penggantian barang rusak belum diverifikasi rusak oleh Unit KRT.'
            );

        $this->actingAs($krt)
            ->postJson('/api/v1/laporan-kerusakan/'.$damageReport->laporan_id.'/verifikasi', [
                'hasil' => 'tidak_rusak',
                'catatan' => 'Barang masih berfungsi normal setelah diuji.',
                'verifikasi_tgl' => '2026-09-09',
            ])->assertOk()
            ->assertJsonPath('data.status_code', 'tidak_rusak');

        $this->assertDatabaseHas('permohonan_pengadaan', [
            'permohonan_id' => $damageRequest->permohonan_id,
            'permohonan_status' => 'ditolak',
        ]);

        $normalRequest = $this->createProcurementRequest($reporter, 'Barang baru');

        $this->actingAs($logistics)
            ->postJson('/api/v1/permohonan-pengadaan/'.$normalRequest->permohonan_id.'/approval', [
                'keputusan' => 'approve',
            ])->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_kepala_biro_2');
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
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
            'password' => 'password',
        ]);
    }

    private function createProcurementRequest(User $user, string $reason): PermohonanPengadaan
    {
        return PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'nama_pengaju' => 'Unit Pengujian',
            'unit_pemohon' => 'FTI',
            'tgl_pengajuan' => '2026-09-08',
            'alasan' => $reason,
            'estimasi_anggaran' => 5000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'diajukan',
        ]);
    }

    private function reportCode(LaporanKerusakan $report): string
    {
        return sprintf('KRS-%s-%03d', $report->tgl_lapor->format('Y'), $report->laporan_id);
    }
}
