<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IncomingProcurementRequestApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_incoming_requests_matching_the_existing_frontend_contract(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $user = $this->createUser('Pemohon Pengajuan Masuk');
        $unit = 'Unit Pengujian Pengajuan Masuk';

        $high = $this->createRequest($user, [
            'unit_pemohon' => $unit,
            'tgl_pengajuan' => '2026-08-23',
            'alasan' => 'Pengadaan server untuk pengujian API',
            'estimasi_anggaran' => 145000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Server Dell PowerEdge', 2);

        $low = $this->createRequest($user, [
            'unit_pemohon' => $unit,
            'tgl_pengajuan' => '2026-08-20',
            'alasan' => 'Pengadaan printer untuk pengujian API',
            'estimasi_anggaran' => 3500000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ], 'Printer Epson', 1);

        $response = $this->getJson('/api/v1/permohonan-pengadaan?unit='.urlencode($unit))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.sla_rules.rendah', 7)
            ->assertJsonPath('meta.sla_rules.sedang', 5)
            ->assertJsonPath('meta.sla_rules.tinggi', 2);

        $data = collect($response->json('data'))->keyBy('permohonan_id');
        $highData = $data->get($high->permohonan_id);
        $lowData = $data->get($low->permohonan_id);

        $this->assertSame($high->kodePermohonan(), $highData['id']);
        $this->assertSame('Server Dell PowerEdge', $highData['barang']);
        $this->assertSame('2 Unit', $highData['qty']);
        $this->assertSame('Rp 145.000.000', $highData['anggaran']);
        $this->assertSame('Tinggi', $highData['prioritas']);
        $this->assertSame('Menunggu Verifikasi', $highData['status']);
        $this->assertSame('Biro 2', $highData['pendingDi']);
        $this->assertSame('Jatuh tempo hari ini', $highData['sla']);
        $this->assertFalse($highData['slaOverdue']);
        $this->assertSame('2 hari tersisa', $lowData['sla']);
        $this->assertSame(7, $lowData['sla_hari']);

        $response->assertJsonFragment([
            'id' => $high->kodePermohonan(),
            'stage' => 'Verif. Biro 2',
            'sla' => 'Jatuh Tempo Hari Ini',
        ]);
    }

    public function test_it_supports_search_priority_filter_and_request_detail(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $user = $this->createUser('Pemohon Filter Pengajuan');
        $request = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Filter Pengajuan',
            'tgl_pengajuan' => '2026-08-24',
            'alasan' => 'Pengujian pencarian pengajuan',
            'estimasi_anggaran' => 25000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Proyektor Unik Pengujian', 4);

        $this->getJson('/api/v1/permohonan-pengadaan?q=Proyektor%20Unik&prioritas=Sedang')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $request->permohonan_id)
            ->assertJsonPath('data.0.sla_hari', 5)
            ->assertJsonPath('data.0.sla_deadline', '2026-08-29')
            ->assertJsonPath('data.0.sla', '4 hari tersisa');

        $this->getJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}")
            ->assertOk()
            ->assertJsonPath('data.detail_barang.0.nama_barang', 'Proyektor Unik Pengujian')
            ->assertJsonPath('data.detail_barang.0.jumlah', 4);

        $this->getJson('/api/v1/permohonan-pengadaan?prioritas=darurat')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prioritas']);
    }

    public function test_it_marks_an_active_request_as_overdue_after_its_priority_sla(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $user = $this->createUser('Pemohon SLA Terlambat');
        $request = $this->createRequest($user, [
            'unit_pemohon' => 'Unit SLA Terlambat',
            'tgl_pengajuan' => '2026-08-22',
            'alasan' => 'Pengujian permohonan yang melewati SLA',
            'estimasi_anggaran' => 50000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Perangkat SLA Terlambat', 1);

        $this->getJson('/api/v1/permohonan-pengadaan?unit=Unit%20SLA%20Terlambat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $request->permohonan_id)
            ->assertJsonPath('data.0.sla_hari', 2)
            ->assertJsonPath('data.0.sla_deadline', '2026-08-24')
            ->assertJsonPath('data.0.sla_sisa_hari', -1)
            ->assertJsonPath('data.0.slaOverdue', true)
            ->assertJsonPath('data.0.sla', 'Melewati SLA 1 hari');
    }

    public function test_head_of_bureau_can_approve_reject_or_request_revision(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $requester = $this->createUser('Pemohon Keputusan');
        $approved = $this->createRequest($requester, [
            'unit_pemohon' => 'Unit Approval',
            'tgl_pengajuan' => '2026-08-25',
            'alasan' => 'Permohonan untuk diteruskan ke WR2',
            'estimasi_anggaran' => 300000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ], 'Server Approval', 1);

        $this->postJson("/api/v1/permohonan-pengadaan/{$approved->permohonan_id}/approval", [
            'keputusan' => 'approve',
            'perlu_approval_wr2' => true,
            'catatan' => 'Nilai pengadaan memerlukan keputusan WR2.',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_wr2')
            ->assertJsonPath('data.status', 'Pending WR2')
            ->assertJsonPath('data.approval.0.status', 'disetujui')
            ->assertJsonPath('data.approval.0.perlu_approval_wr2', true);

        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $approved->permohonan_id,
            'user_id' => null,
            'approval_level' => 1,
            'approval_status' => 'disetujui',
            'perlu_approval_wr2' => 1,
        ]);

        $this->postJson("/api/v1/permohonan-pengadaan/{$approved->permohonan_id}/approval", [
            'keputusan' => 'tolak',
        ])->assertConflict();

        $rejected = $this->createRequest($requester, [
            'unit_pemohon' => 'Unit Penolakan',
            'tgl_pengajuan' => '2026-08-25',
            'alasan' => 'Permohonan untuk ditolak',
            'estimasi_anggaran' => 1000000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Penolakan', 1);

        $this->postJson("/api/v1/permohonan-pengadaan/{$rejected->permohonan_id}/approval", [
            'keputusan' => 'tolak',
            'catatan' => 'Dokumen tidak memenuhi kebutuhan.',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'ditolak')
            ->assertJsonPath('data.status', 'Ditolak');

        $revision = $this->createRequest($requester, [
            'unit_pemohon' => 'Unit Revisi',
            'tgl_pengajuan' => '2026-08-25',
            'alasan' => 'Permohonan untuk direvisi',
            'estimasi_anggaran' => 2000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Revisi', 1);

        $this->postJson("/api/v1/permohonan-pengadaan/{$revision->permohonan_id}/approval", [
            'keputusan' => 'revisi',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'revisi_unit_pemohon')
            ->assertJsonPath('data.sla', 'Menunggu revisi');
    }

    private function createUser(string $name): User
    {
        $role = Role::query()->create([
            'role_name' => $name.' Role '.uniqid(),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => $name,
            'email' => uniqid('incoming-request-', true).'@example.test',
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
        int $quantity
    ): PermohonanPengadaan {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            ...$attributes,
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $itemName,
            'detail_jumlah' => $quantity,
            'spesifikasi' => 'Spesifikasi pengujian API pengajuan masuk.',
        ]);

        return $request;
    }
}
